import dotenv from 'dotenv';
import mysql from 'mysql2/promise';

// Uji fitur "Masuk sebagai" (impersonation) admin pada server Laravel.
// Tidak mengubah data pengguna; hanya sesi login dan audit log.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: env.DB_NAME || 'sekolah_cerdas', allowPublicKeyRetrieval: true, dateStrings: true,
});
const dbAll = async (sql, params = []) => (await db.query(sql, params))[0];
const dbOne = async (sql, params = []) => (await dbAll(sql, params))[0] || null;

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
      return res;
    }
    return { status: 0, text: '' };
  };
  const login = async (identifier, password) => {
    const page = await follow('/login');
    const token = (page.text.match(/name="_token" value="([^"]+)"/) || [])[1];
    return raw('/login', { method: 'POST', form: { _token: token, identifier, password } });
  };
  return { raw, follow, login };
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';

const sd1 = await dbOne("SELECT id FROM users WHERE identifier='SD001'");
const sd2 = await dbOne("SELECT id FROM users WHERE identifier='SD002'");

const admin = makeClient();
const adminLogin = await admin.login('ADMIN001', env.SEED_ADMIN_PASSWORD);
record('Login admin', adminLogin.status === 302, `HTTP ${adminLogin.status}`);
const usersPage = await admin.follow('/admin/users');
const startPost = await admin.raw(`/impersonate/${sd1.id}`, { method: 'POST', form: { _token: token(usersPage.text) } });
record('Admin memulai "masuk sebagai" siswa', startPost.status === 302, `HTTP ${startPost.status} location=${startPost.location}`);
const asStudent = await admin.follow('/student');
record('Tampilan siswa terbuka sebagai admin',
  asStudent.status === 200 && asStudent.text.includes('Halo, ') && asStudent.text.includes('Masuk sebagai'),
  `HTTP ${asStudent.status} banner=${asStudent.text.includes('Masuk sebagai')}`);
const adminWhileImpersonating = await admin.raw('/admin');
record('Selama impersonation, menu admin mengikuti akun tujuan (403)', adminWhileImpersonating.status === 403, `HTTP ${adminWhileImpersonating.status}`);
const stopPost = await admin.raw('/impersonate/stop', { method: 'POST', form: { _token: token(asStudent.text) } });
const backToAdmin = await admin.follow('/admin');
record('Kembali ke akun admin', stopPost.status === 302 && backToAdmin.status === 200 && backToAdmin.text.includes('Dashboard Admin'),
  `stop=${stopPost.status} admin=${backToAdmin.status}`);

const auditRows = await dbAll("SELECT event_type, entity_id, details FROM audit_logs WHERE event_type IN ('admin.impersonation_started','admin.impersonation_stopped') ORDER BY id DESC LIMIT 2");
const started = auditRows.find(r => r.event_type === 'admin.impersonation_started');
const stopped = auditRows.find(r => r.event_type === 'admin.impersonation_stopped');
const detailText = row => JSON.stringify(row?.details || {});
record('Audit mencatat mulai & selesai impersonation',
  Boolean(started) && Boolean(stopped) && detailText(started).includes('adminId') && detailText(stopped).includes('adminId'),
  `mulai=${Boolean(started)} selesai=${Boolean(stopped)}`);

const other = makeClient();
await other.login('SD002', env.SEED_STUDENT_PASSWORD);
const studentPage = await other.follow('/student');
const forbidden = await other.raw(`/impersonate/${sd1.id}`, { method: 'POST', form: { _token: token(studentPage.text) } });
record('Siswa tidak boleh "masuk sebagai" (403)', forbidden.status === 403, `HTTP ${forbidden.status}`);

await db.end();
const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
