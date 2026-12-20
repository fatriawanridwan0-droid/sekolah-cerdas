import dotenv from 'dotenv';
import bcrypt from 'bcryptjs';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { pool } from '../src/db/pool.js';

dotenv.config({ quiet: true });

const BASE = process.env.TEST_BASE_URL || 'http://127.0.0.1:3000';
const SERVER_LOG = process.env.SERVER_LOG || '';
const RID = Date.now().toString(36).toUpperCase().slice(-5);
const UJI_GURU_ID = `UJI-GURU-${RID}`;
const UJI_REG_ID = `UJI-REG-${RID}`;
const UJI_REG_NAME = 'Siswa Uji Registrasi';
const UJI_REG_EMAIL = `uji.reg.${RID.toLowerCase()}@demo.sekolah.local`;
const ADMIN_PW = process.env.SEED_ADMIN_PASSWORD || 'AdminDemo!2026';
const TEACHER_PW = process.env.SEED_TEACHER_PASSWORD || 'GuruDemo!2026';
const STUDENT_PW = process.env.SEED_STUDENT_PASSWORD || 'SiswaDemo!2026';
const UJI_GURU_TEMP_PW = `Uji${crypto.randomBytes(8).toString('hex')}!A`;
const UJI_GURU_RESET_PW = `ResetGuru${crypto.randomBytes(8).toString('hex')}!R`;
const UJI_GURU_NEW_PW = `Guru${crypto.randomBytes(8).toString('hex')}!B`;
const UJI_REG_PW = `Siswa${crypto.randomBytes(8).toString('hex')}!C`;
const UJI_REG_NEW_PW = `Reset${crypto.randomBytes(8).toString('hex')}!D`;

const tests = [];
const findings = [];
const state = {};

function record(name, ok, detail = '') {
  tests.push({ name, ok: Boolean(ok), detail });
}
function finding(name, detail) {
  findings.push({ name, detail });
}

async function dbAll(sql, params = []) {
  const [rows] = await pool.query(sql, params);
  return rows;
}
async function dbOne(sql, params = []) {
  const rows = await dbAll(sql, params);
  return rows[0] || null;
}

function cookieHeaderFromSetCookies(setCookies) {
  const map = new Map();
  for (const raw of setCookies || []) {
    const first = raw.split(';')[0];
    const idx = first.indexOf('=');
    if (idx > 0) map.set(first.slice(0, idx).trim(), first.slice(idx + 1).trim());
  }
  return map;
}
function getSetCookies(res) {
  if (typeof res.headers.getSetCookie === 'function') return res.headers.getSetCookie();
  const single = res.headers.get('set-cookie');
  return single ? [single] : [];
}

class Client {
  constructor() {
    this.cookies = new Map();
  }
  cookieString() {
    return [...this.cookies.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
  }
  async rawRequest(targetPath, { method = 'GET', form = null, formData = null, headers = {}, binary = false } = {}) {
    if (/^https?:\/\//i.test(targetPath)) {
      const parsedTarget = new URL(targetPath);
      targetPath = parsedTarget.pathname + parsedTarget.search;
    }
    const requestHeaders = { ...headers };
    const cookie = this.cookieString();
    if (cookie) requestHeaders.cookie = cookie;
    let body;
    if (form) {
      const params = new URLSearchParams();
      for (const [key, value] of Object.entries(form)) {
        if (value !== undefined && value !== null) params.append(key, String(value));
      }
      body = params;
      requestHeaders['content-type'] = 'application/x-www-form-urlencoded';
    } else if (formData) {
      body = formData;
    }
    const response = await fetch(BASE + targetPath, {
      method,
      headers: requestHeaders,
      body,
      redirect: 'manual',
      signal: AbortSignal.timeout(20000)
    });
    const setCookies = getSetCookies(response);
    for (const [key, value] of cookieHeaderFromSetCookies(setCookies)) this.cookies.set(key, value);
    const result = {
      status: response.status,
      location: response.headers.get('location') || '',
      contentType: response.headers.get('content-type') || '',
      contentDisposition: response.headers.get('content-disposition') || '',
      headers: response.headers
    };
    if (binary) result.buffer = Buffer.from(await response.arrayBuffer());
    else result.text = await response.text();
    return result;
  }
  async follow(targetPath, options = {}) {
    let current = targetPath;
    let first = true;
    for (let i = 0; i < 8; i += 1) {
      const opts = first ? options : { headers: options.headers || {}, binary: options.binary };
      const res = await this.rawRequest(current, opts);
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
  get(targetPath, options = {}) {
    return this.follow(targetPath, { ...options, method: 'GET' });
  }
  post(targetPath, form, headers = {}) {
    return this.rawRequest(targetPath, { method: 'POST', form, headers });
  }
}

function extractCsrf(html) {
  return (String(html || '').match(/name="_csrf" value="([^"]+)"/) || [])[1] || '';
}
function pageTitle(html) {
  return (String(html || '').match(/<title>([^<]*)<\/title>/i) || [])[1]?.trim() || '';
}
function extractFlash(html) {
  const m = String(html || '').match(/class="alert alert-[^"]*"[^>]*>\s*<span>([\s\S]*?)<\/span>/);
  return m ? m[1].replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/&#39;/g, "'").replace(/&quot;/g, '"').trim() : '';
}
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));

async function login(identifier, password) {
  const client = new Client();
  const loginPage = await client.rawRequest('/login');
  const csrf = extractCsrf(loginPage.text);
  if (!csrf) return { client, status: 0, location: 'NO_CSRF', loginPage };
  const post = await client.rawRequest('/login', {
    method: 'POST',
    form: { _csrf: csrf, identifier, password }
  });
  return { client, status: post.status, location: post.location, loginPage };
}

function tableRows(html) {
  return (String(html || '').match(/<tr>/g) || []).length;
}

async function main() {
  // 0. Baseline demo data
  const baseline = await dbOne(`SELECT
    (SELECT COUNT(*) FROM users WHERE role='student') AS students,
    (SELECT COUNT(*) FROM users WHERE role='teacher') AS teachers,
    (SELECT COUNT(*) FROM users WHERE role='admin') AS admins,
    (SELECT COUNT(*) FROM student_registry) AS registry,
    (SELECT COUNT(*) FROM classes) AS classes,
    (SELECT COUNT(*) FROM teaching_assignments) AS teaching_assignments,
    (SELECT COUNT(*) FROM timetable) AS timetable,
    (SELECT COUNT(*) FROM assignments) AS assignments,
    (SELECT COUNT(*) FROM grades) AS grades,
    (SELECT COUNT(*) FROM attendance_sessions) AS attendance_sessions,
    (SELECT COUNT(*) FROM attendance_records) AS attendance_records,
    (SELECT COUNT(*) FROM announcements) AS announcements`);
  const sizeDist = await dbAll(`SELECT MIN(total) min_size, MAX(total) max_size, COUNT(*) classes
    FROM (SELECT c.id, COUNT(u.id) total FROM classes c JOIN academic_years ay ON ay.id=c.academic_year_id AND ay.is_active=1
      LEFT JOIN users u ON u.class_id=c.id AND u.role='student' AND u.identifier NOT LIKE 'UJI-%' GROUP BY c.id) x`);
  record('Data demo: 1.000 siswa aktif', baseline.students >= 1000, `students=${baseline.students}, registry=${baseline.registry}, classes=${baseline.classes}`);
  record('Data demo: sebaran kelas 33-34 siswa', sizeDist[0].classes === 30 && Number(sizeDist[0].min_size) >= 33 && Number(sizeDist[0].max_size) <= 34,
    `classes=${sizeDist[0].classes}, min=${sizeDist[0].min_size}, max=${sizeDist[0].max_size}`);
  record('Data demo: penugasan & jadwal lengkap', baseline.teaching_assignments >= 90 && baseline.timetable >= 90, `teaching=${baseline.teaching_assignments}, timetable=${baseline.timetable}`);

  // 1. Public/basic
  const publicClient = new Client();
  const health = await publicClient.rawRequest('/health');
  let healthJson = {};
  try { healthJson = JSON.parse(health.text); } catch {}
  record('GET /health', health.status === 200 && healthJson.status === 'ok' && healthJson.database === 'connected', `HTTP ${health.status}`);
  const notFound = await publicClient.get('/halaman-tidak-ada-uji');
  record('Halaman 404', notFound.status === 404 && pageTitle(notFound.text).includes('tidak ditemukan'), `HTTP ${notFound.status} title="${pageTitle(notFound.text)}"`);

  // 2. Admin login (ADMIN001 demo)
  const adminLogin = await login('ADMIN001', ADMIN_PW);
  record('Login admin demo ADMIN001', adminLogin.status === 302 && adminLogin.location === '/', `HTTP ${adminLogin.status} location=${adminLogin.location}`);
  const admin = adminLogin.client;
  const adminHome = await admin.get('/');
  record('Admin diarahkan ke /admin', adminHome.status === 200 && adminHome.finalPath === '/admin' && pageTitle(adminHome.text).includes('Dashboard Admin'),
    `HTTP ${adminHome.status} final=${adminHome.finalPath}`);
  const adminCsrf = extractCsrf(adminHome.text);
  state.adminCsrf = adminCsrf;

  const adminDashboard = await admin.get('/admin');
  const dashboardStudents = Number((adminDashboard.text.match(/Siswa aktif<\/span><strong>(\d+)<\/strong>/) || [])[1] || -1);
  const activeStudentCount = Number((await dbOne("SELECT COUNT(*) c FROM users WHERE role='student' AND is_active=1")).c);
  record('Dashboard admin menampilkan jumlah siswa aktif', adminDashboard.status === 200 && dashboardStudents === activeStudentCount,
    `HTTP ${adminDashboard.status} tampil=${dashboardStudents} db=${activeStudentCount}`);

  const usersPage = await admin.get('/admin/users');
  const usersShown = Number((usersPage.text.match(/<h2>Daftar pengguna<\/h2><p>(\d+) akun terdaftar/) || [])[1] || 0);
  const totalUsersNow = Number((await dbOne('SELECT COUNT(*) c FROM users')).c);
  record('GET /admin/users menampilkan total akun akurat', usersPage.status === 200 && usersShown === totalUsersNow, `HTTP ${usersPage.status} total_tampil=${usersShown} total_db=${totalUsersNow}`);
  if (usersShown !== totalUsersNow) {
    finding('Halaman /admin/users tidak menampilkan total akun yang akurat',
      `Halaman /admin/users menampilkan total ${usersShown}, sedangkan di database ada ${totalUsersNow} akun.`);
  }
  const usersPage2 = await admin.get('/admin/users?page=2');
  record('GET /admin/users halaman 2 berfungsi', usersPage2.status === 200 && /Halaman 2 dari \d+/.test(usersPage2.text), `HTTP ${usersPage2.status}`);
  const usersSearch = await admin.get('/admin/users?q=GURU001&role=teacher');
  const usersSearchTotal = Number((usersSearch.text.match(/<h2>Daftar pengguna<\/h2><p>(\d+) akun terdaftar sesuai filter/) || [])[1] || 0);
  record('GET /admin/users pencarian dan filter berfungsi', usersSearch.status === 200 && usersSearchTotal >= 1 && usersSearchTotal < totalUsersNow && usersSearch.text.includes('GURU001'),
    `HTTP ${usersSearch.status} total=${usersSearchTotal}`);

  const rosterPage = await admin.get('/admin/roster');
  const rosterShown = Number((rosterPage.text.match(/<h2>Daftar siswa<\/h2><p>(\d+) record daftar induk/) || [])[1] || 0);
  const registryCount = Number((await dbOne('SELECT COUNT(*) c FROM student_registry')).c);
  record('GET /admin/roster menampilkan total record akurat', rosterPage.status === 200 && rosterShown === registryCount, `HTTP ${rosterPage.status} total_tampil=${rosterShown} total_db=${registryCount}`);
  if (rosterShown !== registryCount) {
    finding('Halaman /admin/roster tidak menampilkan total record yang akurat',
      `Halaman /admin/roster menampilkan total ${rosterShown}, sedangkan di database ada ${registryCount} record.`);
  }
  const rosterPage2 = await admin.get('/admin/roster?page=2');
  record('GET /admin/roster halaman 2 berfungsi', rosterPage2.status === 200 && /Halaman 2 dari \d+/.test(rosterPage2.text), `HTTP ${rosterPage2.status}`);
  const sampleRegistry = await dbOne('SELECT student_number FROM student_registry ORDER BY id LIMIT 1');
  const rosterSearch = await admin.get(`/admin/roster?q=${encodeURIComponent(sampleRegistry.student_number)}`);
  const rosterSearchTotal = Number((rosterSearch.text.match(/<h2>Daftar siswa<\/h2><p>(\d+) record daftar induk sesuai filter/) || [])[1] || 0);
  record('GET /admin/roster pencarian dan filter berfungsi', rosterSearch.status === 200 && rosterSearchTotal >= 1 && rosterSearchTotal <= registryCount && rosterSearch.text.includes(sampleRegistry.student_number),
    `HTTP ${rosterSearch.status} total=${rosterSearchTotal}`);

  const usersCsv = await admin.get('/admin/users/export?role=teacher&q=GURU001');
  record('GET /admin/users/export menghasilkan CSV sesuai filter',
    usersCsv.status === 200 && usersCsv.contentType.includes('text/csv') && usersCsv.text.includes('GURU001') && !usersCsv.text.includes('SD001'),
    `HTTP ${usersCsv.status} type=${usersCsv.contentType}`);
  const rosterCsv = await admin.get(`/admin/roster/export?q=${encodeURIComponent(sampleRegistry.student_number)}`);
  record('GET /admin/roster/export menghasilkan CSV sesuai filter',
    rosterCsv.status === 200 && rosterCsv.contentType.includes('text/csv') && rosterCsv.text.includes(sampleRegistry.student_number),
    `HTTP ${rosterCsv.status} type=${rosterCsv.contentType}`);

  // 2a. Admin copy of subject/class/teacher IDs
  const levels = await dbAll('SELECT id, code FROM levels');
  const levelId = Object.fromEntries(levels.map(row => [row.code, Number(row.id)]));
  const subjects = await dbAll('SELECT id, code FROM subjects');
  const subjectId = Object.fromEntries(subjects.map(row => [row.code, Number(row.id)]));
  const activeYear = await dbOne('SELECT id, name FROM academic_years WHERE is_active=1 ORDER BY id LIMIT 1');
  const oldYearId = Number(activeYear.id);
  const users = await dbAll("SELECT id, identifier FROM users WHERE identifier IN ('GURU001','GURU002','GURU003','GURU004','SD001','SD002')");
  const userId = Object.fromEntries(users.map(row => [row.identifier, Number(row.id)]));
  const classRows = await dbAll(`SELECT c.id, c.name, l.code FROM classes c JOIN levels l ON l.id=c.level_id WHERE c.academic_year_id=?`, [oldYearId]);
  const classByName = Object.fromEntries(classRows.map(row => [row.name, Number(row.id)]));
  const class5A = classByName['5A'];
  const class5B = classByName['5B'];
  state.class5A = class5A;

  const raporAdminPage = await admin.get(`/admin/users/${userId.SD001}/report`);
  record('Admin membuka rapor siswa', raporAdminPage.status === 200 && raporAdminPage.text.includes('RAPOR PESERTA DIDIK') && raporAdminPage.text.includes('SD001'),
    `HTTP ${raporAdminPage.status}`);

  // 2b. Admin create teacher
  const createUserPost = await admin.post('/admin/users', {
    _csrf: adminCsrf,
    identifier: UJI_GURU_ID,
    full_name: 'Guru Uji Sistem',
    email: `uji.guru.${RID.toLowerCase()}@demo.sekolah.local`,
    role: 'teacher',
    password: UJI_GURU_TEMP_PW
  });
  const ujiGuru = await dbOne('SELECT id, identifier, role, is_active, must_change_password FROM users WHERE identifier=?', [UJI_GURU_ID]);
  record('Admin membuat akun guru', createUserPost.status === 302 && Boolean(ujiGuru) && ujiGuru.role === 'teacher' && Number(ujiGuru.must_change_password) === 1,
    `HTTP ${createUserPost.status} role=${ujiGuru?.role} must_change=${ujiGuru?.must_change_password}`);
  state.ujiGuruId = Number(ujiGuru?.id);

  const userEditPage = await admin.get(`/admin/users/${state.ujiGuruId}/edit`);
  record('Admin membuka form edit pengguna', userEditPage.status === 200 && userEditPage.text.includes(UJI_GURU_ID), `HTTP ${userEditPage.status}`);
  const editedEmail = `uji.guru.edit.${RID.toLowerCase()}@demo.sekolah.local`;
  const userEditRes = await admin.post(`/admin/users/${state.ujiGuruId}/edit`, { _csrf: adminCsrf, full_name: 'Guru Uji Sistem (edit)', email: editedEmail });
  const userEdited = await dbOne('SELECT full_name, email FROM users WHERE id=?', [state.ujiGuruId]);
  record('Admin mengubah data pengguna', userEditRes.status === 302 && userEdited?.full_name === 'Guru Uji Sistem (edit)' && userEdited?.email === editedEmail,
    `HTTP ${userEditRes.status} nama=${userEdited?.full_name}`);
  const guru1Email = (await dbOne('SELECT email FROM users WHERE identifier=?', ['GURU001']))?.email;
  await admin.post(`/admin/users/${state.ujiGuruId}/edit`, { _csrf: adminCsrf, full_name: 'Guru Uji Sistem (edit)', email: guru1Email });
  const userEmailAfterDup = await dbOne('SELECT email FROM users WHERE id=?', [state.ujiGuruId]);
  record('Admin menolak email pengguna yang sudah dipakai', guru1Email !== editedEmail && userEmailAfterDup?.email === editedEmail,
    `email_tetap=${userEmailAfterDup?.email === editedEmail}`);
  const dupUserRes = await admin.post('/admin/users', { _csrf: adminCsrf, identifier: `UJI-DUP-${RID}`, full_name: 'Akun Email Duplikat', email: editedEmail, role: 'teacher', password: 'Duplikat!12345' });
  const dupUser = await dbOne('SELECT id FROM users WHERE identifier=?', [`UJI-DUP-${RID}`]);
  record('Admin menolak pembuatan akun dengan email duplikat', dupUserRes.status === 302 && !dupUser, `HTTP ${dupUserRes.status} akun_dibuat=${Boolean(dupUser)}`);

  // 2c. Admin reset password: admin mengisi password sementara, flash tidak memuat password
  const tempTeacherPassword = UJI_GURU_RESET_PW;
  const resetPost = await admin.post(`/admin/users/${state.ujiGuruId}/reset-password`, {
    _csrf: adminCsrf,
    password: tempTeacherPassword,
    password_confirm: tempTeacherPassword
  });
  const afterResetPage = await admin.get('/admin/users');
  const resetFlash = extractFlash(afterResetPage.text);
  const resetSuccess = resetPost.status === 302 && resetFlash.includes('Password sementara berhasil diperbarui');
  const resetLeaksPassword = Boolean(tempTeacherPassword) && resetFlash.includes(tempTeacherPassword);
  record('Admin reset password guru', resetSuccess && !resetLeaksPassword,
    `HTTP ${resetPost.status} flash_sukses=${resetSuccess} flash_bocor_password=${resetLeaksPassword}`);
  if (resetLeaksPassword) {
    finding('Password sementara hasil reset admin ditampilkan di halaman/HTML',
      'Pesan flash /admin/users memuat password sementara secara langsung sehingga dapat terlihat di layar, riwayat browser, atau log akses.');
  }

  // 2d. Admin create academic year, class, subject, teaching assignment
  const newYearName = `2027/2028-${RID}`;
  const yearPost = await admin.post('/admin/academic-years', { _csrf: adminCsrf, name: newYearName, starts_on: '2027-07-01', ends_on: '2028-06-30' });
  const newYear = await dbOne('SELECT id, is_active FROM academic_years WHERE name=?', [newYearName]);
  record('Admin membuat tahun ajaran', yearPost.status === 302 && Boolean(newYear) && Number(newYear.is_active) === 0, `HTTP ${yearPost.status}`);
  state.newYearId = Number(newYear?.id);

  const newClassRes = await admin.post('/admin/classes', {
    _csrf: adminCsrf,
    level_id: levelId.SD,
    academic_year_id: state.newYearId,
    grade_number: 6,
    section: 'A',
    homeroom_teacher_id: userId.GURU001
  });
  const newClass = await dbOne('SELECT id, name, homeroom_teacher_id FROM classes WHERE academic_year_id=? AND level_id=? AND grade_number=6 AND section=?', [state.newYearId, levelId.SD, 'A']);
  record('Admin membuat kelas di tahun ajaran baru', newClassRes.status === 302 && newClass?.name === '6A', `HTTP ${newClassRes.status} class=${newClass?.name}`);
  state.newClassId = Number(newClass?.id);

  const classEditPage = await admin.get(`/admin/classes/${state.newClassId}/edit`);
  record('Admin membuka form edit kelas', classEditPage.status === 200 && classEditPage.text.includes('Edit Kelas'), `HTTP ${classEditPage.status}`);
  const classEditRes = await admin.post(`/admin/classes/${state.newClassId}/edit`, { _csrf: adminCsrf, section: 'B', homeroom_teacher_id: userId.GURU001 });
  const classEdited = await dbOne('SELECT name, section FROM classes WHERE id=?', [state.newClassId]);
  record('Admin mengubah rombel kelas', classEditRes.status === 302 && classEdited?.name === '6B' && classEdited?.section === 'B',
    `HTTP ${classEditRes.status} nama=${classEdited?.name}`);

  await admin.post('/admin/classes', { _csrf: adminCsrf, level_id: levelId.SD, academic_year_id: state.newYearId, grade_number: 6, section: 'C' });
  const tmpClass = await dbOne('SELECT id FROM classes WHERE academic_year_id=? AND section=?', [state.newYearId, 'C']);
  const tmpClassDelete = await admin.post(`/admin/classes/${tmpClass?.id ?? 0}/delete`, { _csrf: adminCsrf });
  const tmpClassGone = tmpClass ? await dbOne('SELECT id FROM classes WHERE id=?', [tmpClass.id]) : null;
  record('Admin menghapus kelas tanpa data terkait', Boolean(tmpClass) && tmpClassDelete.status === 302 && !tmpClassGone,
    `HTTP ${tmpClassDelete.status} masih_ada=${Boolean(tmpClassGone)}`);

  const dupClassRes = await admin.post('/admin/classes', {
    _csrf: adminCsrf, level_id: levelId.SD, academic_year_id: oldYearId, grade_number: 5, section: 'A', homeroom_teacher_id: userId.GURU001
  });
  const dupClassFlash = extractFlash((await admin.get('/admin/classes')).text);
  record('Admin menolak kelas duplikat', dupClassRes.status === 302 && dupClassFlash.includes('sudah terdaftar'), `flash="${dupClassFlash}"`);

  const newSubjectCode = `SENI-${RID}`;
  const subjectRes = await admin.post('/admin/subjects', { _csrf: adminCsrf, code: newSubjectCode, name: 'Seni Budaya', level_id: levelId.SD });
  const newSubject = await dbOne('SELECT id, code FROM subjects WHERE code=?', [newSubjectCode]);
  record('Admin membuat mata pelajaran', subjectRes.status === 302 && Boolean(newSubject), `HTTP ${subjectRes.status}`);
  state.newSubjectId = Number(newSubject?.id);

  const subjectEditPage = await admin.get(`/admin/subjects/${state.newSubjectId}/edit`);
  record('Admin membuka form edit mata pelajaran', subjectEditPage.status === 200 && subjectEditPage.text.includes(newSubjectCode), `HTTP ${subjectEditPage.status}`);
  const subjectEditRes = await admin.post(`/admin/subjects/${state.newSubjectId}/edit`, {
    _csrf: adminCsrf, code: newSubjectCode, name: 'Seni Budaya Revisi', level_id: levelId.SD, is_active: 'on'
  });
  const subjectEdited = await dbOne('SELECT name, is_active FROM subjects WHERE id=?', [state.newSubjectId]);
  record('Admin mengubah mata pelajaran', subjectEditRes.status === 302 && subjectEdited?.name === 'Seni Budaya Revisi' && Number(subjectEdited?.is_active) === 1,
    `HTTP ${subjectEditRes.status} nama=${subjectEdited?.name}`);

  const tmpSubjectCode = `HPS-${RID}`;
  await admin.post('/admin/subjects', { _csrf: adminCsrf, code: tmpSubjectCode, name: 'Mapel Sementara', level_id: levelId.SD });
  const tmpSubject = await dbOne('SELECT id FROM subjects WHERE code=?', [tmpSubjectCode]);
  const tmpSubjectDelete = await admin.post(`/admin/subjects/${tmpSubject?.id ?? 0}/delete`, { _csrf: adminCsrf });
  const tmpSubjectGone = tmpSubject ? await dbOne('SELECT id FROM subjects WHERE id=?', [tmpSubject.id]) : null;
  record('Admin menghapus mata pelajaran tanpa data terkait', Boolean(tmpSubject) && tmpSubjectDelete.status === 302 && !tmpSubjectGone,
    `HTTP ${tmpSubjectDelete.status} masih_ada=${Boolean(tmpSubjectGone)}`);

  const taRes = await admin.post('/admin/teaching-assignments', {
    _csrf: adminCsrf, teacher_id: userId.GURU002, class_id: state.newClassId, subject_id: state.newSubjectId
  });
  const newTa = await dbOne('SELECT id FROM teaching_assignments WHERE teacher_id=? AND class_id=? AND subject_id=?', [userId.GURU002, state.newClassId, state.newSubjectId]);
  record('Admin membuat penugasan guru', taRes.status === 302 && Boolean(newTa), `HTTP ${taRes.status}`);
  state.newTaId = Number(newTa?.id);

  const subjectDeleteRefused = await admin.post(`/admin/subjects/${state.newSubjectId}/delete`, { _csrf: adminCsrf });
  const subjectStill = await dbOne('SELECT id FROM subjects WHERE id=?', [state.newSubjectId]);
  const subjectRefuseFlash = extractFlash((await admin.get('/admin/subjects')).text);
  record('Admin menolak hapus mata pelajaran yang masih dipakai', subjectDeleteRefused.status === 302 && Boolean(subjectStill) && subjectRefuseFlash.includes('tidak dapat dihapus'),
    `HTTP ${subjectDeleteRefused.status} masih_ada=${Boolean(subjectStill)}`);

  // 2e. Admin timetable success + conflict rejection
  const slots = [['07:00', '08:30'], ['08:30', '10:00'], ['10:15', '11:45'], ['13:00', '14:30'], ['14:30', '16:00'], ['16:00', '17:30']];
  const toMin = t => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
  const teacherBusy = await dbAll(`SELECT t.day_of_week, t.starts_at, t.ends_at FROM timetable t JOIN teaching_assignments ta ON ta.id=t.teaching_assignment_id WHERE ta.teacher_id=?`, [userId.GURU002]);
  let freeSlot = null;
  for (let day = 1; day <= 6 && !freeSlot; day += 1) {
    for (const [start, end] of slots) {
      const s = toMin(start); const e = toMin(end);
      const conflict = teacherBusy.some(row => Number(row.day_of_week) === day && s < toMin(String(row.ends_at).slice(0, 5)) && e > toMin(String(row.starts_at).slice(0, 5)));
      if (!conflict) { freeSlot = { day, start, end }; break; }
    }
  }
  let timetableRes = null;
  if (freeSlot) {
    timetableRes = await admin.post('/admin/timetable', {
      _csrf: adminCsrf, teaching_assignment_id: state.newTaId, day_of_week: freeSlot.day,
      starts_at: freeSlot.start, ends_at: freeSlot.end, room: 'R-6A'
    });
  }
  const scheduleCount = Number((await dbOne('SELECT COUNT(*) c FROM timetable WHERE teaching_assignment_id=?', [state.newTaId])).c);
  record('Admin menambah jadwal pelajaran', timetableRes?.status === 302 && scheduleCount === 1, `HTTP ${timetableRes?.status} count=${scheduleCount}`);
  let conflictFlash = '';
  if (freeSlot) {
    await admin.post('/admin/timetable', {
      _csrf: adminCsrf, teaching_assignment_id: state.newTaId, day_of_week: freeSlot.day,
      starts_at: freeSlot.start, ends_at: freeSlot.end, room: 'R-6A'
    });
    conflictFlash = extractFlash((await admin.get('/admin/timetable')).text);
  }
  const scheduleCountAfter = Number((await dbOne('SELECT COUNT(*) c FROM timetable WHERE teaching_assignment_id=?', [state.newTaId])).c);
  record('Admin menolak jadwal bentrok', conflictFlash.includes('Jadwal bentrok') && scheduleCountAfter === 1, `flash="${conflictFlash}"`);

  const classDeleteRefused = await admin.post(`/admin/classes/${state.newClassId}/delete`, { _csrf: adminCsrf });
  const classStill = await dbOne('SELECT id FROM classes WHERE id=?', [state.newClassId]);
  const classRefuseFlash = extractFlash((await admin.get('/admin/classes')).text);
  record('Admin menolak hapus kelas yang masih dipakai', classDeleteRefused.status === 302 && Boolean(classStill) && classRefuseFlash.includes('tidak dapat dihapus'),
    `HTTP ${classDeleteRefused.status} masih_ada=${Boolean(classStill)}`);

  // 2f. Admin announcements
  const annAllTitle = `[UJI-${RID}] Pengumuman seluruh sekolah`;
  const annAllRes = await admin.post('/admin/announcements', {
    _csrf: adminCsrf, title: annAllTitle, body: 'Isi pengumuman uji end-to-end untuk seluruh warga sekolah.', audience: 'all'
  });
  const annAll = await dbOne('SELECT id FROM announcements WHERE title=?', [annAllTitle]);
  record('Admin membuat pengumuman semua', annAllRes.status === 302 && Boolean(annAll), `HTTP ${annAllRes.status}`);
  const annClassTitle = `[UJI-${RID}] Pengumuman kelas 5A`;
  const annClassRes = await admin.post('/admin/announcements', {
    _csrf: adminCsrf, title: annClassTitle, body: 'Isi pengumuman uji end-to-end khusus kelas 5A.', audience: 'class', class_id: class5A
  });
  const annClass = await dbOne('SELECT id, class_id FROM announcements WHERE title=?', [annClassTitle]);
  record('Admin membuat pengumuman kelas', annClassRes.status === 302 && Boolean(annClass) && Number(annClass.class_id) === class5A, `HTTP ${annClassRes.status}`);

  const annEditTitle = `[UJI-${RID}] Pengumuman untuk diedit`;
  await admin.post('/admin/announcements', { _csrf: adminCsrf, title: annEditTitle, body: 'Pengumuman uji CRUD: akan diedit lalu dihapus.', audience: 'teachers' });
  const annEdit = await dbOne('SELECT id FROM announcements WHERE title=?', [annEditTitle]);
  const annEditId = Number(annEdit?.id || 0);
  const annEditPage = await admin.get(`/admin/announcements/${annEditId}/edit`);
  record('Admin membuka form edit pengumuman', annEditId > 0 && annEditPage.status === 200 && annEditPage.text.includes(annEditTitle), `HTTP ${annEditPage.status} id=${annEditId}`);
  const annNewTitle = `${annEditTitle} (revisi)`;
  const annEditRes = await admin.post(`/admin/announcements/${annEditId}/edit`, { _csrf: adminCsrf, title: annNewTitle, body: 'Isi pengumuman setelah diedit.', audience: 'students' });
  const annEdited = await dbOne('SELECT title, audience FROM announcements WHERE id=?', [annEditId]);
  record('Admin mengubah pengumuman', annEditRes.status === 302 && annEdited?.title === annNewTitle && annEdited?.audience === 'students', `HTTP ${annEditRes.status} title=${annEdited?.title}`);
  const annDeleteRes = await admin.post(`/admin/announcements/${annEditId}/delete`, { _csrf: adminCsrf });
  const annDeleted = await dbOne('SELECT id FROM announcements WHERE id=?', [annEditId]);
  record('Admin menghapus pengumuman', annDeleteRes.status === 302 && !annDeleted, `HTTP ${annDeleteRes.status} masih_ada=${Boolean(annDeleted)}`);

  // 2g. Admin roster pre-register (for self activation test)
  const rosterRes = await admin.post('/admin/roster', {
    _csrf: adminCsrf, student_number: UJI_REG_ID, full_name: UJI_REG_NAME, class_id: class5B, email: UJI_REG_EMAIL
  });
  const registryRow = await dbOne('SELECT id, is_claimed FROM student_registry WHERE student_number=?', [UJI_REG_ID]);
  record('Admin menambah siswa ke daftar induk', rosterRes.status === 302 && Boolean(registryRow) && Number(registryRow.is_claimed) === 0, `HTTP ${rosterRes.status}`);
  state.registryId = Number(registryRow?.id);

  // 2h. Admin CSRF rejection
  const noCsrfRes = await admin.post('/admin/announcements', { title: 'Tanpa CSRF', body: 'Tidak boleh tersimpan', audience: 'all' });
  record('POST admin tanpa CSRF ditolak 403', noCsrfRes.status === 403, `HTTP ${noCsrfRes.status}`);

  // 3. Public self-registration (GET /register + POST /register)
  const registerPage = await publicClient.get('/register');
  const registerCsrf = extractCsrf(registerPage.text);
  record('GET /register', registerPage.status === 200 && registerPage.text.includes('Buat akun siswa'), `HTTP ${registerPage.status}`);
  const registerPost = await publicClient.post('/register', {
    _csrf: registerCsrf,
    identifier: UJI_REG_ID,
    full_name: UJI_REG_NAME,
    class_id: class5B,
    email: UJI_REG_EMAIL,
    password: UJI_REG_PW,
    password_confirm: UJI_REG_PW
  });
  const registeredUser = await dbOne('SELECT id, identifier, role, class_id, password_hash FROM users WHERE identifier=?', [UJI_REG_ID]);
  const registeredRegistry = await dbOne('SELECT is_claimed, claimed_user_id FROM student_registry WHERE student_number=?', [UJI_REG_ID]);
  record('Aktivasi akun siswa mandiri', registerPost.status === 302 && registerPost.location === '/login' && Boolean(registeredUser) && registeredUser.role === 'student' &&
    Number(registeredRegistry?.is_claimed) === 1 && Number(registeredRegistry?.claimed_user_id) === Number(registeredUser?.id),
    `HTTP ${registerPost.status} location=${registerPost.location} claimed=${registeredRegistry?.is_claimed}`);
  state.registeredUserId = Number(registeredUser?.id);

  // 4. Forgot/reset password (SMTP off -> dev log)
  const forgotPost = await publicClient.post('/forgot-password', {
    _csrf: registerCsrf,
    identifier: UJI_REG_ID,
    full_name: UJI_REG_NAME,
    email: UJI_REG_EMAIL,
    class_id: class5B
  });
  const resetTokens = await dbAll('SELECT id, token_hash, used_at, expires_at FROM password_reset_tokens WHERE user_id=? ORDER BY id DESC', [state.registeredUserId]);
  record('POST /forgot-password membuat token reset', forgotPost.status === 302 && forgotPost.location === '/forgot-password' && resetTokens.length >= 1 && resetTokens[0].used_at === null,
    `HTTP ${forgotPost.status} tokens=${resetTokens.length}`);

  let resetToken = '';
  if (SERVER_LOG) {
    await sleep(350);
    try {
      const logText = fs.readFileSync(SERVER_LOG, 'utf8');
      const devLines = [...logText.matchAll(/\[DEV ONLY\] Permintaan reset password dibuat untuk ([^;]+);/g)];
      const targetShown = devLines.length ? devLines[devLines.length - 1][1].trim() : '';
      const leakedLink = /\/reset-password\/[A-Za-z0-9_-]+/.test(logText);
      record('Log reset tidak membocorkan token/URL dan mencatat identifier', targetShown === UJI_REG_ID && !leakedLink,
        `log_dibaca=${Boolean(SERVER_LOG)} identifier_di_log=${targetShown} link_bocor=${leakedLink}`);
      if (leakedLink) {
        finding('Token reset password bocor ke log server pada mode development',
          'Saat SMTP tidak tersedia dan NODE_ENV=development, route /forgot-password mencetak link reset lengkap (termasuk token) ke console/log server.');
      }
      if (targetShown === 'undefined') {
        finding('Log link reset menulis identifier pengguna sebagai "undefined"',
          'Query pada route /forgot-password tidak memilih kolom u.identifier, sehingga log dev mencatat "Password reset link for undefined" dan menyulitkan penelusuran.');
      }
    } catch (error) {
      record('Log reset tidak membocorkan token/URL dan mencatat identifier', false, `gagal baca log: ${error.message}`);
    }
  } else {
    record('Log reset tidak membocorkan token/URL dan mencatat identifier', false, 'SERVER_LOG tidak diberikan');
  }
  // Token mentah hanya ada di email; untuk menguji alur reset, buat token uji dengan hash yang sama seperti aplikasi.
  resetToken = crypto.randomBytes(32).toString('base64url');
  const resetTokenHash = crypto.createHash('sha256').update(resetToken).digest('hex');
  const [insertedResetToken] = await pool.execute(
    'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))',
    [state.registeredUserId, resetTokenHash]
  );

  if (resetToken && insertedResetToken?.insertId) {
    const resetPage = await publicClient.get(`/reset-password/${resetToken}`);
    const resetCsrf = extractCsrf(resetPage.text);
    const resetSave = await publicClient.post(`/reset-password/${resetToken}`, {
      _csrf: resetCsrf, password: UJI_REG_NEW_PW, password_confirm: UJI_REG_NEW_PW
    });
    const passwordRow = await dbOne('SELECT password_hash, must_change_password FROM users WHERE id=?', [state.registeredUserId]);
    const newMatches = passwordRow ? await bcrypt.compare(UJI_REG_NEW_PW, passwordRow.password_hash) : false;
    const oldMatches = passwordRow ? await bcrypt.compare(UJI_REG_PW, passwordRow.password_hash) : true;
    const tokenAfter = await dbOne('SELECT used_at FROM password_reset_tokens WHERE id=?', [insertedResetToken.insertId]);
    const originalTokenAfter = await dbOne('SELECT used_at FROM password_reset_tokens WHERE id=?', [resetTokens[0].id]);
    record('Reset password via token berhasil', resetPage.status === 200 && resetSave.status === 302 && newMatches && !oldMatches && tokenAfter?.used_at !== null && originalTokenAfter?.used_at !== null,
      `GET=${resetPage.status} POST=${resetSave.status} password_baru_cocok=${newMatches} password_lama_tidak_cocok=${!oldMatches}`);
    const reusePage = await publicClient.rawRequest(`/reset-password/${resetToken}`);
    record('Token reset sekali pakai ditolak setelah dipakai', reusePage.status === 302 && reusePage.location === '/forgot-password',
      `HTTP ${reusePage.status} location=${reusePage.location}`);
  } else {
    record('Reset password via token berhasil', false, 'token uji tidak tersedia');
    record('Token reset sekali pakai ditolak setelah dipakai', false, 'token uji tidak tersedia');
  }

  // 5. New student can login after reset
  let newStudentClient = null;
  if (resetToken) {
    const newStudentLogin = await login(UJI_REG_ID, UJI_REG_NEW_PW);
    record('Login siswa hasil aktivasi setelah reset password', newStudentLogin.status === 302 && newStudentLogin.location === '/', `HTTP ${newStudentLogin.status} location=${newStudentLogin.location}`);
    newStudentClient = newStudentLogin.client;
    const dash = await newStudentClient.get('/');
    record('Dashboard siswa hasil aktivasi', dash.status === 200 && dash.finalPath === '/student' && pageTitle(dash.text).includes('Dashboard Siswa'),
      `HTTP ${dash.status} final=${dash.finalPath}`);
  }

  // 6. UJI_GURU login with temporary password, forced password change, then login with new password
  let ujiGuruClient = null;
  if (tempTeacherPassword) {
    const tempLogin = await login(UJI_GURU_ID, tempTeacherPassword);
    record('Login guru dengan password sementara diarahkan ganti password', tempLogin.status === 302 && tempLogin.location === '/account/change-password',
      `HTTP ${tempLogin.status} location=${tempLogin.location}`);
    const tempClient = tempLogin.client;
    const blocked = await tempClient.get('/teacher');
    record('Guru wajib ganti password sebelum akses /teacher', blocked.status === 200 && blocked.finalPath === '/account/change-password',
      `HTTP ${blocked.status} final=${blocked.finalPath}`);
    const changeCsrf = extractCsrf(blocked.text);
    const changePost = await tempClient.post('/account/change-password', {
      _csrf: changeCsrf,
      current_password: tempTeacherPassword,
      password: UJI_GURU_NEW_PW,
      password_confirm: UJI_GURU_NEW_PW
    });
    const changedRow = await dbOne('SELECT password_hash, must_change_password FROM users WHERE id=?', [state.ujiGuruId]);
    const newGuruHashOk = changedRow ? await bcrypt.compare(UJI_GURU_NEW_PW, changedRow.password_hash) : false;
    record('Ganti password paksa guru berhasil', changePost.status === 302 && changePost.location === '/teacher' && Number(changedRow?.must_change_password) === 0 && newGuruHashOk,
      `HTTP ${changePost.status} location=${changePost.location} must_change=${changedRow?.must_change_password}`);
    const logoutOld = await tempClient.post('/logout', { _csrf: changeCsrf });
    const oldSessionAfterLogout = await tempClient.get('/teacher');
    record('Logout menghapus sesi guru', logoutOld.status === 302 && logoutOld.location === '/login' && oldSessionAfterLogout.status === 200 && oldSessionAfterLogout.finalPath === '/login',
      `logout=${logoutOld.status} akses_ulang_final=${oldSessionAfterLogout.finalPath}`);

    const newLogin = await login(UJI_GURU_ID, UJI_GURU_NEW_PW);
    record('Login guru dengan password baru', newLogin.status === 302 && newLogin.location === '/', `HTTP ${newLogin.status} location=${newLogin.location}`);
    ujiGuruClient = newLogin.client;
    const ujiHome = await ujiGuruClient.get('/');
    record('Dashboard guru uji terbuka', ujiHome.status === 200 && ujiHome.finalPath === '/teacher' && pageTitle(ujiHome.text).includes('Dashboard Guru'),
      `HTTP ${ujiHome.status} final=${ujiHome.finalPath}`);
    state.ujiGuruCsrf = extractCsrf(ujiHome.text);
  } else {
    record('Login guru dengan password sementara diarahkan ganti password', false, 'password sementara tidak ditemukan');
    record('Guru wajib ganti password sebelum akses /teacher', false, 'password sementara tidak ditemukan');
    record('Ganti password paksa guru berhasil', false, 'password sementara tidak ditemukan');
    record('Logout menghapus sesi guru', false, 'password sementara tidak ditemukan');
    record('Login guru dengan password baru', false, 'password sementara tidak ditemukan');
    record('Dashboard guru uji terbuka', false, 'password sementara tidak ditemukan');
  }

  // 6b. Toggle inactive and test old session remains usable (finding)
  let toggleOffRes = null;
  if (state.ujiGuruId) {
    toggleOffRes = await admin.post(`/admin/users/${state.ujiGuruId}/toggle`, { _csrf: adminCsrf });
    const inactiveRow = await dbOne('SELECT is_active FROM users WHERE id=?', [state.ujiGuruId]);
    record('Admin menonaktifkan akun guru', toggleOffRes.status === 302 && Number(inactiveRow?.is_active) === 0, `HTTP ${toggleOffRes.status} is_active=${inactiveRow?.is_active}`);
    if (ujiGuruClient) {
      const stillAccess = await ujiGuruClient.get('/teacher');
      record('Sesi guru nonaktif diuji akses ulang', stillAccess.status === 200 || stillAccess.finalPath === '/login' || stillAccess.status === 403,
        `HTTP ${stillAccess.status} final=${stillAccess.finalPath}`);
      if (stillAccess.status === 200 && stillAccess.finalPath === '/teacher') {
        finding('Akun yang dinonaktifkan masih bisa memakai sesi yang sudah login',
          'Setelah admin menonaktifkan akun, sesi guru yang sedang aktif tetap dapat membuka /teacher (HTTP 200) sampai sesi berakhir/logout.');
      }
    }
    const toggleOnRes = await admin.post(`/admin/users/${state.ujiGuruId}/toggle`, { _csrf: adminCsrf });
    const activeRow = await dbOne('SELECT is_active FROM users WHERE id=?', [state.ujiGuruId]);
    record('Admin mengaktifkan kembali akun guru', toggleOnRes.status === 302 && Number(activeRow?.is_active) === 1, `HTTP ${toggleOnRes.status} is_active=${activeRow?.is_active}`);
    // Sesi lama dicabut saat nonaktif; login ulang agar klien guru uji terautentikasi lagi untuk uji otorisasi berikutnya.
    const relogin = await login(UJI_GURU_ID, UJI_GURU_NEW_PW);
    ujiGuruClient = relogin.client;
    const reloginHome = await ujiGuruClient.get('/');
    state.ujiGuruCsrf = extractCsrf(reloginHome.text);
    record('Login ulang guru uji setelah diaktifkan kembali', relogin.status === 302 && relogin.location === '/' && reloginHome.status === 200 && reloginHome.finalPath === '/teacher',
      `HTTP ${relogin.status} final=${reloginHome.finalPath}`);
  }

  // 7. Teacher GURU001 login
  const teacherLogin = await login('GURU001', TEACHER_PW);
  record('Login guru GURU001', teacherLogin.status === 302 && teacherLogin.location === '/', `HTTP ${teacherLogin.status} location=${teacherLogin.location}`);
  const teacher = teacherLogin.client;
  const teacherHome = await teacher.get('/');
  record('Dashboard guru GURU001', teacherHome.status === 200 && teacherHome.finalPath === '/teacher' && pageTitle(teacherHome.text).includes('Dashboard Guru'),
    `HTTP ${teacherHome.status} final=${teacherHome.finalPath}`);
  record('Dashboard guru menampilkan pengumuman', teacherHome.text.includes(annAllTitle), `memuat="${annAllTitle}"`);
  let teacherCsrf = extractCsrf(teacherHome.text);

  // 7a. Attendance save and update
  const attUrl = `/teacher/attendance/${class5A}?subject_id=${subjectId['MAT-SD']}&date=2026-12-21`;
  const attPage = await teacher.get(attUrl);
  const attStudentIds = [...attPage.text.matchAll(/name="status\[id_(\d+)\]"/g)].map(m => Number(m[1]));
  record('Guru membuka halaman absensi kelas 5A', attPage.status === 200 && attStudentIds.length >= 33, `HTTP ${attPage.status} siswa=${attStudentIds.length}`);
  if (attStudentIds.length && teacherCsrf) {
    const attFormBase = {
      _csrf: teacherCsrf,
      subject_id: subjectId['MAT-SD'],
      attendance_date: '2026-12-21',
      starts_at: '07:00',
      notes: 'Uji simpan absensi end-to-end'
    };
    const firstForm = { ...attFormBase };
    attStudentIds.forEach((sid, i) => {
      firstForm[`status[id_${sid}]`] = i === 0 ? 'present' : i === 1 ? 'late' : i === 2 ? 'sick' : 'present';
      if (i <= 1) firstForm[`checked_in_at[id_${sid}]`] = i === 1 ? '07:12' : '06:55';
      if (i === 2) firstForm[`note[id_${sid}]`] = 'Surat sakit (uji)';
    });
    const attPost = await teacher.post(`/teacher/attendance/${class5A}`, firstForm);
    const attSavedPage = await teacher.get(attUrl);
    const attFlash = extractFlash(attSavedPage.text);
    const sessionRow = await dbOne(`SELECT id FROM attendance_sessions WHERE class_id=? AND subject_id=? AND teacher_id=? AND attendance_date=?`,
      [class5A, subjectId['MAT-SD'], userId.GURU001, '2026-12-21']);
    const records = sessionRow ? await dbAll('SELECT student_id, status, checked_in_at, note FROM attendance_records WHERE session_id=?', [sessionRow.id]) : [];
    const statusCounts = {};
    for (const row of records) statusCounts[row.status] = (statusCounts[row.status] || 0) + 1;
    record('Guru menyimpan absensi kelas 5A', attPost.status === 302 && records.length === attStudentIds.length && statusCounts.present === attStudentIds.length - 2 &&
      statusCounts.late === 1 && statusCounts.sick === 1 && attFlash.includes('Absensi berhasil disimpan'),
      `HTTP ${attPost.status} records=${records.length} status=${JSON.stringify(statusCounts)}`);

    const secondForm = { ...attFormBase };
    attStudentIds.forEach((sid, i) => {
      secondForm[`status[id_${sid}]`] = i === 0 ? 'permission' : i === 1 ? 'late' : i === 2 ? 'sick' : 'present';
      if (i === 1) secondForm[`checked_in_at[id_${sid}]`] = '07:12';
    });
    const attUpdate = await teacher.post(`/teacher/attendance/${class5A}`, secondForm);
    const recordsAfterUpdate = sessionRow ? await dbAll('SELECT student_id, status FROM attendance_records WHERE session_id=?', [sessionRow.id]) : [];
    const firstStatus = recordsAfterUpdate.find(row => Number(row.student_id) === attStudentIds[0])?.status;
    record('Guru memperbarui absensi tanpa duplikasi record', attUpdate.status === 302 && recordsAfterUpdate.length === attStudentIds.length && firstStatus === 'permission',
      `HTTP ${attUpdate.status} records=${recordsAfterUpdate.length} status_pertama=${firstStatus}`);
  } else {
    record('Guru menyimpan absensi kelas 5A', false, 'data siswa/CSRF tidak lengkap');
    record('Guru memperbarui absensi tanpa duplikasi record', false, 'data siswa/CSRF tidak lengkap');
  }
  const attDenied = await teacher.get(`/teacher/attendance/${class5A}?subject_id=${subjectId['BIND-SD']}&date=2026-12-21`);
  record('Guru ditolak absensi mapel yang tidak ditugaskan', attDenied.status === 403, `HTTP ${attDenied.status}`);

  // 7b. Create assignment
  const assignmentTitle = `[UJI-${RID}] Tugas End-to-End`;
  const assignmentPost = await teacher.post('/teacher/assignments', {
    _csrf: teacherCsrf,
    class_id: class5A,
    subject_id: subjectId['MAT-SD'],
    title: assignmentTitle,
    description: 'Tugas uji end-to-end: kerjakan dan kumpulkan melalui portal siswa.',
    due_at: '2027-01-20T23:59',
    max_score: '100',
    is_published: 'on'
  });
  const assignmentRow = await dbOne('SELECT id, teacher_id, class_id, subject_id, title FROM assignments WHERE title=?', [assignmentTitle]);
  record('Guru membuat dan mempublikasikan tugas', assignmentPost.status === 302 && Boolean(assignmentRow) && Number(assignmentRow.teacher_id) === userId.GURU001,
    `HTTP ${assignmentPost.status}`);
  state.assignmentId = Number(assignmentRow?.id);

  // 7c. Gradebook save + duplicate test
  const gradebookUrl = `/teacher/gradebook?class_id=${class5A}&subject_id=${subjectId['MAT-SD']}`;
  const gradebookPage = await teacher.get(gradebookUrl);
  const gradeStudentIds = [...gradebookPage.text.matchAll(/name="score\[id_(\d+)\]"/g)].map(m => Number(m[1]));
  record('Guru membuka buku nilai kelas 5A', gradebookPage.status === 200 && gradeStudentIds.length >= 33, `HTTP ${gradebookPage.status} siswa=${gradeStudentIds.length}`);
  const gradeTitle = `[UJI-${RID}] Praktik End-to-End`;
  if (gradeStudentIds.length) {
    const gradeForm = {
      _csrf: teacherCsrf,
      class_id: class5A,
      subject_id: subjectId['MAT-SD'],
      grade_type: 'practice',
      title: gradeTitle,
      max_score: '100',
      recorded_at: '2026-12-20',
      note: 'Uji input nilai end-to-end'
    };
    gradeStudentIds.forEach((sid, i) => { gradeForm[`score[id_${sid}]`] = String(78 + (i * 3) % 20); });
    const gradePost = await teacher.post('/teacher/gradebook', gradeForm);
    const gradeFlash = extractFlash((await teacher.get(gradebookUrl)).text);
    const gradeCount = Number((await dbOne('SELECT COUNT(*) c FROM grades WHERE title=?', [gradeTitle])).c);
    record('Guru menyimpan nilai seluruh siswa kelas 5A', gradePost.status === 302 && gradeCount === gradeStudentIds.length && gradeFlash.includes(`${gradeStudentIds.length} nilai berhasil disimpan`),
      `HTTP ${gradePost.status} count=${gradeCount} flash="${gradeFlash}"`);

    const repeatForm = {
      _csrf: teacherCsrf,
      class_id: class5A,
      subject_id: subjectId['MAT-SD'],
      grade_type: 'practice',
      title: gradeTitle,
      max_score: '100',
      recorded_at: '2026-12-20',
      note: 'Uji kirim ulang judul sama'
    };
    repeatForm[`score[id_${gradeStudentIds[0]}]`] = '90';
    const repeatPost = await teacher.post('/teacher/gradebook', repeatForm);
    const gradeCountAfter = Number((await dbOne('SELECT COUNT(*) c FROM grades WHERE title=?', [gradeTitle])).c);
    const repeatedGrade = await dbOne('SELECT COUNT(*) c, MAX(score) mx FROM grades WHERE title=? AND student_id=?', [gradeTitle, gradeStudentIds[0]]);
    record('Guru mengirim ulang nilai judul sama memperbarui tanpa duplikat',
      repeatPost.status === 302 && gradeCountAfter === gradeStudentIds.length && Number(repeatedGrade?.c) === 1 && Number(repeatedGrade?.mx) === 90,
      `HTTP ${repeatPost.status} count_sebelum=${gradeCount} count_sesudah=${gradeCountAfter} baris_siswa=${repeatedGrade?.c} skor=${repeatedGrade?.mx}`);
    if (gradeCountAfter > gradeStudentIds.length || Number(repeatedGrade?.c) > 1) {
      finding('Input nilai dengan judul yang sama masih membuat baris duplikat',
        `Mengirim ulang buku nilai dengan judul sama menambah baris baru (count ${gradeCount} -> ${gradeCountAfter}) karena tidak ada update per siswa-mapel-judul.`);
    }
  } else {
    record('Guru menyimpan nilai seluruh siswa kelas 5A', false, 'daftar siswa tidak terbaca');
    record('Guru mengirim ulang nilai judul sama memperbarui tanpa duplikat', false, 'daftar siswa tidak terbaca');
  }

  // 8. Student SD001 login + submit assignment + file tests
  const studentLogin = await login('SD001', STUDENT_PW);
  record('Login siswa SD001', studentLogin.status === 302 && studentLogin.location === '/', `HTTP ${studentLogin.status} location=${studentLogin.location}`);
  const student = studentLogin.client;
  const studentHome = await student.get('/');
  record('Dashboard siswa SD001', studentHome.status === 200 && studentHome.finalPath === '/student' && pageTitle(studentHome.text).includes('Dashboard Siswa'),
    `HTTP ${studentHome.status} final=${studentHome.finalPath}`);
  const studentPrintPage = await student.get('/student/report/print');
  record('Siswa membuka rapor cetak', studentPrintPage.status === 200 && studentPrintPage.text.includes('RAPOR PESERTA DIDIK') && studentPrintPage.text.includes('SD001'),
    `HTTP ${studentPrintPage.status}`);
  const studentCsrf = extractCsrf(studentHome.text);
  state.studentCsrf = studentCsrf;
  const studentAssignmentsPage = await student.get('/student/assignments');
  record('Siswa melihat tugas baru di daftar tugas', studentAssignmentsPage.status === 200 && studentAssignmentsPage.text.includes(assignmentTitle), `HTTP ${studentAssignmentsPage.status}`);

  const fakePdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n', 'utf8');
  const uploadDir = path.resolve('storage/uploads');
  fs.mkdirSync(uploadDir, { recursive: true });
  let storedFile = '';
  if (state.assignmentId) {
    const fd = new FormData();
    fd.append('_csrf', studentCsrf);
    fd.append('answer_text', 'Jawaban uji end-to-end dari siswa SD001.');
    fd.append('attachment', new Blob([fakePdf], { type: 'application/pdf' }), 'uji-jawaban.pdf');
    const submitRes = await student.rawRequest(`/student/assignments/${state.assignmentId}/submit`, { method: 'POST', formData: fd });
    const submission = await dbOne('SELECT id, answer_text, stored_file_name, original_file_name, score FROM assignment_submissions WHERE assignment_id=? AND student_id=?',
      [state.assignmentId, userId.SD001]);
    storedFile = submission?.stored_file_name || '';
    const submitPage = await student.get('/student/assignments');
    const submitFlash = extractFlash(submitPage.text);
    record('Siswa mengirim tugas dengan lampiran PDF', submitRes.status === 302 && submitRes.location === '/student/assignments' && Boolean(submission) &&
      submission.original_file_name === 'uji-jawaban.pdf' && fs.existsSync(path.join(uploadDir, storedFile)) && submitFlash.includes('Tugas berhasil dikirim'),
      `HTTP ${submitRes.status} file_ada=${storedFile ? fs.existsSync(path.join(uploadDir, storedFile)) : false}`);
    state.submissionId = Number(submission?.id);
    state.storedFile = storedFile;

    const fdAgain = new FormData();
    fdAgain.append('_csrf', studentCsrf);
    fdAgain.append('answer_text', 'Jawaban revisi uji riwayat versi.');
    const resubmitRes = await student.rawRequest(`/student/assignments/${state.assignmentId}/submit`, { method: 'POST', formData: fdAgain });
    const versions = await dbAll('SELECT id, answer_text, stored_file_name FROM assignment_submission_versions WHERE assignment_id=? AND student_id=? ORDER BY id', [state.assignmentId, userId.SD001]);
    const historyPage = await student.get(`/student/assignments/${state.assignmentId}/history`);
    const archivedFile = versions[versions.length - 1]?.stored_file_name;
    const archivedFileRes = archivedFile ? await student.rawRequest(`/files/${encodeURIComponent(archivedFile)}`, { binary: true }) : { status: 0 };
    record('Kirim ulang tugas menyimpan riwayat versi',
      resubmitRes.status === 302 && versions.length >= 1 && String(versions[versions.length - 1]?.answer_text || '').includes('Jawaban uji end-to-end') &&
      historyPage.status === 200 && historyPage.text.includes('Versi sebelumnya') && archivedFileRes.status === 200,
      `HTTP ${resubmitRes.status} versi=${versions.length} riwayat=${historyPage.status} file_lama=${archivedFileRes.status}`);
  } else {
    record('Siswa mengirim tugas dengan lampiran PDF', false, 'assignmentId tidak tersedia');
  }

  // Invalid MIME
  if (state.assignmentId) {
    const fdBad = new FormData();
    fdBad.append('_csrf', studentCsrf);
    fdBad.append('answer_text', 'Tidak boleh tersimpan');
    fdBad.append('attachment', new Blob([Buffer.from('MZ')], { type: 'application/x-msdownload' }), 'virus.exe');
    const badUpload = await student.rawRequest(`/student/assignments/${state.assignmentId}/submit`, {
      method: 'POST', formData: fdBad, headers: { Referer: `${BASE}/student/assignments` }
    });
    const badFollowPath = badUpload.location && (badUpload.location.startsWith('/') || /^https?:\/\//i.test(badUpload.location))
      ? badUpload.location
      : '/student/assignments';
    const afterBad = await student.get(badFollowPath);
    const badFlash = extractFlash(afterBad.text);
    const submissionAfterBad = await dbOne('SELECT original_file_name FROM assignment_submissions WHERE assignment_id=? AND student_id=?', [state.assignmentId, userId.SD001]);
    record('Upload tipe file tidak diizinkan ditolak', badUpload.status === 302 && badFlash.includes('Jenis file tidak diizinkan') && submissionAfterBad?.original_file_name === 'uji-jawaban.pdf',
      `HTTP ${badUpload.status} flash="${badFlash}"`);
  }

  // Multipart invalid CSRF -> orphan file check
  if (state.assignmentId) {
    const filesBefore = new Set(fs.readdirSync(uploadDir));
    const fdCsrf = new FormData();
    fdCsrf.append('_csrf', 'token-salah');
    fdCsrf.append('answer_text', 'Tidak boleh tersimpan');
    fdCsrf.append('attachment', new Blob([fakePdf], { type: 'application/pdf' }), 'uji-csrf.pdf');
    const csrfUpload = await student.rawRequest(`/student/assignments/${state.assignmentId}/submit`, {
      method: 'POST', formData: fdCsrf, headers: { Referer: `${BASE}/student/assignments` }
    });
    const filesAfter = fs.readdirSync(uploadDir);
    const orphanFiles = filesAfter.filter(name => !filesBefore.has(name));
    record('Upload multipart dengan CSRF salah ditolak 403', csrfUpload.status === 403, `HTTP ${csrfUpload.status}`);
    if (orphanFiles.length > 0) {
      finding('File upload tersimpan ke disk sebelum verifikasi CSRF',
        `POST multipart dengan CSRF salah menghasilkan HTTP 403 tetapi ${orphanFiles.length} file tetap tertulis di storage/uploads (file orphan, tidak tercatat di database).`);
    }
  }

  // File access control
  if (state.storedFile) {
    const filePath = `/files/${encodeURIComponent(state.storedFile)}`;
    const ownerFile = await student.rawRequest(filePath, { binary: true });
    record('Siswa pemilik dapat mengunduh lampiran', ownerFile.status === 200 && ownerFile.buffer.length > 0,
      `HTTP ${ownerFile.status} bytes=${ownerFile.buffer?.length || 0}`);
    const teacherFile = await teacher.rawRequest(filePath, { binary: true });
    record('Guru pemilik tugas dapat mengunduh lampiran', teacherFile.status === 200, `HTTP ${teacherFile.status}`);
    const adminFile = await admin.rawRequest(filePath, { binary: true });
    record('Admin dapat mengunduh lampiran', adminFile.status === 200, `HTTP ${adminFile.status}`);
    if (ujiGuruClient) {
      const otherTeacherFile = await ujiGuruClient.rawRequest(filePath, { binary: true });
      record('Guru lain ditolak mengunduh lampiran', otherTeacherFile.status === 403, `HTTP ${otherTeacherFile.status}`);
    }
    const publicFile = await publicClient.rawRequest(filePath, { binary: true });
    record('Tanpa login ditolak mengunduh lampiran', publicFile.status === 302 && publicFile.location.startsWith('/login'), `HTTP ${publicFile.status} location=${publicFile.location}`);
    state.filePath = filePath;
  }

  // 9. Student SD002 login + access controls + other student file 403
  const student2Login = await login('SD002', STUDENT_PW);
  record('Login siswa SD002', student2Login.status === 302 && student2Login.location === '/', `HTTP ${student2Login.status} location=${student2Login.location}`);
  const student2 = student2Login.client;
  const sd2Home = await student2.get('/');
  record('Dashboard siswa SD002', sd2Home.status === 200 && sd2Home.finalPath === '/student', `HTTP ${sd2Home.status} final=${sd2Home.finalPath}`);
  if (state.storedFile) {
    const otherStudentFile = await student2.rawRequest(state.filePath, { binary: true });
    record('Siswa lain ditolak mengunduh lampiran', otherStudentFile.status === 403, `HTTP ${otherStudentFile.status}`);
  }
  const studentToAdmin = await student.rawRequest('/admin');
  const studentToTeacher = await student.rawRequest('/teacher');
  record('Siswa ditolak dari /admin dan /teacher', studentToAdmin.status === 403 && studentToTeacher.status === 403,
    `admin=${studentToAdmin.status} teacher=${studentToTeacher.status}`);
  const teacherToAdmin = await teacher.rawRequest('/admin');
  const teacherToStudent = await teacher.rawRequest('/student');
  record('Guru ditolak dari /admin dan /student', teacherToAdmin.status === 403 && teacherToStudent.status === 403,
    `admin=${teacherToAdmin.status} student=${teacherToStudent.status}`);
  const adminToTeacher = await admin.rawRequest('/teacher');
  record('Admin ditolak dari /teacher', adminToTeacher.status === 403, `HTTP ${adminToTeacher.status}`);

  // 10. Teacher grades submission (GURU001) + unauthorized UJI_GURU grade
  if (state.submissionId) {
    const submissionPage = await teacher.get('/teacher/submissions');
    record('Guru melihat pengumpulan tugas siswa', submissionPage.status === 200 && submissionPage.text.includes(assignmentTitle), `HTTP ${submissionPage.status}`);
    const gradeSubPost = await teacher.post(`/teacher/submissions/${state.submissionId}/grade`, {
      _csrf: teacherCsrf, score: '92', feedback: `[UJI-${RID}] Jawaban sudah baik.`
    });
    const subGradeFlash = extractFlash((await teacher.get('/teacher/submissions')).text);
    const submissionAfterGrade = await dbOne('SELECT score, feedback, graded_by, graded_at FROM assignment_submissions WHERE id=?', [state.submissionId]);
    record('Guru memberi nilai dan umpan balik pengumpulan', gradeSubPost.status === 302 && subGradeFlash.includes('Nilai tugas berhasil disimpan') &&
      Number(submissionAfterGrade?.score) === 92 && String(submissionAfterGrade?.feedback).includes('Jawaban sudah baik') && Number(submissionAfterGrade?.graded_by) === userId.GURU001 && submissionAfterGrade?.graded_at,
      `HTTP ${gradeSubPost.status} score=${submissionAfterGrade?.score}`);
    if (ujiGuruClient) {
      const unauthGrade = await ujiGuruClient.post(`/teacher/submissions/${state.submissionId}/grade`, {
        _csrf: state.ujiGuruCsrf, score: '50', feedback: 'Tidak boleh mengubah'
      });
      const unauthPage = await ujiGuruClient.get(unauthGrade.location || '/teacher/submissions');
      const unauthFlash = extractFlash(unauthPage.text);
      const scoreStill = await dbOne('SELECT score FROM assignment_submissions WHERE id=?', [state.submissionId]);
      record('Guru lain ditolak menilai pengumpulan bukan tugasnya', unauthGrade.status === 302 && unauthFlash.includes('bukan dari tugas Anda') && Number(scoreStill?.score) === 92,
        `HTTP ${unauthGrade.status} flash="${unauthFlash}" score_tetap=${scoreStill?.score}`);
    }
  } else {
    record('Guru melihat pengumpulan tugas siswa', false, 'submissionId tidak tersedia');
    record('Guru memberi nilai dan umpan balik pengumpulan', false, 'submissionId tidak tersedia');
    record('Guru lain ditolak menilai pengumpulan bukan tugasnya', false, 'submissionId tidak tersedia');
  }

  // 11. Student sees grade/report after grading
  if (state.assignmentId) {
    const assignAfterGrade = await student.get('/student/assignments');
    const gradesPage = await student.get('/student/grades');
    const reportPage = await student.get('/student/report');
    record('Siswa melihat nilai dan umpan balik tugas', assignAfterGrade.status === 200 && /Nilai:\s*92/.test(assignAfterGrade.text) && assignAfterGrade.text.includes('Jawaban sudah baik'),
      `HTTP ${assignAfterGrade.status} nilai92=${/Nilai:\s*92/.test(assignAfterGrade.text)}`);
    record('Halaman Nilai Saya memuat tugas bernilai', gradesPage.status === 200 && gradesPage.text.includes(assignmentTitle), `HTTP ${gradesPage.status}`);
    record('Halaman Laporan Perkembangan terbuka', reportPage.status === 200 && pageTitle(reportPage.text).includes('Laporan Perkembangan'), `HTTP ${reportPage.status}`);
  }

  // 12. Academic year activation switch and restore
  if (state.newYearId && oldYearId) {
    const activateNew = await admin.post(`/admin/academic-years/${state.newYearId}/activate`, { _csrf: adminCsrf });
    const afterNew = await dbAll('SELECT id, is_active FROM academic_years ORDER BY id');
    const newActive = afterNew.find(row => Number(row.id) === state.newYearId)?.is_active;
    const oldInactive = afterNew.find(row => Number(row.id) === oldYearId)?.is_active;
    record('Admin mengaktifkan tahun ajaran baru', activateNew.status === 302 && Number(newActive) === 1 && Number(oldInactive) === 0,
      `HTTP ${activateNew.status} new=${newActive} old=${oldInactive}`);
    const restoreOld = await admin.post(`/admin/academic-years/${oldYearId}/activate`, { _csrf: adminCsrf });
    const afterRestore = await dbAll('SELECT id, is_active FROM academic_years ORDER BY id');
    const oldActiveAgain = afterRestore.find(row => Number(row.id) === oldYearId)?.is_active;
    const newInactiveAgain = afterRestore.find(row => Number(row.id) === state.newYearId)?.is_active;
    record('Admin mengembalikan tahun ajaran 2026/2027 aktif', restoreOld.status === 302 && Number(oldActiveAgain) === 1 && Number(newInactiveAgain) === 0,
      `HTTP ${restoreOld.status} old=${oldActiveAgain} new=${newInactiveAgain}`);
  }

  // 13. Reports/remaining pages and logout
  const reportsPage = await admin.get('/admin/reports');
  record('GET /admin/reports', reportsPage.status === 200 && pageTitle(reportsPage.text).includes('Laporan Sekolah'), `HTTP ${reportsPage.status}`);
  const timetablePage = await admin.get('/admin/timetable');
  record('GET /admin/timetable', timetablePage.status === 200 && pageTitle(timetablePage.text).includes('Jadwal Pelajaran'), `HTTP ${timetablePage.status}`);
  const announcementsPage = await admin.get('/admin/announcements');
  record('GET /admin/announcements', announcementsPage.status === 200 && pageTitle(announcementsPage.text).includes('Pengumuman Sekolah'), `HTTP ${announcementsPage.status}`);

  const adminLogout = await admin.post('/logout', { _csrf: adminCsrf });
  const afterLogout = await admin.get('/admin');
  record('Logout admin dan sesi lama tidak berlaku', adminLogout.status === 302 && adminLogout.location === '/login' && afterLogout.status === 200 && afterLogout.finalPath === '/login',
    `logout=${adminLogout.status} akses_ulang_final=${afterLogout.finalPath}`);

  const healthEnd = await publicClient.rawRequest('/health');
  record('GET /health akhir', healthEnd.status === 200, `HTTP ${healthEnd.status}`);

  // Final counts + artifacts
  const finalCounts = await dbOne(`SELECT
    (SELECT COUNT(*) FROM users) AS users,
    (SELECT COUNT(*) FROM users WHERE role='admin') AS admins,
    (SELECT COUNT(*) FROM users WHERE role='teacher') AS teachers,
    (SELECT COUNT(*) FROM users WHERE role='student') AS students,
    (SELECT COUNT(*) FROM student_registry) AS registry,
    (SELECT COUNT(*) FROM classes) AS classes,
    (SELECT COUNT(*) FROM subjects) AS subjects,
    (SELECT COUNT(*) FROM teaching_assignments) AS teaching_assignments,
    (SELECT COUNT(*) FROM timetable) AS timetable,
    (SELECT COUNT(*) FROM assignments) AS assignments,
    (SELECT COUNT(*) FROM assignment_submissions) AS submissions,
    (SELECT COUNT(*) FROM grades) AS grades,
    (SELECT COUNT(*) FROM attendance_sessions) AS attendance_sessions,
    (SELECT COUNT(*) FROM attendance_records) AS attendance_records,
    (SELECT COUNT(*) FROM announcements) AS announcements`);
  const artifacts = {
    rid: RID,
    ujiGuruIdentifier: UJI_GURU_ID,
    ujiRegIdentifier: UJI_REG_ID,
    ujiGuruId: state.ujiGuruId,
    registrationUserId: state.registeredUserId,
    assignmentId: state.assignmentId,
    assignmentTitle,
    submissionId: state.submissionId,
    storedFile: state.storedFile,
    newYearName,
    newClassId: state.newClassId,
    newSubjectCode,
    newTaId: state.newTaId
  };

  const stamp = new Date().toISOString().replace(/[-:T]/g, '').slice(0, 14);
  const reportDir = path.resolve('backups');
  fs.mkdirSync(reportDir, { recursive: true });
  const passCount = tests.filter(t => t.ok).length;
  const failCount = tests.filter(t => !t.ok).length;
  const summary = {
    executedAt: new Date().toISOString(),
    baseUrl: BASE,
    baseline,
    finalCounts,
    totalTests: tests.length,
    passed: passCount,
    failed: failCount,
    findingsCount: findings.length,
    tests,
    findings,
    artifacts
  };
  const jsonPath = path.join(reportDir, `verify-all-functions-${stamp}.json`);
  const txtPath = path.join(reportDir, `verify-all-functions-${stamp}.txt`);
  fs.writeFileSync(jsonPath, JSON.stringify(summary, null, 2));
  const lines = [];
  lines.push(`VERIFIKASI FUNGSI SEKOLAH CERDAS — ${summary.executedAt}`);
  lines.push(`BASE=${BASE}`);
  lines.push(`TOTAL=${tests.length} PASS=${passCount} FAIL=${failCount} FINDINGS=${findings.length}`);
  lines.push('');
  for (const t of tests) lines.push(`${t.ok ? 'PASS' : 'FAIL'} | ${t.name} | ${t.detail}`);
  lines.push('');
  lines.push('TEMUAN / KETERBATASAN:');
  for (const f of findings) lines.push(`FINDING | ${f.name} | ${f.detail}`);
  lines.push('');
  lines.push('ARTEFAK UJI: ' + JSON.stringify(artifacts));
  lines.push('BASELINE: ' + JSON.stringify(baseline));
  lines.push('FINAL_COUNTS: ' + JSON.stringify(finalCounts));
  fs.writeFileSync(txtPath, lines.join('\n'));

  console.log(`RESULT total=${tests.length} pass=${passCount} fail=${failCount} findings=${findings.length}`);
  console.log(`REPORT_TXT=${txtPath}`);
  console.log(`REPORT_JSON=${jsonPath}`);
  if (failCount) {
    console.log('FAILED_TESTS:');
    for (const t of tests.filter(t => !t.ok)) console.log(`- ${t.name} | ${t.detail}`);
  }
  console.log('FINDINGS:');
  for (const f of findings) console.log(`- ${f.name} | ${f.detail}`);
}

main()
  .catch(error => {
    console.error('TEST_SCRIPT_ERROR:', error.stack || error.message);
    process.exitCode = 1;
  })
  .finally(async () => {
    await pool.end().catch(() => {});
  });
