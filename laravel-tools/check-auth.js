import crypto from 'node:crypto';
import dotenv from 'dotenv';
import mysql from 'mysql2/promise';

// Uji paritas alur akun Laravel: aktivasi siswa, lupa password, reset sekali pakai.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: 'sekolah_cerdas', allowPublicKeyRetrieval: true, dateStrings: true,
});
const dbAll = async (sql, params = []) => (await db.query(sql, params))[0];
const dbOne = async (sql, params = []) => (await dbAll(sql, params))[0] || null;

const jar = new Map();
const cookieHeader = () => [...jar.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
async function raw(p, { method = 'GET', form = null } = {}) {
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
}
async function follow(p) {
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
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';
const flashText = html => {
  const m = String(html).match(/class="alert alert-[^"]*"[^>]*>\s*<span>([\s\S]*?)<\/span>/);
  return m ? m[1].replace(/<[^>]+>/g, '').trim() : '';
};

const rid = Date.now().toString(36).toUpperCase().slice(-5);
const registryNumber = `UJI-LRV-${rid}`;
const registryEmail = `uji.lrv.${rid.toLowerCase()}@demo.sekolah.local`;
const classRow = await dbOne("SELECT c.id, c.name FROM classes c JOIN academic_years ay ON ay.id=c.academic_year_id WHERE ay.is_active=1 LIMIT 1");
await db.query('INSERT INTO student_registry (student_number, full_name, class_id, email) VALUES (?, ?, ?, ?)',
  [registryNumber, 'Siswa Uji Laravel', classRow.id, registryEmail]);

const registerPage = await follow('/register');
record('Halaman aktivasi siswa tampil', registerPage.status === 200 && registerPage.text.includes('Buat akun siswa'), `HTTP ${registerPage.status}`);
const studentPassword = `Lrv${crypto.randomBytes(8).toString('hex')}!A`;
const registerPost = await raw('/register', { method: 'POST', form: {
  _token: token(registerPage.text), identifier: registryNumber, full_name: 'Siswa Uji Laravel',
  class_id: String(classRow.id), email: registryEmail, password: studentPassword, password_confirm: studentPassword,
} });
const created = await dbOne('SELECT id FROM users WHERE identifier=?', [registryNumber]);
if (!created) {
  const afterRegister = await follow('/register');
  console.log(`FAIL | Aktivasi siswa membuat akun | HTTP ${registerPost.status} flash="${flashText(afterRegister.text)}"`);
  console.log('RESULT total=1 pass=0 fail=1');
  await db.end();
  process.exit(1);
}
const claimed = await dbOne('SELECT is_claimed, claimed_user_id FROM student_registry WHERE student_number=?', [registryNumber]);
record('Aktivasi siswa membuat akun', registerPost.status === 302 && Boolean(created) && Number(claimed.is_claimed) === 1,
  `HTTP ${registerPost.status} claimed=${claimed?.is_claimed}`);

const forgotPage = await follow('/forgot-password');
record('Halaman lupa password tampil', forgotPage.status === 200 && forgotPage.text.includes('Reset password'), `HTTP ${forgotPage.status}`);
const forgotPost = await raw('/forgot-password', { method: 'POST', form: {
  _token: token(forgotPage.text), identifier: registryNumber, full_name: 'Siswa Uji Laravel', email: registryEmail, class_id: String(classRow.id),
} });
const tokenRow = await dbOne('SELECT id FROM password_reset_tokens WHERE user_id=? ORDER BY id DESC LIMIT 1', [created.id]);
record('Permintaan reset password membuat token', forgotPost.status === 302 && Boolean(tokenRow), `HTTP ${forgotPost.status}`);

const rawToken = crypto.randomBytes(24).toString('hex');
await db.query('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))',
  [created.id, crypto.createHash('sha256').update(rawToken).digest('hex')]);
const resetPage = await follow(`/reset-password/${rawToken}`);
record('Halaman reset password tampil', resetPage.status === 200 && resetPage.text.includes('Buat password baru'), `HTTP ${resetPage.status}`);
const newPassword = `Baru${crypto.randomBytes(8).toString('hex')}!B`;
const resetPost = await raw(`/reset-password/${rawToken}`, { method: 'POST', form: {
  _token: token(resetPage.text), password: newPassword, password_confirm: newPassword,
} });
const loginPage = await follow('/login');
const loginPost = await raw('/login', { method: 'POST', form: { _token: token(loginPage.text), identifier: registryNumber, password: newPassword } });
record('Reset password berhasil & bisa login', resetPost.status === 302 && loginPost.status === 302, `reset=${resetPost.status} login=${loginPost.status}`);
const reuse = await raw(`/reset-password/${rawToken}`);
record('Token reset sekali pakai ditolak', reuse.status === 302 && reuse.location?.includes('/forgot-password'), `HTTP ${reuse.status} location=${reuse.location}`);

await db.end();
const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;

