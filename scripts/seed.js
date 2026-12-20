import dotenv from 'dotenv';
import bcrypt from 'bcryptjs';
import { pool } from '../src/db/pool.js';

dotenv.config();
const adminPassword = process.env.SEED_ADMIN_PASSWORD || 'AdminDemo!2026';
const teacherPassword = process.env.SEED_TEACHER_PASSWORD || 'GuruDemo!2026';
const studentPassword = process.env.SEED_STUDENT_PASSWORD || 'SiswaDemo!2026';

async function getOrCreateUser({ identifier, fullName, email, role, classId = null, password, mustChange = 0 }) {
  const [existing] = await pool.execute('SELECT id FROM users WHERE identifier=?', [identifier]);
  if (existing[0]) return Number(existing[0].id);
  const hash = await bcrypt.hash(password, 12);
  const [result] = await pool.execute(`INSERT INTO users (identifier, full_name, email, password_hash, role, class_id, is_active, must_change_password)
    VALUES (?, ?, ?, ?, ?, ?, 1, ?)`, [identifier, fullName, email, hash, role, classId, mustChange]);
  return Number(result.insertId);
}

async function main() {
  await pool.execute(`INSERT INTO levels (code, name) VALUES
    ('SD','Sekolah Dasar'),('SMP','Sekolah Menengah Pertama'),('SMA','Sekolah Menengah Atas')
    ON DUPLICATE KEY UPDATE name=VALUES(name)`);
  await pool.execute(`INSERT INTO academic_years (name, starts_on, ends_on, is_active) VALUES ('2026/2027','2026-07-01','2027-06-30',1)
    ON DUPLICATE KEY UPDATE starts_on=VALUES(starts_on), ends_on=VALUES(ends_on), is_active=1`);
  await pool.execute('UPDATE academic_years SET is_active=0 WHERE name<>?', ['2026/2027']);
  const [[year]] = await pool.execute("SELECT id FROM academic_years WHERE name='2026/2027'");
  const levelRows = await pool.query('SELECT id, code FROM levels');
  const levelId = Object.fromEntries(levelRows[0].map(x => [x.code, Number(x.id)]));

  const adminId = await getOrCreateUser({ identifier: 'ADMIN001', fullName: 'Administrator Demo', email: 'admin001@demo.sekolah.local', role: 'admin', password: adminPassword, mustChange: 0 });
  const teachers = [
    { identifier: 'GURU001', fullName: 'Dewi Anggraini, S.Pd.', email: 'guru001@demo.sekolah.local' },
    { identifier: 'GURU002', fullName: 'Budi Santoso, S.Pd.', email: 'guru002@demo.sekolah.local' },
    { identifier: 'GURU003', fullName: 'Siti Rahmawati, S.Pd.', email: 'guru003@demo.sekolah.local' },
    { identifier: 'GURU004', fullName: 'Andi Pratama, S.Pd.', email: 'guru004@demo.sekolah.local' }
  ];
  const teacherIds = {};
  for (const t of teachers) teacherIds[t.identifier] = await getOrCreateUser({ ...t, role: 'teacher', password: teacherPassword, mustChange: 0 });

  const classSpecs = [
    { code: 'SD', grade: 5, section: 'A', name: '5A' },
    { code: 'SMP', grade: 8, section: 'A', name: '8A' },
    { code: 'SMA', grade: 11, section: 'A', name: '11A' }
  ];
  const classIds = {};
  for (const c of classSpecs) {
    await pool.execute(`INSERT INTO classes (level_id, academic_year_id, grade_number, section, name)
      VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name)`, [levelId[c.code], year.id, c.grade, c.section, c.name]);
    const [[row]] = await pool.execute('SELECT id FROM classes WHERE level_id=? AND academic_year_id=? AND grade_number=? AND section=?', [levelId[c.code], year.id, c.grade, c.section]);
    classIds[c.code] = Number(row.id);
  }

  const students = [
    ['SD001','Alya Putri','alya.sd001@demo.sekolah.local','SD'],['SD002','Rafi Maulana','rafi.sd002@demo.sekolah.local','SD'],['SD003','Nabila Zahra','nabila.sd003@demo.sekolah.local','SD'],
    ['SMP001','Fajar Ramadhan','fajar.smp001@demo.sekolah.local','SMP'],['SMP002','Citra Lestari','citra.smp002@demo.sekolah.local','SMP'],['SMP003','Dimas Saputra','dimas.smp003@demo.sekolah.local','SMP'],
    ['SMA001','Rizky Pratama','rizky.sma001@demo.sekolah.local','SMA'],['SMA002','Intan Permata','intan.sma002@demo.sekolah.local','SMA'],['SMA003','Kevin Wijaya','kevin.sma003@demo.sekolah.local','SMA']
  ];
  const studentIds = {};
  for (const [identifier, fullName, email, code] of students) {
    const id = await getOrCreateUser({ identifier, fullName, email, role: 'student', classId: classIds[code], password: studentPassword, mustChange: 0 });
    studentIds[identifier] = id;
    await pool.execute(`INSERT INTO student_registry (student_number, full_name, class_id, email, claimed_user_id, is_claimed, created_by)
      VALUES (?, ?, ?, ?, ?, 1, ?)
      ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), class_id=VALUES(class_id), email=VALUES(email), claimed_user_id=VALUES(claimed_user_id), is_claimed=1`,
    [identifier, fullName, classIds[code], email, id, adminId]);
  }

  const subjectSpecs = [
    ['MAT-SD','Matematika','SD','GURU001'],['BIND-SD','Bahasa Indonesia','SD','GURU002'],['IPAS-SD','IPAS','SD','GURU003'],
    ['MAT-SMP','Matematika','SMP','GURU001'],['IPA-SMP','IPA','SMP','GURU003'],['ING-SMP','Bahasa Inggris','SMP','GURU004'],
    ['MAT-SMA','Matematika','SMA','GURU001'],['BIO-SMA','Biologi','SMA','GURU003'],['ING-SMA','Bahasa Inggris','SMA','GURU004']
  ];
  const subjectIds = {};
  const subjectTeachers = {};
  for (const [code, name, level, teacherCode] of subjectSpecs) {
    await pool.execute('INSERT INTO subjects (code,name,level_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name), level_id=VALUES(level_id)', [code, name, levelId[level]]);
    const [[row]] = await pool.execute('SELECT id FROM subjects WHERE code=?', [code]);
    subjectIds[code] = Number(row.id);
    subjectTeachers[code] = teacherIds[teacherCode];
    await pool.execute('INSERT IGNORE INTO teaching_assignments (teacher_id,class_id,subject_id) VALUES (?,?,?)', [teacherIds[teacherCode], classIds[level], subjectIds[code]]);
  }

  const assignmentSeeds = [
    { code:'MAT-SD', level:'SD', title:'Latihan Operasi Hitung', description:'Kerjakan 10 soal operasi hitung pada buku latihan. Tuliskan langkah pengerjaan dengan rapi.', due:'2027-01-10 23:59:00' },
    { code:'IPA-SMP', level:'SMP', title:'Pengamatan Ekosistem', description:'Amati ekosistem di sekitar rumah dan tuliskan komponen biotik serta abiotik.', due:'2027-01-12 23:59:00' },
    { code:'BIO-SMA', level:'SMA', title:'Ringkasan Sistem Sel', description:'Buat ringkasan struktur dan fungsi organel sel.', due:'2027-01-14 23:59:00' }
  ];
  for (const a of assignmentSeeds) {
    const [existing] = await pool.execute('SELECT id FROM assignments WHERE class_id=? AND subject_id=? AND title=?', [classIds[a.level], subjectIds[a.code], a.title]);
    if (!existing[0]) {
      await pool.execute(`INSERT INTO assignments (class_id,subject_id,teacher_id,title,description,due_at,max_score,is_published)
        VALUES (?,?,?,?,?,?,100,1)`, [classIds[a.level], subjectIds[a.code], subjectTeachers[a.code], a.title, a.description, a.due]);
    }
  }

  const gradeSeeds = [
    ['SD001','MAT-SD','daily','Latihan Bab Bilangan',88],['SD002','MAT-SD','daily','Latihan Bab Bilangan',78],['SD003','MAT-SD','daily','Latihan Bab Bilangan',92],
    ['SMP001','IPA-SMP','quiz','Kuis Ekosistem',86],['SMP002','IPA-SMP','quiz','Kuis Ekosistem',90],['SMP003','IPA-SMP','quiz','Kuis Ekosistem',75],
    ['SMA001','BIO-SMA','project','Proyek Struktur Sel',91],['SMA002','BIO-SMA','project','Proyek Struktur Sel',87],['SMA003','BIO-SMA','project','Proyek Struktur Sel',82]
  ];
  for (const [studentCode, subjectCode, gradeType, title, score] of gradeSeeds) {
    const teacherId = subjectTeachers[subjectCode];
    const classCode = studentCode.startsWith('SD') ? 'SD' : studentCode.startsWith('SMP') ? 'SMP' : 'SMA';
    const [exists] = await pool.execute('SELECT id FROM grades WHERE student_id=? AND subject_id=? AND title=?', [studentIds[studentCode], subjectIds[subjectCode], title]);
    if (!exists[0]) await pool.execute(`INSERT INTO grades (class_id,subject_id,student_id,teacher_id,grade_type,title,score,max_score,recorded_at)
      VALUES (?,?,?,?,?,?,?,100,CURDATE())`, [classIds[classCode], subjectIds[subjectCode], studentIds[studentCode], teacherId, gradeType, title, score]);
  }

  const [[dateRow]] = await pool.execute("SELECT DATE_FORMAT(CURDATE(), '%Y-%m-%d') AS today");
  const attendanceDate = dateRow.today;
  for (const [code, level] of [['MAT-SD','SD'],['IPA-SMP','SMP'],['BIO-SMA','SMA']]) {
    const teacherId = subjectTeachers[code];
    await pool.execute(`INSERT INTO attendance_sessions (class_id,subject_id,teacher_id,attendance_date,starts_at)
      VALUES (?,?,?,?, '07:00:00') ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)`, [classIds[level], subjectIds[code], teacherId, attendanceDate]);
    const [[session]] = await pool.execute('SELECT id FROM attendance_sessions WHERE class_id=? AND subject_id=? AND teacher_id=? AND attendance_date=?', [classIds[level], subjectIds[code], teacherId, attendanceDate]);
    const levelStudents = students.filter(s=>s[0].startsWith(level)).map(s=>s[0]);
    for (let i=0;i<levelStudents.length;i++) {
      const studentId=studentIds[levelStudents[i]];
      const status=i===1?'late':'present';
      await pool.execute(`INSERT INTO attendance_records (session_id,student_id,status,checked_in_at,marked_by)
        VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), checked_in_at=VALUES(checked_in_at)`, [session.id,studentId,status,status==='late'?`${attendanceDate} 07:12:00`:`${attendanceDate} 06:55:00`,teacherId]);
    }
  }

  await pool.execute(`INSERT INTO announcements (title,body,audience,created_by)
    SELECT 'Selamat datang di Sekolah Cerdas','Ini adalah data simulasi. Guru dapat mencatat absensi, membagikan tugas, dan menginput nilai. Siswa dapat memantau aktivitas belajar.','all',?
    WHERE NOT EXISTS (SELECT 1 FROM announcements WHERE title='Selamat datang di Sekolah Cerdas')`, [adminId]);

  console.log('Data demo berhasil dibuat.');
  console.log('Akun admin : ADMIN001');
  console.log('Akun guru  : GURU001, GURU002, GURU003, GURU004');
  console.log('Akun siswa : SD001, SD002, SD003, SMP001, SMP002, SMP003, SMA001, SMA002, SMA003');
  console.log('Password akun demo mengikuti konfigurasi SEED_*_PASSWORD di .env (atau default README untuk demo lokal).');
  console.log('Jenjang demo: SD 5A, SMP 8A, SMA 11A.');
}

main().catch(error => { console.error(error); process.exitCode = 1; }).finally(() => pool.end());
