import dotenv from 'dotenv';
import fs from 'node:fs';
import path from 'node:path';
import mysql from 'mysql2/promise';

// Menyimpan HTML hasil render Laravel untuk verifikasi visual di browser.
// Login dilakukan lewat HTTP dengan kredensial dari .env (tidak dicetak, tidak diketik ke browser).
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';

class Client {
  constructor() { this.jar = new Map(); }
  cookieHeader() { return [...this.jar.entries()].map(([k, v]) => `${k}=${v}`).join('; '); }
  async raw(p, { method = 'GET', form = null } = {}) {
    const headers = {};
    if (this.jar.size) headers.cookie = this.cookieHeader();
    let body;
    if (form) { body = new URLSearchParams(form); headers['content-type'] = 'application/x-www-form-urlencoded'; }
    const res = await fetch(BASE + p, { method, headers, body, redirect: 'manual' });
    if (typeof res.headers.getSetCookie === 'function') {
      for (const rawCookie of res.headers.getSetCookie()) {
        const pair = rawCookie.split(';')[0];
        const i = pair.indexOf('=');
        this.jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
      }
    }
    return { status: res.status, location: res.headers.get('location') || '', text: await res.text() };
  }
  async follow(p) {
    let current = p;
    for (let i = 0; i < 8; i += 1) {
      const res = await this.raw(current);
      if ([301, 302, 303, 307, 308].includes(res.status) && res.location) {
        const parsed = new URL(res.location, BASE);
        current = parsed.pathname + parsed.search;
        continue;
      }
      return res;
    }
    return { status: 0, text: '' };
  }
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';
async function login(client, identifier, password) {
  const page = await client.follow('/login');
  return client.raw('/login', { method: 'POST', form: { _token: token(page.text), identifier, password } });
}

const dir = 'D:/sekolah-cerdas/laravel-tools/ui-preview';
fs.mkdirSync(dir, { recursive: true });
async function save(client, file, url) {
  const res = await client.follow(url);
  const html = res.text.replace(/href="\/assets\//g, `href="${BASE}/assets/`);
  fs.writeFileSync(path.join(dir, file), html);
  console.log(`${file}: HTTP ${res.status} (${html.length} byte)`);
}

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: 'sekolah_cerdas_laravel', allowPublicKeyRetrieval: true, dateStrings: true,
});
const [[ta]] = await db.query(`SELECT ta.class_id, ta.subject_id FROM teaching_assignments ta
  JOIN users u ON u.id=ta.teacher_id WHERE u.identifier='GURU001' ORDER BY ta.id LIMIT 1`);
await db.end();

const admin = new Client();
await login(admin, 'ADMIN001', env.SEED_ADMIN_PASSWORD);
await save(admin, 'users.html', '/admin/users');
await save(admin, 'users-admin.html', '/admin/users?role=admin');
await save(admin, 'classes.html', '/admin/classes');
await save(admin, 'reports.html', '/admin/reports');
await save(admin, 'promotion.html', '/admin/promotion');

const guru = new Client();
await login(guru, 'GURU001', env.SEED_TEACHER_PASSWORD);
await save(guru, 'teacher.html', '/teacher');
if (ta) {
  await save(guru, 'attendance.html', `/teacher/attendance/${ta.class_id}?subject_id=${ta.subject_id}`);
  await save(guru, 'gradebook.html', `/teacher/gradebook?class_id=${ta.class_id}&subject_id=${ta.subject_id}`);
}

const siswa = new Client();
await login(siswa, 'SD001', env.SEED_STUDENT_PASSWORD);
await save(siswa, 'student.html', '/student');
await save(siswa, 'student-assignments.html', '/student/assignments');
await save(siswa, 'student-grades.html', '/student/grades');
await save(siswa, 'student-report.html', '/student/report');
await save(siswa, 'student-report-print.html', '/student/report/print');

