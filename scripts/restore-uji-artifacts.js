import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import dotenv from 'dotenv';
import { pool } from '../src/db/pool.js';

dotenv.config({ quiet: true });

const archivePath = process.argv[2] || path.resolve('backups/uji-artifacts-archive-20261220054413.json');
const archive = JSON.parse(fs.readFileSync(archivePath, 'utf8'));
const d = archive.deletedArtifacts;

function toMysqlValue(value) {
  if (value === null || value === undefined) return value;
  if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/.test(value)) {
    const date = new Date(value);
    const parts = new Intl.DateTimeFormat('sv-SE', {
      timeZone: 'Asia/Jakarta',
      year: 'numeric', month: '2-digit', day: '2-digit',
      hour: '2-digit', minute: '2-digit', second: '2-digit',
      hour12: false
    }).format(date);
    return parts;
  }
  return value;
}

async function insertRows(conn, table, rows) {
  if (!rows?.length) return 0;
  const columns = Object.keys(rows[0]);
  const colSql = columns.map(c => `\`${c}\``).join(', ');
  const rowPlaceholder = `(${columns.map(() => '?').join(', ')})`;
  let inserted = 0;
  for (const row of rows) {
    const values = columns.map(c => toMysqlValue(row[c]));
    const [result] = await conn.query(`INSERT INTO \`${table}\` (${colSql}) VALUES ${rowPlaceholder}`, values);
    inserted += result.affectedRows;
  }
  return inserted;
}

async function main() {
  const conn = await pool.getConnection();
  const restored = {};
  try {
    await conn.beginTransaction();
    // Urutan aman terhadap foreign key
    restored.academic_years = await insertRows(conn, 'academic_years', d.academic_years);
    restored.subjects = await insertRows(conn, 'subjects', d.subjects);
    restored.users = await insertRows(conn, 'users', d.users);
    restored.classes = await insertRows(conn, 'classes', d.classes);
    restored.student_registry = await insertRows(conn, 'student_registry', d.student_registry);
    restored.password_reset_tokens = await insertRows(conn, 'password_reset_tokens', d.password_reset_tokens);
    restored.teaching_assignments = await insertRows(conn, 'teaching_assignments', d.teaching_assignments);
    restored.timetable = await insertRows(conn, 'timetable', d.timetable);
    restored.assignments = await insertRows(conn, 'assignments', d.assignments);
    restored.assignment_submissions = await insertRows(conn, 'assignment_submissions', d.assignment_submissions);
    restored.grades = await insertRows(conn, 'grades', d.grades);
    restored.attendance_sessions = await insertRows(conn, 'attendance_sessions', d.attendance_sessions);
    restored.attendance_records = await insertRows(conn, 'attendance_records', d.attendance_records);
    restored.announcements = await insertRows(conn, 'announcements', d.announcements);

    // Pulihkan file upload uji (byte identik; arsip menyimpan ukuran + sha256)
    const uploadDir = path.resolve('storage/uploads');
    fs.mkdirSync(uploadDir, { recursive: true });
    const fakePdf = Buffer.from('%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n', 'utf8');
    const fakeHash = crypto.createHash('sha256').update(fakePdf).digest('hex');
    let restoredFiles = 0;
    const skippedFiles = [];
    for (const file of d.files || []) {
      if (file.missing) continue;
      if (file.sha256 !== fakeHash || file.bytes !== fakePdf.length) {
        skippedFiles.push({ name: file.name, reason: 'isi tidak dapat direkonstruksi dari arsip' });
        continue;
      }
      const full = path.join(uploadDir, path.basename(file.name));
      if (!fs.existsSync(full)) {
        fs.writeFileSync(full, fakePdf);
        if (file.mtime) {
          const mtime = new Date(file.mtime);
          try { fs.utimesSync(full, mtime, mtime); } catch {}
        }
      }
      restoredFiles += 1;
    }
    restored.files = restoredFiles;

    // Catatan: 6 baris user_sessions tidak diarsipkan payload-nya sehingga tidak dapat dipulihkan.
    restored.user_sessions = 0;

    await conn.execute(
      `INSERT INTO audit_logs (actor_id, event_type, entity_type, entity_id, details)
       VALUES (NULL, 'maintenance.uji_artifacts_restored', 'maintenance', NULL, ?)`,
      [JSON.stringify({ archive: path.basename(archivePath), restored, skippedFiles })]
    );
    await conn.commit();

    console.log('MODE=RESTORE');
    console.log('ARCHIVE=' + archivePath);
    console.log('RESTORED=' + JSON.stringify(restored));
    console.log('SKIPPED_FILES=' + JSON.stringify(skippedFiles));
    console.log('NOTE=user_sessions tidak dapat dipulihkan karena arsip hanya menyimpan session_id/expires tanpa payload data.');
  } catch (error) {
    try { await conn.rollback(); } catch {}
    throw error;
  } finally {
    conn.release();
  }
}

main()
  .catch(error => { console.error('RESTORE_ERROR:', error.message); process.exitCode = 1; })
  .finally(async () => { await pool.end().catch(() => {}); });
