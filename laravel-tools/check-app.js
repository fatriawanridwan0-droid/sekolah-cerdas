import dotenv from 'dotenv';
import fs from 'node:fs';
import mysql from 'mysql2/promise';

// Uji paritas modul guru & siswa Laravel terhadap database SALINAN (sekolah_cerdas_laravel).
// Kredensial dibaca dari .env dan tidak pernah dicetak.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: 'sekolah_cerdas_laravel', dateStrings: true,
  allowPublicKeyRetrieval: true,
});
const dbAll = async (sql, params = []) => (await db.query(sql, params))[0];
const dbOne = async (sql, params = []) => (await dbAll(sql, params))[0] || null;

class Client {
  constructor() { this.jar = new Map(); }
  cookieHeader() { return [...this.jar.entries()].map(([k, v]) => `${k}=${v}`).join('; '); }
  async raw(path, { method = 'GET', form = null, formData = null, headers = {} } = {}) {
    const h = { ...headers };
    if (this.jar.size) h.cookie = this.cookieHeader();
    let body;
    if (form) { body = new URLSearchParams(form); h['content-type'] = 'application/x-www-form-urlencoded'; }
    else if (formData) { body = formData; }
    const res = await fetch(BASE + path, { method, headers: h, body, redirect: 'manual' });
    if (typeof res.headers.getSetCookie === 'function') {
      for (const rawCookie of res.headers.getSetCookie()) {
        const pair = rawCookie.split(';')[0];
        const i = pair.indexOf('=');
        this.jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
      }
    }
    return { status: res.status, location: res.headers.get('location') || '', contentType: res.headers.get('content-type') || '', text: await res.text() };
  }
  async follow(path, options = {}) {
    let current = path;
    let first = true;
    for (let i = 0; i < 8; i += 1) {
      const res = await this.raw(current, first ? options : {});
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
  get(path, options = {}) { return this.follow(path, { ...options, method: 'GET' }); }
  post(path, form, headers = {}) { return this.raw(path, { method: 'POST', form, headers }); }
  postForm(path, formData, headers = {}) { return this.raw(path, { method: 'POST', formData, headers }); }
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';
const flashText = html => {
  const m = String(html).match(/class="alert alert-[^"]*"[^>]*>\s*<span>([\s\S]*?)<\/span>/);
  return m ? m[1].replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').trim() : '';
};
async function login(client, identifier, password) {
  const page = await client.get('/login');
  return client.raw('/login', { method: 'POST', form: { _token: token(page.text), identifier, password } });
}

const teacherId = Number((await dbOne("SELECT id FROM users WHERE identifier='GURU001'")).id);
const sd1 = await dbOne("SELECT id, class_id FROM users WHERE identifier='SD001'");
const sd2 = await dbOne("SELECT id FROM users WHERE identifier='SD002'");
const assignmentRow = await dbOne('SELECT class_id, subject_id FROM teaching_assignments WHERE teacher_id=? ORDER BY id LIMIT 1', [teacherId]);
const classId = Number(assignmentRow.class_id);
const subjectId = Number(assignmentRow.subject_id);
const classStudents = await dbAll("SELECT id FROM users WHERE role='student' AND class_id=? AND is_active=1", [classId]);

// ---------- GURU ----------
const guru = new Client();
const guruLogin = await login(guru, 'GURU001', env.SEED_TEACHER_PASSWORD);
record('Login guru GURU001 (Laravel)', guruLogin.status === 302, `HTTP ${guruLogin.status}`);
const guruHome = await guru.get('/teacher');
record('Dashboard guru (Laravel)', guruHome.status === 200 && guruHome.text.includes('Kelas dan mata pelajaran saya'), `HTTP ${guruHome.status}`);

const attUrl = `/teacher/attendance/${classId}?subject_id=${subjectId}&date=2026-12-21`;
const attPage = await guru.get(attUrl);
const attIds = [...attPage.text.matchAll(/name="status\[id_(\d+)\]"/g)].map(m => Number(m[1]));
record('Guru membuka halaman absensi (Laravel)', attPage.status === 200 && attIds.length === classStudents.length, `HTTP ${attPage.status} siswa=${attIds.length}`);
if (attIds.length) {
  const csrf = token(attPage.text);
  const form = { _token: csrf, subject_id: String(subjectId), attendance_date: '2026-12-21', starts_at: '07:00', notes: 'Uji Laravel' };
  attIds.forEach((id, i) => { form[`status[id_${id}]`] = i === 0 ? 'late' : 'present'; form[`checked_in_at[id_${id}]`] = i === 0 ? '07:15' : '07:00'; form[`note[id_${id}]`] = i === 0 ? 'Terlambat uji' : ''; });
  await guru.post(`/teacher/attendance/${classId}`, form);
  let page = await guru.get(attUrl);
  record('Guru menyimpan absensi (Laravel)', flashText(page.text).includes(`Absensi berhasil disimpan untuk ${attIds.length} siswa`), `flash="${flashText(page.text)}"`);
  const second = { _token: csrf, subject_id: String(subjectId), attendance_date: '2026-12-21' };
  attIds.forEach(id => { second[`status[id_${id}]`] = 'absent'; });
  await guru.post(`/teacher/attendance/${classId}`, second);
  page = await guru.get(attUrl);
  const sessionRow = await dbOne('SELECT id FROM attendance_sessions WHERE class_id=? AND subject_id=? AND teacher_id=? AND attendance_date=?', [classId, subjectId, teacherId, '2026-12-21']);
  const recCount = sessionRow ? (await dbOne('SELECT COUNT(*) c FROM attendance_records WHERE session_id=?', [sessionRow.id])).c : 0;
  const firstStatus = sessionRow ? (await dbOne('SELECT status FROM attendance_records WHERE session_id=? AND student_id=?', [sessionRow.id, attIds[0]])).status : '';
  record('Guru memperbarui absensi tanpa duplikasi (Laravel)', Number(recCount) === attIds.length && firstStatus === 'absent', `records=${recCount} status_pertama=${firstStatus}`);
}

const gbUrl = `/teacher/gradebook?class_id=${classId}&subject_id=${subjectId}`;
const gbPage = await guru.get(gbUrl);
const scoreIds = [...gbPage.text.matchAll(/name="score\[id_(\d+)\]"/g)].map(m => Number(m[1]));
record('Guru membuka buku nilai (Laravel)', gbPage.status === 200 && scoreIds.length === classStudents.length, `HTTP ${gbPage.status} siswa=${scoreIds.length}`);
const gradeTitle = `[UJI-LRV] Praktik ${Date.now().toString(36).toUpperCase().slice(-5)}`;
if (scoreIds.length) {
  const csrf = token(gbPage.text);
  const gradeForm = { _token: csrf, class_id: String(classId), subject_id: String(subjectId), grade_type: 'practice', title: gradeTitle, max_score: '100', recorded_at: '2026-12-20', note: 'Uji Laravel' };
  scoreIds.forEach((id, i) => { gradeForm[`score[id_${id}]`] = String(78 + (i * 3) % 20); });
  await guru.post('/teacher/gradebook', gradeForm);
  const countBefore = Number((await dbOne('SELECT COUNT(*) c FROM grades WHERE title=?', [gradeTitle])).c);
  const repeat = { ...gradeForm, note: 'Kirim ulang' };
  repeat[`score[id_${scoreIds[0]}]`] = '90';
  await guru.post('/teacher/gradebook', repeat);
  const countAfter = Number((await dbOne('SELECT COUNT(*) c FROM grades WHERE title=?', [gradeTitle])).c);
  const repeated = await dbOne('SELECT COUNT(*) c, MAX(score) mx FROM grades WHERE title=? AND student_id=?', [gradeTitle, scoreIds[0]]);
  record('Guru menyimpan nilai seluruh siswa (Laravel)', countBefore === scoreIds.length && countAfter === scoreIds.length && Number(repeated.mx) === 90 && Number(repeated.c) === 1,
    `count=${countBefore} sesudah=${countAfter} baris_siswa=${repeated.c} skor=${repeated.mx}`);
}

const asgTitle = `[UJI-LRV] Tugas ${Date.now().toString(36).toUpperCase().slice(-5)}`;
const asgPage = await guru.get('/teacher/assignments');
const asgCsrf = token(asgPage.text);
const asgPost = await guru.post('/teacher/assignments', {
  _token: asgCsrf, class_id: String(classId), subject_id: String(subjectId), title: asgTitle,
  description: 'Tugas uji migrasi Laravel.', due_at: '2027-01-20T23:59', max_score: '100', is_published: 'on',
});
const asgRow = await dbOne('SELECT id FROM assignments WHERE title=?', [asgTitle]);
record('Guru membuat tugas (Laravel)', asgPost.status === 302 && Boolean(asgRow), `HTTP ${asgPost.status}`);

// ---------- SISWA ----------
const siswa = new Client();
const siswaLogin = await login(siswa, 'SD001', env.SEED_STUDENT_PASSWORD);
record('Login siswa SD001 (Laravel)', siswaLogin.status === 302, `HTTP ${siswaLogin.status}`);
const studentAssign = await siswa.get('/student/assignments');
record('Siswa melihat tugas baru (Laravel)', studentAssign.status === 200 && studentAssign.text.includes(asgTitle), `HTTP ${studentAssign.status}`);
let storedFile = '';
let archivedFile = '';
if (asgRow) {
  const csrf = token(studentAssign.text);
  const fd = new FormData();
  fd.append('_token', csrf);
  fd.append('answer_text', 'Jawaban uji Laravel dari siswa SD001.');
  fd.append('attachment', new Blob([Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n', 'utf8')], { type: 'application/pdf' }), 'uji-laravel.pdf');
  const submit = await siswa.postForm(`/student/assignments/${asgRow.id}/submit`, fd);
  const sub = await dbOne('SELECT id, stored_file_name FROM assignment_submissions WHERE assignment_id=? AND student_id=?', [asgRow.id, sd1.id]);
  storedFile = sub?.stored_file_name || '';
  record('Siswa mengirim tugas + lampiran (Laravel)', submit.status === 302 && Boolean(sub) && Boolean(storedFile), `HTTP ${submit.status}`);

  const fd2 = new FormData();
  fd2.append('_token', csrf);
  fd2.append('answer_text', 'Jawaban revisi uji Laravel.');
  const resubmit = await siswa.postForm(`/student/assignments/${asgRow.id}/submit`, fd2);
  const versions = await dbAll('SELECT id, stored_file_name FROM assignment_submission_versions WHERE assignment_id=? AND student_id=?', [asgRow.id, sd1.id]);
  archivedFile = versions[versions.length - 1]?.stored_file_name || '';
  const history = await siswa.get(`/student/assignments/${asgRow.id}/history`);
  record('Kirim ulang menyimpan riwayat versi (Laravel)', resubmit.status === 302 && versions.length >= 1 && history.status === 200 && history.text.includes('Versi sebelumnya'),
    `HTTP ${resubmit.status} versi=${versions.length} riwayat=${history.status}`);

  const ownerFile = await siswa.raw(`/files/${encodeURIComponent(storedFile)}`);
  record('Pemilik dapat mengunduh lampiran (Laravel)', ownerFile.status === 200, `HTTP ${ownerFile.status}`);
  const guruFile = await guru.raw(`/files/${encodeURIComponent(storedFile)}`);
  record('Guru pemilik tugas dapat mengunduh lampiran (Laravel)', guruFile.status === 200, `HTTP ${guruFile.status}`);
  const siswa2 = new Client();
  await login(siswa2, 'SD002', env.SEED_STUDENT_PASSWORD);
  const otherFile = await siswa2.raw(`/files/${encodeURIComponent(storedFile)}`);
  record('Siswa lain ditolak mengunduh lampiran (Laravel)', otherFile.status === 403, `HTTP ${otherFile.status}`);

  const subRow = await dbOne('SELECT sub.id, a.max_score FROM assignment_submissions sub JOIN assignments a ON a.id=sub.assignment_id WHERE sub.id=?', [sub.id]);
  const subPage = await guru.get('/teacher/submissions');
  const gradePost = await guru.post(`/teacher/submissions/${subRow.id}/grade`, { _token: token(subPage.text), score: '92', feedback: 'Bagus (uji Laravel).' });
  record('Guru menilai pengumpulan (Laravel)', gradePost.status === 302 && Number((await dbOne('SELECT score FROM assignment_submissions WHERE id=?', [subRow.id])).score) === 92, `HTTP ${gradePost.status}`);
}

const gradesPage = await siswa.get('/student/grades');
record('Halaman Nilai Saya (Laravel)', gradesPage.status === 200 && gradesPage.text.includes('Rata-rata per mata pelajaran'), `HTTP ${gradesPage.status}`);
const reportPage = await siswa.get('/student/report');
const printPage = await siswa.get('/student/report/print');
record('Laporan siswa & rapor cetak (Laravel)', reportPage.status === 200 && printPage.status === 200 && printPage.text.includes('RAPOR PESERTA DIDIK') && printPage.text.includes('SD001'),
  `HTTP laporan=${reportPage.status} cetak=${printPage.status}`);

// ---------- ADMIN RAPOR ----------
const admin = new Client();
await login(admin, 'ADMIN001', env.SEED_ADMIN_PASSWORD);
const adminReport = await admin.get(`/admin/users/${sd1.id}/report`);
record('Admin membuka rapor siswa (Laravel)', adminReport.status === 200 && adminReport.text.includes('RAPOR PESERTA DIDIK'), `HTTP ${adminReport.status}`);

// ---------- HAPUS ABSENSI & TUGAS ----------
const attPage2 = await guru.get(attUrl);
const delAttendance = await guru.post(`/teacher/attendance/${classId}/delete`, { _token: token(attPage2.text), subject_id: String(subjectId), attendance_date: '2026-12-21' });
const attGone = await dbOne('SELECT id FROM attendance_sessions WHERE class_id=? AND subject_id=? AND teacher_id=? AND attendance_date=?', [classId, subjectId, teacherId, '2026-12-21']);
record('Guru menghapus absensi (Laravel)', delAttendance.status === 302 && !attGone, `HTTP ${delAttendance.status}`);
if (asgRow) {
  const asgPage2 = await guru.get('/teacher/assignments');
  const delAssignment = await guru.post(`/teacher/assignments/${asgRow.id}/delete`, { _token: token(asgPage2.text) });
  const asgGone = await dbOne('SELECT id FROM assignments WHERE id=?', [asgRow.id]);
  const subGone = await dbOne('SELECT id FROM assignment_submissions WHERE assignment_id=?', [asgRow.id]);
  const fileGone = storedFile ? !fs.existsSync('D:/sekolah-cerdas/storage/uploads/' + storedFile) : true;
  record('Guru menghapus tugas + lampiran (Laravel)', delAssignment.status === 302 && !asgGone && !subGone && fileGone,
    `HTTP ${delAssignment.status} tugas_masih_ada=${Boolean(asgGone)} file_masih_ada=${!fileGone}`);
}

await db.end();
const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
