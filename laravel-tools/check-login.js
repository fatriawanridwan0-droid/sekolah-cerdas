import dotenv from 'dotenv';

// Uji paritas tahap 1 Laravel tanpa mencetak kredensial.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;

const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8000';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

function cookieHeader(jar) {
  return [...jar.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
}
async function req(path, { method = 'GET', form = null, jar = null } = {}) {
  const headers = {};
  if (jar && jar.size) headers.cookie = cookieHeader(jar);
  let body;
  if (form) {
    body = new URLSearchParams(form);
    headers['content-type'] = 'application/x-www-form-urlencoded';
  }
  const res = await fetch(BASE + path, { method, headers, body, redirect: 'manual' });
  if (jar && typeof res.headers.getSetCookie === 'function') {
    for (const raw of res.headers.getSetCookie()) {
      const pair = raw.split(';')[0];
      const i = pair.indexOf('=');
      jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
    }
  }
  return { status: res.status, location: res.headers.get('location') || '', text: await res.text() };
}
async function login(identifier, password) {
  const jar = new Map();
  const page = await req('/login', { jar });
  const csrf = (page.text.match(/name="_token" value="([^"]+)"/) || [])[1];
  const post = await req('/login', { method: 'POST', form: { _token: csrf, identifier, password }, jar });
  return { jar, post };
}

const student = await login('SD001', env.SEED_STUDENT_PASSWORD);
record('Login siswa SD001 di Laravel', student.post.status === 302 && ['/', BASE, BASE + '/'].includes(student.post.location), `HTTP ${student.post.status} location=${student.post.location}`);
const studentHome = await req('/', { jar: student.jar });
record('Siswa diarahkan ke /student', studentHome.status === 302 && ['/student', BASE + '/student'].includes(studentHome.location), `HTTP ${studentHome.status} location=${studentHome.location}`);
const studentPage = await req('/student', { jar: student.jar });
record('Dashboard siswa Laravel tampil', studentPage.status === 200 && studentPage.text.includes('Halo, ') && studentPage.text.includes('Catatan absensi bulan ini'), `HTTP ${studentPage.status}`);
const studentToAdmin = await req('/admin', { jar: student.jar });
record('Siswa ditolak dari /admin (403)', studentToAdmin.status === 403, `HTTP ${studentToAdmin.status}`);

const wrong = await login('SD001', 'password-salah-uji');
record('Password salah ditolak', wrong.post.status === 302 && wrong.post.location?.includes('/login'), `HTTP ${wrong.post.status} location=${wrong.post.location}`);

const admin = await login('ADMIN001', env.SEED_ADMIN_PASSWORD);
record('Login admin ADMIN001 di Laravel', admin.post.status === 302 && ['/', BASE, BASE + '/'].includes(admin.post.location), `HTTP ${admin.post.status} location=${admin.post.location}`);
const adminPage = await req('/admin', { jar: admin.jar });
record('Dashboard admin Laravel tampil', adminPage.status === 200 && adminPage.text.includes('Dashboard Admin') && adminPage.text.includes('Siswa aktif'), `HTTP ${adminPage.status}`);
const adminToTeacher = await req('/teacher', { jar: admin.jar });
record('Admin ditolak dari /teacher (403)', adminToTeacher.status === 403, `HTTP ${adminToTeacher.status}`);

const teacher = await login('GURU001', env.SEED_TEACHER_PASSWORD);
const teacherPage = await req('/teacher', { jar: teacher.jar });
record('Login guru & dashboard', teacher.post.status === 302 && teacherPage.status === 200 && teacherPage.text.includes('Selamat datang, '), `HTTP ${teacherPage.status}`);

const logout = await req('/logout', { method: 'POST', form: { _token: (adminPage.text.match(/name="_token" value="([^"]+)"/) || [])[1] }, jar: admin.jar });
const afterLogout = await req('/admin', { jar: admin.jar });
record('Logout menghapus sesi', logout.status === 302 && afterLogout.status === 302 && afterLogout.location?.includes('/login'), `logout=${logout.status} akses=${afterLogout.status}`);

const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;

