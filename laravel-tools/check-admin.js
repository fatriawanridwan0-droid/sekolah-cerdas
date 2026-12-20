import dotenv from 'dotenv';

// Uji paritas modul admin Laravel tanpa mencetak kredensial.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;

const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const jar = new Map();
function cookieHeader() { return [...jar.entries()].map(([k, v]) => `${k}=${v}`).join('; '); }
async function raw(path, { method = 'GET', form = null } = {}) {
  const headers = {};
  if (jar.size) headers.cookie = cookieHeader();
  let body;
  if (form) {
    body = new URLSearchParams(form);
    headers['content-type'] = 'application/x-www-form-urlencoded';
  }
  const res = await fetch(BASE + path, { method, headers, body, redirect: 'manual' });
  if (typeof res.headers.getSetCookie === 'function') {
    for (const rawCookie of res.headers.getSetCookie()) {
      const pair = rawCookie.split(';')[0];
      const i = pair.indexOf('=');
      jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
    }
  }
  return { status: res.status, location: res.headers.get('location') || '', contentType: res.headers.get('content-type') || '', text: await res.text() };
}
async function follow(path, options = {}) {
  let current = path;
  let first = true;
  for (let i = 0; i < 8; i += 1) {
    const res = await raw(current, first ? options : {});
    first = false;
    if ([301, 302, 303, 307, 308].includes(res.status) && res.location) {
      const parsed = new URL(res.location, BASE);
      current = parsed.pathname + parsed.search;
      continue;
    }
    return { ...res, finalPath: current };
  }
  return { status: 0, text: '', finalPath: current };
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';

// Login admin
const loginPage = await follow('/login');
const loginPost = await raw('/login', { method: 'POST', form: { _token: token(loginPage.text), identifier: 'ADMIN001', password: env.SEED_ADMIN_PASSWORD } });
record('Login admin ADMIN001', loginPost.status === 302, `HTTP ${loginPost.status}`);

// Semua halaman admin
const pages = [
  ['/admin', 'Dashboard Admin'],
  ['/admin/users', 'Manajemen Pengguna'],
  ['/admin/roster', 'Daftar Induk Siswa'],
  ['/admin/classes', 'Kelas dan Jenjang'],
  ['/admin/subjects', 'Mata Pelajaran'],
  ['/admin/teaching-assignments', 'Penugasan Guru'],
  ['/admin/academic-years', 'Tahun Ajaran'],
  ['/admin/timetable', 'Jadwal Pelajaran'],
  ['/admin/announcements', 'Pengumuman'],
  ['/admin/reports', 'Laporan Sekolah'],
  ['/admin/users?q=GURU001&role=teacher', 'Manajemen Pengguna'],
  ['/admin/users?page=2', 'Manajemen Pengguna'],
  ['/admin/roster?page=2', 'Daftar Induk Siswa'],
];
for (const [path, heading] of pages) {
  const res = await follow(path);
  record(`GET ${path}`, res.status === 200 && res.text.includes(heading), `HTTP ${res.status}`);
}

// Ekspor CSV
const csv = await follow('/admin/users/export?role=teacher&q=GURU001');
record('Ekspor CSV pengguna sesuai filter', csv.status === 200 && csv.contentType.includes('text/csv') && csv.text.includes('GURU001') && !csv.text.includes('SD001'),
  `HTTP ${csv.status} type=${csv.contentType}`);

// Validasi Form Request (tidak membuat data: password kosong harus ditolak)
const invalidId = `UJI-VALID-${Date.now().toString(36).toUpperCase().slice(-5)}`;
const invalidFormPage = await follow('/admin/users');
const invalidPost = await raw('/admin/users', { method: 'POST', form: { _token: token(invalidFormPage.text), identifier: invalidId, full_name: 'Validasi Uji', role: 'teacher' } });
const invalidSearch = await follow(`/admin/users?q=${invalidId}`);
record('Validasi Form Request menolak akun tanpa password',
  invalidPost.status === 302 && invalidSearch.text.includes('Tidak ada pengguna yang cocok'),
  `HTTP ${invalidPost.status}`);

// CRUD mata pelajaran
const subjectCode = `LRV${Date.now().toString(36).toUpperCase().slice(-5)}`;
let page = await follow('/admin/subjects');
let csrf = token(page.text);
const createSubject = await raw('/admin/subjects', { method: 'POST', form: { _token: csrf, code: subjectCode, name: 'Mapel Laravel Uji', level_id: '' } });
page = await follow('/admin/subjects');
const subjectId = (page.text.match(new RegExp(`${subjectCode}</td>[\\s\\S]*?/admin/subjects/(\\d+)/edit`)) || [])[1];
record('Admin membuat mata pelajaran (Laravel)', createSubject.status === 302 && Boolean(subjectId), `HTTP ${createSubject.status} id=${subjectId}`);
const editPage = await follow(`/admin/subjects/${subjectId}/edit`);
const editPost = await raw(`/admin/subjects/${subjectId}/edit`, { method: 'POST', form: { _token: token(editPage.text), code: subjectCode, name: 'Mapel Laravel Uji Revisi', level_id: '', is_active: '1' } });
page = await follow('/admin/subjects');
record('Admin mengubah mata pelajaran (Laravel)', editPost.status === 302 && page.text.includes('Mapel Laravel Uji Revisi'), `HTTP ${editPost.status}`);
const deletePost = await raw(`/admin/subjects/${subjectId}/delete`, { method: 'POST', form: { _token: token(page.text) } });
page = await follow('/admin/subjects');
record('Admin menghapus mata pelajaran (Laravel)', deletePost.status === 302 && !page.text.includes(subjectCode), `HTTP ${deletePost.status}`);

// CRUD pengumuman
const annTitle = `[UJI-LRV] Pengumuman ${Date.now().toString(36).slice(-4)}`;
page = await follow('/admin/announcements');
csrf = token(page.text);
const createAnn = await raw('/admin/announcements', { method: 'POST', form: { _token: csrf, title: annTitle, body: 'Isi pengumuman uji Laravel.', audience: 'teachers' } });
page = await follow('/admin/announcements');
const annId = (page.text.match(new RegExp(`${annTitle.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[\\s\\S]*?/admin/announcements/(\\d+)/edit`)) || [])[1];
record('Admin membuat pengumuman (Laravel)', createAnn.status === 302 && Boolean(annId), `HTTP ${createAnn.status} id=${annId}`);
const annEditPage = await follow(`/admin/announcements/${annId}/edit`);
const annEdit = await raw(`/admin/announcements/${annId}/edit`, { method: 'POST', form: { _token: token(annEditPage.text), title: `${annTitle} revisi`, body: 'Isi setelah edit.', audience: 'all' } });
page = await follow('/admin/announcements');
record('Admin mengubah pengumuman (Laravel)', annEdit.status === 302 && page.text.includes(`${annTitle} revisi`), `HTTP ${annEdit.status}`);
const annDelete = await raw(`/admin/announcements/${annId}/delete`, { method: 'POST', form: { _token: token(page.text) } });
page = await follow('/admin/announcements');
record('Admin menghapus pengumuman (Laravel)', annDelete.status === 302 && !page.text.includes(`${annTitle} revisi`), `HTTP ${annDelete.status}`);

// Pengaman hapus kelas yang masih dipakai
page = await follow('/admin/classes');
const usedClassId = (page.text.match(/\/admin\/classes\/(\d+)\/delete/) || [])[1];
const classDelete = await raw(`/admin/classes/${usedClassId}/delete`, { method: 'POST', form: { _token: token(page.text) } });
page = await follow('/admin/classes');
record('Admin menolak hapus kelas yang masih dipakai (Laravel)', classDelete.status === 302 && page.text.includes('tidak dapat dihapus'), `HTTP ${classDelete.status}`);

const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
