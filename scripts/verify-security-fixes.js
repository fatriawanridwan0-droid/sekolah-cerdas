import dotenv from 'dotenv';
import bcrypt from 'bcryptjs';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { pool } from '../src/db/pool.js';

dotenv.config({ quiet: true });

const BASE = process.env.TEST_BASE_URL || 'http://127.0.0.1:3000';
const SERVER_LOG = process.env.SERVER_LOG || '';
const ADMIN_ID = process.env.VERIFY_ADMIN_IDENTIFIER || 'ADMIN001';
const ADMIN_PW = process.env.SEED_ADMIN_PASSWORD || '';
const STUDENT_PW = process.env.SEED_STUDENT_PASSWORD || '';
const RID = Date.now().toString(36).toUpperCase().slice(-5);
const UJI_ID = `UJI-SEC-${RID}`;
const UJI_EMAIL = `uji.sec.${RID.toLowerCase()}@demo.sekolah.local`;
const PW1 = `SecA${crypto.randomBytes(8).toString('hex')}!`;
const PW2 = `SecB${crypto.randomBytes(8).toString('hex')}!`;
const PW3 = `SecC${crypto.randomBytes(8).toString('hex')}!`;

const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok: Boolean(ok), detail });
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

function getSetCookies(res) {
  if (typeof res.headers.getSetCookie === 'function') return res.headers.getSetCookie();
  const single = res.headers.get('set-cookie');
  return single ? [single] : [];
}

class Client {
  constructor() { this.cookies = new Map(); }
  cookieString() { return [...this.cookies.entries()].map(([k, v]) => `${k}=${v}`).join('; '); }
  async raw(targetPath, { method = 'GET', form = null, formData = null, headers = {}, binary = false } = {}) {
    if (/^https?:\/\//i.test(targetPath)) {
      const parsed = new URL(targetPath);
      targetPath = parsed.pathname + parsed.search;
    }
    const requestHeaders = { ...headers };
    const cookie = this.cookieString();
    if (cookie) requestHeaders.cookie = cookie;
    let body;
    if (form) {
      const params = new URLSearchParams();
      for (const [k, v] of Object.entries(form)) if (v !== undefined && v !== null) params.append(k, String(v));
      body = params;
      requestHeaders['content-type'] = 'application/x-www-form-urlencoded';
    } else if (formData) {
      body = formData;
    }
    const response = await fetch(BASE + targetPath, { method, headers: requestHeaders, body, redirect: 'manual', signal: AbortSignal.timeout(20000) });
    for (const rawCookie of getSetCookies(response)) {
      const first = rawCookie.split(';')[0];
      const idx = first.indexOf('=');
      if (idx > 0) this.cookies.set(first.slice(0, idx).trim(), first.slice(idx + 1).trim());
    }
    const result = { status: response.status, location: response.headers.get('location') || '' };
    if (binary) result.buffer = Buffer.from(await response.arrayBuffer());
    else result.text = await response.text();
    return result;
  }
  async get(targetPath) {
    let current = targetPath;
    for (let i = 0; i < 8; i += 1) {
      const res = await this.raw(current, { method: 'GET' });
      if ([301, 302, 303, 307, 308].includes(res.status) && res.location) {
        const parsed = new URL(res.location, BASE);
        current = parsed.pathname + parsed.search;
        continue;
      }
      return { ...res, finalPath: current };
    }
    return { status: 0, text: '', finalPath: current };
  }
  post(targetPath, form) { return this.raw(targetPath, { method: 'POST', form }); }
}

const extractCsrf = html => (String(html || '').match(/name="_csrf" value="([^"]+)"/) || [])[1] || '';
const extractFlash = html => {
  const m = String(html || '').match(/class="alert alert-[^"]*"[^>]*>\s*<span>([\s\S]*?)<\/span>/);
  return m ? m[1].replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/&#39;/g, "'").replace(/&quot;/g, '"').trim() : '';
};

async function login(identifier, password) {
  const client = new Client();
  const page = await client.raw('/login');
  const csrf = extractCsrf(page.text);
  const res = await client.raw('/login', { method: 'POST', form: { _csrf: csrf, identifier, password } });
  return { client, status: res.status, location: res.location };
}

async function main() {
  if (!ADMIN_PW || !STUDENT_PW) throw new Error('SEED_ADMIN_PASSWORD / SEED_STUDENT_PASSWORD tidak tersedia di .env');

  let tempUserId = null;
  try {
    // 1. Admin login & halaman pengguna dengan form reset password baru
    const adminLogin = await login(ADMIN_ID, ADMIN_PW);
    record('Login admin untuk uji keamanan', adminLogin.status === 302 && adminLogin.location === '/', `HTTP ${adminLogin.status}`);
    const admin = adminLogin.client;
    const adminHome = await admin.get('/admin/users');
    const adminCsrf = extractCsrf(adminHome.text);
    record('Form reset password meminta password sementara (tidak generate otomatis)',
      adminHome.status === 200 && /name="password_confirm"/.test(adminHome.text) && /autocomplete="new-password"/.test(adminHome.text),
      `HTTP ${adminHome.status}`);

    // 2. Buat akun guru uji sementara
    const createRes = await admin.post('/admin/users', {
      _csrf: adminCsrf, identifier: UJI_ID, full_name: 'Guru Uji Keamanan', email: UJI_EMAIL, role: 'teacher', password: PW1
    });
    const [userRows] = await pool.query('SELECT id, password_hash, must_change_password FROM users WHERE identifier=?', [UJI_ID]);
    tempUserId = userRows[0]?.id ? Number(userRows[0].id) : null;
    record('Admin membuat akun guru uji sementara', createRes.status === 302 && Boolean(tempUserId) && Number(userRows[0].must_change_password) === 1,
      `HTTP ${createRes.status} user_id=${tempUserId}`);

    // 3. Reset password oleh admin: admin mengisi password, flash tidak memuat password
    const resetRes = await admin.post(`/admin/users/${tempUserId}/reset-password`, {
      _csrf: adminCsrf, password: PW2, password_confirm: PW2
    });
    const usersAfterReset = await admin.get('/admin/users');
    const resetFlash = extractFlash(usersAfterReset.text);
    const [afterResetRows] = await pool.query('SELECT password_hash, must_change_password FROM users WHERE id=?', [tempUserId]);
    const pw2Matches = afterResetRows[0] ? await bcrypt.compare(PW2, afterResetRows[0].password_hash) : false;
    record('Reset password admin menyimpan password pilihan admin', resetRes.status === 302 && pw2Matches && Number(afterResetRows[0].must_change_password) === 1,
      `HTTP ${resetRes.status} password_cocok=${pw2Matches} must_change=${afterResetRows[0]?.must_change_password}`);
    record('Flash reset password tidak membocorkan password sementara',
      resetFlash.includes('Password sementara berhasil diperbarui') && !resetFlash.includes(PW2) && !resetFlash.includes('tampilkan satu kali'),
      `flash="${resetFlash}"`);

    // 4. Reset ditolak jika password tidak sama / terlalu pendek
    const badReset = await admin.post(`/admin/users/${tempUserId}/reset-password`, {
      _csrf: adminCsrf, password: PW3, password_confirm: `${PW3}x`
    });
    const badResetPage = await admin.get('/admin/users');
    const badFlash = extractFlash(badResetPage.text);
    record('Reset password admin menolak konfirmasi tidak sama', badReset.status === 302 && badFlash.includes('kedua kolom harus sama'), `flash="${badFlash}"`);

    // 5. Login guru dengan password sementara -> wajib ganti -> ganti password
    const teacherLogin = await login(UJI_ID, PW2);
    record('Login guru uji dengan password sementara diarahkan ganti password',
      teacherLogin.status === 302 && teacherLogin.location === '/account/change-password', `HTTP ${teacherLogin.status} location=${teacherLogin.location}`);
    const teacher = teacherLogin.client;
    const changePage = await teacher.get('/account/change-password');
    const changeCsrf = extractCsrf(changePage.text);
    const changeRes = await teacher.post('/account/change-password', {
      _csrf: changeCsrf, current_password: PW2, password: PW3, password_confirm: PW3
    });
    const teacherHome = await teacher.get('/teacher');
    record('Guru uji berhasil mengganti password dan membuka dashboard',
      changeRes.status === 302 && teacherHome.status === 200 && teacherHome.finalPath === '/teacher', `HTTP ${teacherHome.status} final=${teacherHome.finalPath}`);

    // 6. Admin nonaktifkan akun -> sesi lama langsung tidak berlaku
    const toggleOff = await admin.post(`/admin/users/${tempUserId}/toggle`, { _csrf: adminCsrf });
    const afterOff = await teacher.get('/teacher');
    record('Sesi guru langsung tidak berlaku setelah akun dinonaktifkan',
      toggleOff.status === 302 && afterOff.status === 200 && afterOff.finalPath === '/login',
      `toggle=${toggleOff.status} final=${afterOff.finalPath}`);
    const loginInactive = await login(UJI_ID, PW3);
    record('Login akun nonaktif ditolak', loginInactive.status === 302 && loginInactive.location === '/login', `location=${loginInactive.location}`);

    const toggleOn = await admin.post(`/admin/users/${tempUserId}/toggle`, { _csrf: adminCsrf });
    const loginActiveAgain = await login(UJI_ID, PW3);
    record('Akun diaktifkan kembali dan bisa login', toggleOn.status === 302 && loginActiveAgain.status === 302 && loginActiveAgain.location === '/', `location=${loginActiveAgain.location}`);

    // 7. Forgot password: token dibuat, log tidak memuat URL/token dan identifier tidak undefined
    const publicClient = new Client();
    const forgotPage = await publicClient.get('/forgot-password');
    const forgotCsrf = extractCsrf(forgotPage.text);
    const forgotRes = await publicClient.post('/forgot-password', {
      _csrf: forgotCsrf, identifier: UJI_ID, full_name: 'Guru Uji Keamanan', email: UJI_EMAIL
    });
    const [tokenRows] = await pool.query('SELECT id FROM password_reset_tokens WHERE user_id=?', [tempUserId]);
    record('POST /forgot-password membuat token reset', forgotRes.status === 302 && tokenRows.length >= 1, `HTTP ${forgotRes.status} tokens=${tokenRows.length}`);
    if (SERVER_LOG) {
      await sleep(350);
      const logText = fs.readFileSync(SERVER_LOG, 'utf8');
      const devLines = logText.split(/\r?\n/).filter(line => line.includes('[DEV ONLY]'));
      const lastLine = devLines.length ? devLines[devLines.length - 1] : '';
      const noToken = !/reset-password\/[A-Za-z0-9_-]{10,}/.test(lastLine);
      const hasIdentifier = lastLine.includes(UJI_ID);
      record('Log dev mencatat permintaan reset tanpa URL/token dan identifier benar',
        devLines.length > 0 && noToken && hasIdentifier && !lastLine.includes('for undefined'),
        `baris_terakhir="${lastLine}"`);
    } else {
      record('Log dev mencatat permintaan reset tanpa URL/token dan identifier benar', false, 'SERVER_LOG tidak diberikan');
    }

    // 8. Upload multipart CSRF salah tidak meninggalkan file
    const uploadDir = path.resolve('storage/uploads');
    const beforeFiles = new Set(fs.existsSync(uploadDir) ? fs.readdirSync(uploadDir) : []);
    const studentLogin = await login('SD001', STUDENT_PW);
    const student = studentLogin.client;
    const studentPage = await student.get('/student/assignments');
    const studentCsrf = extractCsrf(studentPage.text);
    const assignmentMatch = studentPage.text.match(/action="\/student\/assignments\/(\d+)\/submit"/);
    const assignmentId = assignmentMatch ? Number(assignmentMatch[1]) : null;
    let csrfUpload = { status: 0 };
    if (assignmentId) {
      const fd = new FormData();
      fd.append('_csrf', 'token-salah-uji');
      fd.append('answer_text', 'Tidak boleh tersimpan');
      fd.append('attachment', new Blob([Buffer.from('%PDF-1.4\n%%EOF\n')], { type: 'application/pdf' }), 'uji-sec-csrf.pdf');
      csrfUpload = await student.raw(`/student/assignments/${assignmentId}/submit`, { method: 'POST', formData: fd });
    }
    const afterFiles = fs.existsSync(uploadDir) ? fs.readdirSync(uploadDir) : [];
    const newFiles = afterFiles.filter(name => !beforeFiles.has(name));
    record('Upload CSRF salah ditolak 403 tanpa menyisakan file orphan',
      Boolean(assignmentId) && csrfUpload.status === 403 && newFiles.length === 0,
      `HTTP ${csrfUpload.status} file_baru=${newFiles.length}`);
    record('Cookie/CSRF siswa tetap valid untuk halaman berikutnya', studentCsrf.length > 0, `csrf_ada=${Boolean(studentCsrf)}`);
  } finally {
    // Bersihkan akun uji sementara dan tokennya; audit_logs tetap tersimpan sebagai jejak.
    if (tempUserId) {
      await pool.query('DELETE FROM password_reset_tokens WHERE user_id=?', [tempUserId]).catch(() => {});
      await pool.query("DELETE FROM user_sessions WHERE JSON_VALID(data)=1 AND JSON_UNQUOTE(JSON_EXTRACT(data,'$.user.id'))=?", [String(tempUserId)]).catch(() => {});
      await pool.query('DELETE FROM users WHERE id=?', [tempUserId]).catch(() => {});
    }
  }

  const passed = results.filter(r => r.ok).length;
  const failed = results.filter(r => !r.ok).length;
  const stamp = new Date().toISOString().replace(/[-:T]/g, '').slice(0, 14);
  const text = [
    `VERIFIKASI PERBAIKAN KEAMANAN — ${new Date().toISOString()}`,
    `TOTAL=${results.length} PASS=${passed} FAIL=${failed}`,
    '',
    ...results.map(r => `${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`)
  ].join('\n');
  const outPath = path.resolve('backups', `verify-security-fixes-${stamp}.txt`);
  fs.mkdirSync(path.dirname(outPath), { recursive: true });
  fs.writeFileSync(outPath, text, 'utf8');
  console.log(`RESULT total=${results.length} pass=${passed} fail=${failed}`);
  console.log(`REPORT=${outPath}`);
  for (const r of results.filter(r => !r.ok)) console.log(`FAIL | ${r.name} | ${r.detail}`);
}

main()
  .catch(error => { console.error('SECURITY_TEST_ERROR:', error.message); process.exitCode = 1; })
  .finally(async () => { await pool.end().catch(() => {}); });
