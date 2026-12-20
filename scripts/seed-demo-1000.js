import dotenv from 'dotenv';
import bcrypt from 'bcryptjs';
import { pool } from '../src/db/pool.js';

dotenv.config({ quiet: true });

const studentPassword = process.env.SEED_STUDENT_PASSWORD || 'SiswaDemo!2026';

const LEVEL_SPECS = [
  { code: 'SD', grade: 5, prefix: 'SD', actualGrade: 5 },
  { code: 'SMP', grade: 8, prefix: 'SMP', actualGrade: 8 },
  { code: 'SMA', grade: 11, prefix: 'SMA', actualGrade: 11 }
];

// 1.000 siswa: SD 334 (5A-5D @34, 5E-5J @33), SMP 333 (8A-8C @34, 8D-8J @33), SMA 333 (11A-11C @34, 11D-11J @33).
const CLASS_SIZES = {
  SD: [34, 34, 34, 34, 33, 33, 33, 33, 33, 33],
  SMP: [34, 34, 34, 33, 33, 33, 33, 33, 33, 33],
  SMA: [34, 34, 34, 33, 33, 33, 33, 33, 33, 33]
};

const SECTION_CODES = 'ABCDEFGHIJ'.split('');
const SUBJECT_BY_LEVEL = {
  SD: ['MAT-SD', 'BIND-SD', 'IPAS-SD'],
  SMP: ['MAT-SMP', 'IPA-SMP', 'ING-SMP'],
  SMA: ['MAT-SMA', 'BIO-SMA', 'ING-SMA']
};
const TEACHER_BY_SUBJECT = {
  'MAT-SD': 'GURU001', 'BIND-SD': 'GURU002', 'IPAS-SD': 'GURU003',
  'MAT-SMP': 'GURU001', 'IPA-SMP': 'GURU003', 'ING-SMP': 'GURU004',
  'MAT-SMA': 'GURU001', 'BIO-SMA': 'GURU003', 'ING-SMA': 'GURU004'
};
const MAIN_SUBJECT = { SD: 'MAT-SD', SMP: 'IPA-SMP', SMA: 'BIO-SMA' };
const GRADE_SUBJECT = { SD: 'MAT-SD', SMP: 'MAT-SMP', SMA: 'MAT-SMA' };
const ASSIGNMENT_SUBJECTS = {
  SD: ['MAT-SD', 'BIND-SD'],
  SMP: ['MAT-SMP', 'IPA-SMP'],
  SMA: ['MAT-SMA', 'BIO-SMA']
};

const FIRST_NAMES = [
  'Ahmad', 'Aisyah', 'Akbar', 'Alif', 'Alya', 'Amelia', 'Andi', 'Anisa', 'Arif', 'Aulia',
  'Bagas', 'Bella', 'Bima', 'Bunga', 'Citra', 'Daffa', 'Dewi', 'Dimas', 'Dinda', 'Fajar',
  'Farah', 'Fikri', 'Fitri', 'Galih', 'Gita', 'Hana', 'Hendra', 'Indah', 'Intan', 'Irfan',
  'Jihan', 'Kevin', 'Laila', 'Lutfi', 'Maya', 'Nabila', 'Naufal', 'Nadia', 'Putra', 'Putri',
  'Rafi', 'Rahma', 'Raka', 'Rizky', 'Salsa', 'Siti', 'Tegar', 'Tiara', 'Wahyu', 'Zahra'
];
const LAST_NAMES = [
  'Aditya', 'Agustin', 'Alamsyah', 'Ananda', 'Anggraini', 'Ardiansyah', 'Azzahra', 'Baskara', 'Cahyani', 'Darmawan',
  'Fauzan', 'Febriani', 'Firmansyah', 'Hakim', 'Handayani', 'Hidayat', 'Ibrahim', 'Ismail', 'Kurniawan', 'Lestari',
  'Maulana', 'Nugroho', 'Nurhaliza', 'Pamungkas', 'Permata', 'Pratama', 'Purnama', 'Rahayu', 'Ramadhan', 'Rahmawati',
  'Saputra', 'Sari', 'Setiawan', 'Siregar', 'Syahputra', 'Utami', 'Wibowo', 'Wijaya', 'Yuliana', 'Zulkarnain'
];

const SLOTS = [
  ['07:00', '08:30'],
  ['08:30', '10:00'],
  ['10:15', '11:45'],
  ['13:00', '14:30'],
  ['14:30', '16:00'],
  ['16:00', '17:30']
];
const DAYS = [1, 2, 3, 4, 5, 6];

function makeName(seq) {
  const first = FIRST_NAMES[seq % FIRST_NAMES.length];
  const last = LAST_NAMES[(Math.floor(seq / FIRST_NAMES.length) + seq * 3) % LAST_NAMES.length];
  return `${first} ${last}`;
}

function toMinutes(hhmm) {
  const [h, m] = hhmm.split(':').map(Number);
  return h * 60 + m;
}

function overlaps(intervals, startsAt, endsAt) {
  return intervals.some(([s, e]) => startsAt < e && endsAt > s);
}

async function bulkInsert(conn, table, columns, rows, { ignore = false } = {}) {
  if (!rows.length) return 0;
  const chunkSize = 200;
  const colSql = columns.join(', ');
  let inserted = 0;
  for (let i = 0; i < rows.length; i += chunkSize) {
    const chunk = rows.slice(i, i + chunkSize);
    const rowSql = `(${columns.map(() => '?').join(', ')})`;
    const placeholders = chunk.map(() => rowSql).join(', ');
    const flat = chunk.flat();
    const [result] = await conn.query(
      `${ignore ? 'INSERT IGNORE' : 'INSERT'} INTO ${table} (${colSql}) VALUES ${placeholders}`,
      flat
    );
    inserted += result.affectedRows;
  }
  return inserted;
}

async function main() {
  const conn = await pool.getConnection();
  try {
    await conn.beginTransaction();

    const [[year]] = await conn.query("SELECT id, name FROM academic_years WHERE is_active=1 ORDER BY id LIMIT 1");
    if (!year) throw new Error('Tahun ajaran aktif belum tersedia. Jalankan npm run db:seed terlebih dahulu.');
    const [levelRows] = await conn.query('SELECT id, code FROM levels');
    const levelId = Object.fromEntries(levelRows.map(row => [row.code, Number(row.id)]));
    for (const spec of LEVEL_SPECS) {
      if (!levelId[spec.code]) throw new Error(`Jenjang ${spec.code} belum tersedia.`);
    }

    const [adminRows] = await conn.query("SELECT id FROM users WHERE identifier IN ('ADMIN001','admin') ORDER BY FIELD(identifier,'ADMIN001','admin') LIMIT 1");
    const adminId = Number(adminRows[0]?.id);
    if (!adminId) throw new Error('Akun admin untuk pencatatan data demo tidak ditemukan.');

    const [teacherRows] = await conn.query("SELECT id, identifier FROM users WHERE role='teacher' AND identifier IN ('GURU001','GURU002','GURU003','GURU004')");
    const teacherId = Object.fromEntries(teacherRows.map(row => [row.identifier, Number(row.id)]));
    for (const code of ['GURU001', 'GURU002', 'GURU003', 'GURU004']) {
      if (!teacherId[code]) throw new Error(`Akun guru ${code} belum tersedia. Jalankan npm run db:seed terlebih dahulu.`);
    }

    const [subjectRows] = await conn.query('SELECT id, code FROM subjects');
    const subjectId = Object.fromEntries(subjectRows.map(row => [row.code, Number(row.id)]));
    for (const codes of Object.values(SUBJECT_BY_LEVEL)) {
      for (const code of codes) if (!subjectId[code]) throw new Error(`Mata pelajaran ${code} belum tersedia.`);
    }

    // 1. 30 kelas: 5A-5J, 8A-8J, 11A-11J.
    const classPlans = [];
    for (const spec of LEVEL_SPECS) {
      for (let i = 0; i < SECTION_CODES.length; i++) {
        const section = SECTION_CODES[i];
        classPlans.push({
          level: spec.code,
          levelId: levelId[spec.code],
          yearId: Number(year.id),
          grade: spec.actualGrade,
          section,
          name: `${spec.actualGrade}${section}`,
          size: CLASS_SIZES[spec.code][i],
          homeroomTeacherId: teacherId[`GURU00${(i % 4) + 1}`],
          index: i
        });
      }
    }
    for (const c of classPlans) {
      await conn.execute(
        `INSERT INTO classes (level_id, academic_year_id, grade_number, section, name, homeroom_teacher_id)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE name=VALUES(name), homeroom_teacher_id=COALESCE(homeroom_teacher_id, VALUES(homeroom_teacher_id))`,
        [c.levelId, c.yearId, c.grade, c.section, c.name, c.homeroomTeacherId]
      );
    }
    const [classRows] = await conn.query(
      `SELECT id, name, level_id, grade_number, section FROM classes WHERE academic_year_id=? ORDER BY level_id, grade_number, section`,
      [year.id]
    );
    const classByName = new Map(classRows.map(row => [row.name, Number(row.id)]));
    for (const c of classPlans) {
      c.id = classByName.get(c.name);
      if (!c.id) throw new Error(`Kelas ${c.name} gagal dibuat.`);
    }

    // 2. 1.000 akun siswa + daftar induk (991 baru; 9 akun demo lama dipertahankan).
    const [existingStudentRows] = await conn.query("SELECT id, identifier, full_name, email FROM users WHERE role='student'");
    const existingStudents = new Map(existingStudentRows.map(row => [row.identifier, row]));

    const studentPlans = [];
    let seq = 0;
    for (const spec of LEVEL_SPECS) {
      let number = 1;
      for (const c of classPlans.filter(item => item.level === spec.code)) {
        for (let n = 0; n < c.size; n++) {
          const identifier = `${spec.prefix}${String(number).padStart(3, '0')}`;
          const existing = existingStudents.get(identifier);
          const fullName = existing?.full_name || makeName(seq + spec.prefix.length);
          const email = existing?.email || `${identifier.toLowerCase()}@demo.sekolah.local`;
          studentPlans.push({
            identifier,
            fullName,
            email,
            classId: c.id,
            className: c.name,
            level: spec.code,
            existingId: existing ? Number(existing.id) : null
          });
          number += 1;
          seq += 1;
        }
      }
    }
    if (studentPlans.length !== 1000) throw new Error(`Rencana siswa tidak sesuai: ${studentPlans.length}`);

    const sharedHash = await bcrypt.hash(studentPassword, 12);
    const newUserRows = studentPlans
      .filter(student => !student.existingId)
      .map(student => [
        student.identifier,
        student.fullName,
        student.email,
        sharedHash,
        'student',
        student.classId,
        1,
        0,
        adminId
      ]);
    const newUsersInserted = await bulkInsert(
      conn,
      'users',
      ['identifier', 'full_name', 'email', 'password_hash', 'role', 'class_id', 'is_active', 'must_change_password', 'created_by'],
      newUserRows,
      { ignore: true }
    );

    const [allStudentRows] = await conn.query("SELECT id, identifier, full_name, email, class_id FROM users WHERE role='student'");
    const studentByCode = new Map(allStudentRows.map(row => [row.identifier, row]));
    for (const student of studentPlans) {
      const row = studentByCode.get(student.identifier);
      if (!row) throw new Error(`Akun siswa ${student.identifier} tidak ditemukan setelah insert.`);
      student.id = Number(row.id);
      student.email = row.email;
      student.fullName = row.full_name;
      student.classId = Number(row.class_id);
    }

    const [existingRegistryRows] = await conn.query('SELECT student_number FROM student_registry');
    const registrySet = new Set(existingRegistryRows.map(row => row.student_number));
    const registryRows = studentPlans
      .filter(student => !registrySet.has(student.identifier))
      .map(student => [
        student.identifier,
        student.fullName,
        student.classId,
        student.email,
        student.id,
        1,
        adminId
      ]);
    const registryInserted = await bulkInsert(
      conn,
      'student_registry',
      ['student_number', 'full_name', 'class_id', 'email', 'claimed_user_id', 'is_claimed', 'created_by'],
      registryRows,
      { ignore: true }
    );

    // 3. Penugasan guru untuk semua kelas (3 mapel per jenjang).
    const assignmentRows = [];
    for (const c of classPlans) {
      for (const code of SUBJECT_BY_LEVEL[c.level]) {
        assignmentRows.push([teacherId[TEACHER_BY_SUBJECT[code]], c.id, subjectId[code]]);
      }
    }
    const teachingAssignmentsInserted = await bulkInsert(
      conn,
      'teaching_assignments',
      ['teacher_id', 'class_id', 'subject_id'],
      assignmentRows,
      { ignore: true }
    );
    const [teachingRows] = await conn.query(
      `SELECT ta.id, ta.teacher_id, ta.class_id, ta.subject_id, s.code AS subject_code
       FROM teaching_assignments ta JOIN subjects s ON s.id=ta.subject_id
       JOIN classes c ON c.id=ta.class_id WHERE c.academic_year_id=?`,
      [year.id]
    );
    const teachingKey = new Map(teachingRows.map(row => [`${row.class_id}|${row.subject_id}`, {
      id: Number(row.id),
      teacherId: Number(row.teacher_id)
    }]));

    // 4. Jadwal contoh untuk semua penugasan (idempoten per penugasan).
    const [existingTimetableRows] = await conn.query(
      `SELECT t.*, ta.class_id, ta.teacher_id
       FROM timetable t JOIN teaching_assignments ta ON ta.id=t.teaching_assignment_id`
    );
    const busyClass = new Map();
    const busyTeacher = new Map();
    const scheduledTeachingIds = new Set();
    const addBusy = (map, key, day, startMin, endMin) => {
      const k = `${key}|${day}`;
      if (!map.has(k)) map.set(k, []);
      map.get(k).push([startMin, endMin]);
    };
    for (const row of existingTimetableRows) {
      const day = Number(row.day_of_week);
      const s = toMinutes(String(row.starts_at).slice(0, 5));
      const e = toMinutes(String(row.ends_at).slice(0, 5));
      addBusy(busyClass, Number(row.class_id), day, s, e);
      addBusy(busyTeacher, Number(row.teacher_id), day, s, e);
      scheduledTeachingIds.add(Number(row.teaching_assignment_id));
    }
    const timetableRows = [];
    const unscheduled = [];
    for (const c of classPlans) {
      for (const code of SUBJECT_BY_LEVEL[c.level]) {
        const ta = teachingKey.get(`${c.id}|${subjectId[code]}`);
        if (!ta || scheduledTeachingIds.has(ta.id)) continue;
        let placed = null;
        for (const day of DAYS) {
          for (const [startsAt, endsAt] of SLOTS) {
            const s = toMinutes(startsAt);
            const e = toMinutes(endsAt);
            const classKey = `${c.id}|${day}`;
            const teacherKey = `${ta.teacherId}|${day}`;
            if (!overlaps(busyClass.get(classKey) || [], s, e) && !overlaps(busyTeacher.get(teacherKey) || [], s, e)) {
              placed = { day, startsAt, endsAt };
              addBusy(busyClass, c.id, day, s, e);
              addBusy(busyTeacher, ta.teacherId, day, s, e);
              scheduledTeachingIds.add(ta.id);
              break;
            }
          }
          if (placed) break;
        }
        if (!placed) {
          unscheduled.push(`${c.name}:${code}`);
          continue;
        }
        timetableRows.push([ta.id, placed.day, placed.startsAt, placed.endsAt, `R-${c.name}`]);
      }
    }
    if (unscheduled.length) {
      throw new Error(`Gagal menjadwalkan ${unscheduled.length} penugasan: ${unscheduled.slice(0, 5).join(', ')}`);
    }
    const timetableInserted = await bulkInsert(
      conn,
      'timetable',
      ['teaching_assignment_id', 'day_of_week', 'starts_at', 'ends_at', 'room'],
      timetableRows
    );

    // 5. Contoh tugas: 2 tugas per kelas.
    const [existingAssignmentRows] = await conn.query('SELECT class_id, subject_id, title FROM assignments');
    const assignmentSet = new Set(existingAssignmentRows.map(row => `${row.class_id}|${row.subject_id}|${row.title}`));
    const assignmentInserts = [];
    for (const c of classPlans) {
      const subjects = ASSIGNMENT_SUBJECTS[c.level];
      subjects.forEach((code, idx) => {
        const title = `[DEMO] Tugas ${idx + 1}: ${code.split('-')[0]} ${c.name}`;
        const key = `${c.id}|${subjectId[code]}|${title}`;
        if (assignmentSet.has(key)) return;
        assignmentSet.add(key);
        const due = idx === 0 ? '2027-01-15 23:59:00' : '2027-01-22 23:59:00';
        assignmentInserts.push([
          c.id, subjectId[code], teacherId[TEACHER_BY_SUBJECT[code]], title,
          `Kerjakan tugas ${idx === 0 ? 'latihan' : 'proyek'} ${code.split('-')[0]} untuk kelas ${c.name}. Tuliskan jawaban dengan rapi dan kumpulkan sebelum tenggat.`,
          due, 100, 1
        ]);
      });
    }
    const assignmentsInserted = await bulkInsert(
      conn,
      'assignments',
      ['class_id', 'subject_id', 'teacher_id', 'title', 'description', 'due_at', 'max_score', 'is_published'],
      assignmentInserts
    );

    // 6. Contoh nilai: 2 nilai per siswa pada mapel utama jenjang.
    const [existingGradeRows] = await conn.query('SELECT student_id, subject_id, title FROM grades');
    const gradeSet = new Set(existingGradeRows.map(row => `${row.student_id}|${row.subject_id}|${row.title}`));
    const gradeRows = [];
    studentPlans.forEach((student, idx) => {
      const workSubject = GRADE_SUBJECT[student.level];
      const subject = subjectId[workSubject];
      const teacher = teacherId[TEACHER_BY_SUBJECT[workSubject]];
      const dailyTitle = '[DEMO] Penilaian Harian 1';
      const quizTitle = '[DEMO] Kuis 1';
      const dailyKey = `${student.id}|${subject}|${dailyTitle}`;
      if (!gradeSet.has(dailyKey)) {
        gradeSet.add(dailyKey);
        gradeRows.push([
          student.classId, subject, student.id, teacher, 'daily', dailyTitle,
          70 + ((idx * 7) % 26), 100, '2026-12-14', 'Data demo 1000 siswa'
        ]);
      }
      const quizKey = `${student.id}|${subject}|${quizTitle}`;
      if (!gradeSet.has(quizKey)) {
        gradeSet.add(quizKey);
        gradeRows.push([
          student.classId, subject, student.id, teacher, 'quiz', quizTitle,
          65 + ((idx * 11) % 31), 100, '2026-12-16', 'Data demo 1000 siswa'
        ]);
      }
    });
    const gradesInserted = await bulkInsert(
      conn,
      'grades',
      ['class_id', 'subject_id', 'student_id', 'teacher_id', 'grade_type', 'title', 'score', 'max_score', 'recorded_at', 'note'],
      gradeRows
    );

    // 7. Contoh absensi: 1 sesi per kelas pada 2026-12-18 untuk mapel utama jenjang.
    const attendanceDate = '2026-12-18';
    let attendanceSessions = 0;
    let attendanceRecordsInserted = 0;
    for (const c of classPlans) {
      const code = MAIN_SUBJECT[c.level];
      const subject = subjectId[code];
      const teacher = teacherId[TEACHER_BY_SUBJECT[code]];
      const [sessionRows] = await conn.query(
        `SELECT id FROM attendance_sessions WHERE class_id=? AND subject_id=? AND teacher_id=? AND attendance_date=?`,
        [c.id, subject, teacher, attendanceDate]
      );
      let sessionId = sessionRows[0]?.id ? Number(sessionRows[0].id) : null;
      if (!sessionId) {
        const [created] = await conn.execute(
          `INSERT INTO attendance_sessions (class_id, subject_id, teacher_id, attendance_date, starts_at, notes)
           VALUES (?, ?, ?, ?, '07:00:00', 'Data demo 1000 siswa')`,
          [c.id, subject, teacher, attendanceDate]
        );
        sessionId = Number(created.insertId);
        attendanceSessions += 1;
      }
      const classStudents = studentPlans.filter(student => student.classId === c.id);
      const recordRows = classStudents.map((student, idx) => {
        const bucket = (idx + c.index) % 40;
        let status = 'present';
        let checkedInAt = `${attendanceDate} 06:50:00`;
        let note = null;
        if (bucket === 0) {
          status = 'absent';
          checkedInAt = null;
          note = 'Tanpa keterangan (data demo)';
        } else if (bucket === 1 || bucket === 2) {
          status = 'late';
          checkedInAt = `${attendanceDate} 07:${String(10 + bucket * 5).padStart(2, '0')}:00`;
          note = 'Terlambat (data demo)';
        } else if (bucket === 3 || bucket === 4) {
          status = 'sick';
          checkedInAt = null;
          note = 'Sakit (data demo)';
        } else if (bucket === 5) {
          status = 'permission';
          checkedInAt = null;
          note = 'Izin (data demo)';
        }
        return [sessionId, student.id, status, checkedInAt, note, teacher];
      });
      attendanceRecordsInserted += await bulkInsert(
        conn,
        'attendance_records',
        ['session_id', 'student_id', 'status', 'checked_in_at', 'note', 'marked_by'],
        recordRows,
        { ignore: true }
      );
    }

    // 8. Contoh pengumuman tambahan.
    let announcementsInserted = 0;
    const class5A = classPlans.find(c => c.name === '5A');
    const announcementSeeds = [
      {
        title: '[DEMO] Persiapan Penilaian Akhir Semester',
        body: 'Penilaian akhir semester akan dilaksanakan sesuai kalender sekolah. Siswa diminta menyiapkan diri dan memeriksa jadwal masing-masing.',
        audience: 'all',
        classId: null
      },
      {
        title: '[DEMO] Info Kegiatan Kelas 5A',
        body: 'Kegiatan belajar tambahan kelas 5A dilaksanakan Jumat pukul 14.00 di ruang kelas. Mohon membawa buku latihan.',
        audience: 'class',
        classId: class5A?.id || null
      }
    ];
    for (const a of announcementSeeds) {
      const [exists] = await conn.query('SELECT id FROM announcements WHERE title=? LIMIT 1', [a.title]);
      if (!exists[0]) {
        await conn.execute(
          'INSERT INTO announcements (title, body, audience, class_id, created_by) VALUES (?, ?, ?, ?, ?)',
          [a.title, a.body, a.audience, a.classId, adminId]
        );
        announcementsInserted += 1;
      }
    }

    await conn.commit();

    const [[counts]] = await conn.query(`SELECT
      (SELECT COUNT(*) FROM users WHERE role='student') AS students,
      (SELECT COUNT(*) FROM student_registry) AS registry,
      (SELECT COUNT(*) FROM classes) AS classes,
      (SELECT COUNT(*) FROM teaching_assignments) AS teaching_assignments,
      (SELECT COUNT(*) FROM timetable) AS timetable,
      (SELECT COUNT(*) FROM assignments) AS assignments,
      (SELECT COUNT(*) FROM grades) AS grades,
      (SELECT COUNT(*) FROM attendance_sessions) AS attendance_sessions,
      (SELECT COUNT(*) FROM attendance_records) AS attendance_records,
      (SELECT COUNT(*) FROM announcements) AS announcements`);

    const [[sizeCheck]] = await conn.query(`SELECT MIN(total) AS min_students, MAX(total) AS max_students
      FROM (SELECT c.id, COUNT(u.id) AS total FROM classes c LEFT JOIN users u ON u.class_id=c.id AND u.role='student' GROUP BY c.id) x`);

    console.log('Data demo 1.000 siswa berhasil diproses (idempoten).');
    console.log(`Ditambahkan: siswa=${newUsersInserted}, daftar_induk=${registryInserted}, penugasan=${teachingAssignmentsInserted}, jadwal=${timetableInserted}, tugas=${assignmentsInserted}, nilai=${gradesInserted}, sesi_absensi=${attendanceSessions}, rekam_absensi=${attendanceRecordsInserted}, pengumuman=${announcementsInserted}.`);
    console.log('Jumlah akhir: ' + JSON.stringify(counts));
    console.log(`Sebaran siswa per kelas: min=${sizeCheck.min_students}, max=${sizeCheck.max_students}`);
  } catch (error) {
    await conn.rollback().catch(() => {});
    throw error;
  } finally {
    conn.release();
  }
}

main()
  .catch(error => { console.error('Gagal membuat demo 1.000 siswa:', error.message); process.exitCode = 1; })
  .finally(() => pool.end());
