import dotenv from 'dotenv';

// Uji modul PDF (read-only) pada server Laravel. Tidak mengubah data.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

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
    return { status: res.status, location: res.headers.get('location') || '', contentType: res.headers.get('content-type') || '', text: await res.text() };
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

const siswa = makeClient();
const loginStudent = await siswa.login('SD001', env.SEED_STUDENT_PASSWORD);
record('Login siswa untuk uji PDF', loginStudent.status === 302, `HTTP ${loginStudent.status}`);
const studentPdf = await siswa.raw('/student/report/pdf');
record('Siswa mengunduh rapor PDF',
  studentPdf.status === 200 && studentPdf.contentType.includes('application/pdf') && studentPdf.text.startsWith('%PDF-'),
  `HTTP ${studentPdf.status} type=${studentPdf.contentType} magic=${studentPdf.text.slice(0, 5)}`);

const admin = makeClient();
const loginAdmin = await admin.login('ADMIN001', env.SEED_ADMIN_PASSWORD);
record('Login admin untuk uji PDF', loginAdmin.status === 302, `HTTP ${loginAdmin.status}`);
const sd1 = await admin.follow('/admin/users?q=SD001&role=student');
const userId = (sd1.text.match(/\/admin\/users\/(\d+)\/edit/) || [])[1];
const adminPdf = await admin.raw(`/admin/users/${userId}/report/pdf`);
record('Admin mengunduh rapor PDF siswa',
  adminPdf.status === 200 && adminPdf.contentType.includes('application/pdf') && adminPdf.text.startsWith('%PDF-'),
  `HTTP ${adminPdf.status} type=${adminPdf.contentType} user=${userId}`);

const denied = await siswa.raw(`/admin/users/${userId}/report/pdf`);
record('Siswa ditolak dari PDF admin (403)', denied.status === 403, `HTTP ${denied.status}`);

const guidePdf = await siswa.raw('/guide/pdf');
record('Panduan aplikasi PDF dapat dibuka',
  guidePdf.status === 200 && guidePdf.contentType.includes('application/pdf') && guidePdf.text.startsWith('%PDF-'),
  `HTTP ${guidePdf.status} type=${guidePdf.contentType}`);

const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
