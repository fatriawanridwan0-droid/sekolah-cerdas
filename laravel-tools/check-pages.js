import dotenv from 'dotenv';
import mysql from 'mysql2/promise';

// Pemeriksaan regresi read-only: semua halaman utama harus tetap HTTP 200 setelah refactor.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: env.DB_NAME || 'sekolah_cerdas', allowPublicKeyRetrieval: true, dateStrings: true,
});
const dbOne = async (sql, params = []) => ((await db.query(sql, params))[0])[0] || null;

function makeClient() {
  const jar = new Map();
  const cookieHeader = () => [...jar.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
  const raw = async (p, { method = 'GET', form = null } = {}) => {
    const headers = {};
    if (jar.size) headers.cookie = cookieHeader();
    let body;
    if (form) { body = new URLSearchParams(form); headers['content-type'] = 'application/x-www-form-urlencoded'; }
    const res = await fetch(BASE + p, { method, headers, body, redirect: 'manual' });
    if (typeof res.headers.getSetCookie === 'function') {
      for (const rawCookie of res.headers.getSetCookie()) {
        const pair = rawCookie.split(';')[0];
        const i = pair.indexOf('=');
        jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
      }
    }
    return { status: res.status, location: res.headers.get('location') || '', text: await res.text() };
  };
  const follow = async p => {
    let current = p;
    for (let i = 0; i < 8; i += 1) {
      const res = await raw(current);
      if ([301, 302, 303, 307, 308].includes(res.status) && res.location) {
        const parsed = new URL(res.location, BASE);
        current = parsed.pathname + parsed.search;
        continue;
      }
      return { ...res, finalPath: current };
    }
    return { status: 0, text: '', finalPath: current };
  };
  const login = async (identifier, password) => {
    const page = await follow('/login');
    const token = (page.text.match(/name="_token" value="([^"]+)"/) || [])[1];
    return raw('/login', { method: 'POST', form: { _token: token, identifier, password } });
  };
  return { raw, follow, login };
}

const ta = await dbOne(`SELECT ta.class_id, ta.subject_id FROM teaching_assignments ta
  JOIN users u ON u.id=ta.teacher_id WHERE u.identifier='GURU001' ORDER BY ta.id LIMIT 1`);

const admin = makeClient();
record('Login admin', (await admin.login('ADMIN001', env.SEED_ADMIN_PASSWORD)).status === 302);
for (const [label, path] of [
  ['Dashboard admin', '/admin'],
  ['Pengguna', '/admin/users'],
  ['Daftar induk', '/admin/roster'],
  ['Kelas', '/admin/classes'],
  ['Mapel', '/admin/subjects'],
  ['Penugasan guru', '/admin/teaching-assignments'],
  ['Tahun ajaran', '/admin/academic-years'],
  ['Kenaikan kelas', '/admin/promotion'],
  ['Jadwal', '/admin/timetable'],
  ['Pengumuman', '/admin/announcements'],
  ['Laporan', '/admin/reports'],
  ['Role & Permission', '/admin/roles'],
  ['Edit Role', '/admin/roles/1/edit'],
  ['Profesi', '/admin/professions'],
  ['Account Type', '/admin/account-types'],
  ['Edit Pengguna', '/admin/users/1/edit'],
]) {
  const res = await admin.follow(path);
  record(`Halaman admin: ${label}`, res.status === 200, `HTTP ${res.status}`);
}

const guru = makeClient();
record('Login guru', (await guru.login('GURU001', env.SEED_TEACHER_PASSWORD)).status === 302);
for (const [label, path] of [
  ['Dashboard guru', '/teacher'],
  ['Absensi', ta ? `/teacher/attendance/${ta.class_id}?subject_id=${ta.subject_id}` : null],
  ['Tugas guru', '/teacher/assignments'],
  ['Buku nilai', ta ? `/teacher/gradebook?class_id=${ta.class_id}&subject_id=${ta.subject_id}` : null],
  ['Pengumpulan', '/teacher/submissions'],
]) {
  if (!path) continue;
  const res = await guru.follow(path);
  record(`Halaman guru: ${label}`, res.status === 200, `HTTP ${res.status}`);
}

const siswa = makeClient();
record('Login siswa', (await siswa.login('SD001', env.SEED_STUDENT_PASSWORD)).status === 302);
for (const [label, path] of [
  ['Dashboard siswa', '/student'],
  ['Tugas siswa', '/student/assignments'],
  ['Nilai siswa', '/student/grades'],
  ['Laporan siswa', '/student/report'],
  ['Rapor cetak', '/student/report/print'],
  ['Rapor PDF', '/student/report/pdf'],
]) {
  const res = await siswa.follow(path);
  const ok = label === 'Rapor PDF'
    ? res.status === 200 && res.text.startsWith('%PDF-')
    : res.status === 200;
  record(`Halaman siswa: ${label}`, ok, `HTTP ${res.status}`);
}

await db.end();
const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
