import dotenv from 'dotenv';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { pool } from '../src/db/pool.js';

dotenv.config({ quiet: true });

const APPLY = process.argv.includes('--apply');
const stamp = new Date().toISOString().replace(/[-:T]/g, '').slice(0, 14);
const backupDir = path.resolve('backups');
const uploadDir = path.resolve('storage/uploads');
fs.mkdirSync(backupDir, { recursive: true });

function placeholders(list) {
  return list.map(() => '?').join(',');
}

async function main() {
  const conn = await pool.getConnection();
  try {
    await conn.beginTransaction();

    const [ujiUsers] = await conn.query("SELECT * FROM users WHERE identifier LIKE 'UJI-%' ORDER BY id FOR UPDATE");
    const userIds = ujiUsers.map(r => Number(r.id));
    const userIn = userIds.length ? placeholders(userIds) : null;

    const [registry] = userIds.length
      ? await conn.query(`SELECT * FROM student_registry WHERE student_number LIKE 'UJI-%' OR claimed_user_id IN (${userIn}) ORDER BY id FOR UPDATE`, userIds)
      : await conn.query("SELECT * FROM student_registry WHERE student_number LIKE 'UJI-%' ORDER BY id FOR UPDATE");
    const registryIds = registry.map(r => Number(r.id));

    const [years] = await conn.query("SELECT * FROM academic_years WHERE name LIKE '2027/2028%' ORDER BY id FOR UPDATE");
    const yearIds = years.map(r => Number(r.id));

    const [classes] = yearIds.length
      ? await conn.query(`SELECT * FROM classes WHERE academic_year_id IN (${placeholders(yearIds)}) ORDER BY id FOR UPDATE`, yearIds)
      : await conn.query('SELECT * FROM classes WHERE 1=0');
    const classIds = classes.map(r => Number(r.id));

    const [subjects] = await conn.query("SELECT * FROM subjects WHERE code LIKE 'SENI-%' ORDER BY id FOR UPDATE");
    const subjectIds = subjects.map(r => Number(r.id));

    const taConds = [];
    const taParams = [];
    if (subjectIds.length) { taConds.push(`subject_id IN (${placeholders(subjectIds)})`); taParams.push(...subjectIds); }
    if (classIds.length) { taConds.push(`class_id IN (${placeholders(classIds)})`); taParams.push(...classIds); }
    if (userIds.length) { taConds.push(`teacher_id IN (${placeholders(userIds)})`); taParams.push(...userIds); }
    const [teaching] = taConds.length
      ? await conn.query(`SELECT * FROM teaching_assignments WHERE ${taConds.join(' OR ')} ORDER BY id FOR UPDATE`, taParams)
      : await conn.query('SELECT * FROM teaching_assignments WHERE 1=0');
    const taIds = teaching.map(r => Number(r.id));

    const [timetable] = taIds.length
      ? await conn.query(`SELECT * FROM timetable WHERE teaching_assignment_id IN (${placeholders(taIds)}) ORDER BY id FOR UPDATE`, taIds)
      : await conn.query('SELECT * FROM timetable WHERE 1=0');
    const timetableIds = timetable.map(r => Number(r.id));

    const asgConds = ["title LIKE '[UJI-%'"];
    const asgParams = [];
    if (classIds.length) { asgConds.push(`class_id IN (${placeholders(classIds)})`); asgParams.push(...classIds); }
    if (subjectIds.length) { asgConds.push(`subject_id IN (${placeholders(subjectIds)})`); asgParams.push(...subjectIds); }
    if (userIds.length) { asgConds.push(`teacher_id IN (${placeholders(userIds)})`); asgParams.push(...userIds); }
    const [assignments] = await conn.query(`SELECT * FROM assignments WHERE ${asgConds.join(' OR ')} ORDER BY id FOR UPDATE`, asgParams);
    const assignmentIds = assignments.map(r => Number(r.id));

    const subConds = [];
    const subParams = [];
    if (assignmentIds.length) { subConds.push(`assignment_id IN (${placeholders(assignmentIds)})`); subParams.push(...assignmentIds); }
    if (userIds.length) { subConds.push(`student_id IN (${placeholders(userIds)})`); subParams.push(...userIds); }
    const [submissions] = subConds.length
      ? await conn.query(`SELECT * FROM assignment_submissions WHERE ${subConds.join(' OR ')} ORDER BY id FOR UPDATE`, subParams)
      : await conn.query('SELECT * FROM assignment_submissions WHERE 1=0');
    const submissionIds = submissions.map(r => Number(r.id));

    const gradeConds = ["title LIKE '[UJI-%'"];
    const gradeParams = [];
    if (classIds.length) { gradeConds.push(`class_id IN (${placeholders(classIds)})`); gradeParams.push(...classIds); }
    if (subjectIds.length) { gradeConds.push(`subject_id IN (${placeholders(subjectIds)})`); gradeParams.push(...subjectIds); }
    if (userIds.length) { gradeConds.push(`student_id IN (${placeholders(userIds)})`); gradeParams.push(...userIds); }
    const [grades] = await conn.query(`SELECT * FROM grades WHERE ${gradeConds.join(' OR ')} ORDER BY id FOR UPDATE`, gradeParams);
    const gradeIds = grades.map(r => Number(r.id));

    const attConds = ["notes LIKE 'Uji %'"];
    const attParams = [];
    if (classIds.length) { attConds.push(`class_id IN (${placeholders(classIds)})`); attParams.push(...classIds); }
    if (subjectIds.length) { attConds.push(`subject_id IN (${placeholders(subjectIds)})`); attParams.push(...subjectIds); }
    if (userIds.length) { attConds.push(`teacher_id IN (${placeholders(userIds)})`); attParams.push(...userIds); }
    const [attSessions] = await conn.query(`SELECT * FROM attendance_sessions WHERE ${attConds.join(' OR ')} ORDER BY id FOR UPDATE`, attParams);
    const attSessionIds = attSessions.map(r => Number(r.id));

    const [attRecords] = attSessionIds.length
      ? await conn.query(`SELECT * FROM attendance_records WHERE session_id IN (${placeholders(attSessionIds)}) ORDER BY id FOR UPDATE`, attSessionIds)
      : await conn.query('SELECT * FROM attendance_records WHERE 1=0');
    const attRecordIds = attRecords.map(r => Number(r.id));

    const annConds = ["title LIKE '[UJI-%'"];
    const annParams = [];
    if (classIds.length) { annConds.push(`class_id IN (${placeholders(classIds)})`); annParams.push(...classIds); }
    if (userIds.length) { annConds.push(`created_by IN (${placeholders(userIds)})`); annParams.push(...userIds); }
    const [announcements] = await conn.query(`SELECT * FROM announcements WHERE ${annConds.join(' OR ')} ORDER BY id FOR UPDATE`, annParams);
    const annIds = announcements.map(r => Number(r.id));

    const [tokens] = userIds.length
      ? await conn.query(`SELECT * FROM password_reset_tokens WHERE user_id IN (${placeholders(userIds)}) ORDER BY id FOR UPDATE`, userIds)
      : await conn.query('SELECT * FROM password_reset_tokens WHERE 1=0');
    const tokenIds = tokens.map(r => Number(r.id));

    const [allSessions] = await conn.query('SELECT session_id, expires, data FROM user_sessions');
    const ujiSessions = allSessions.filter(row => {
      try {
        const parsed = JSON.parse(row.data);
        return String(parsed?.user?.identifier || '').startsWith('UJI-');
      } catch { return false; }
    });
    const ujiSessionIds = ujiSessions.map(r => r.session_id);

    const [referencedRows] = await conn.query('SELECT stored_file_name FROM assignment_submissions WHERE stored_file_name IS NOT NULL');
    const referenced = new Set(referencedRows.map(r => r.stored_file_name));
    const diskFiles = fs.existsSync(uploadDir)
      ? fs.readdirSync(uploadDir).filter(name => name !== '.gitkeep')
      : [];
    const preExistingOrphans = diskFiles.filter(name => !referenced.has(name));
    const submissionFiles = submissions.map(r => r.stored_file_name).filter(Boolean);
    const testFiles = [...new Set([...submissionFiles, ...preExistingOrphans])];
    const fileArchive = testFiles.map(name => {
      const full = path.join(uploadDir, name);
      if (!fs.existsSync(full)) return { name, missing: true };
      const buffer = fs.readFileSync(full);
      const stat = fs.statSync(full);
      return {
        name,
        bytes: buffer.length,
        sha256: crypto.createHash('sha256').update(buffer).digest('hex'),
        mtime: stat.mtime.toISOString(),
        reason: submissionFiles.includes(name) ? 'lampiran submission UJI' : 'orphan (tidak tercatat di DB)'
      };
    });

    const archive = {
      archivedAt: new Date().toISOString(),
      note: 'ARSIP LOKAL RAHASIA - berisi data uji yang dihapus dari DB. Jangan dibagikan.',
      deletedArtifacts: {
        users: ujiUsers,
        student_registry: registry,
        password_reset_tokens: tokens,
        user_sessions: ujiSessions.map(r => ({ session_id: r.session_id, expires: r.expires })),
        academic_years: years,
        classes,
        subjects,
        teaching_assignments: teaching,
        timetable,
        assignments,
        assignment_submissions: submissions,
        grades,
        attendance_sessions: attSessions,
        attendance_records: attRecords,
        announcements,
        files: fileArchive
      }
    };

    const counts = Object.fromEntries(Object.entries(archive.deletedArtifacts).map(([k, v]) => [k, v.length]));
    const archivePath = path.join(backupDir, `uji-artifacts-archive-${stamp}.json`);
    const logPath = path.join(backupDir, `cleanup-uji-artifacts-${stamp}.txt`);

    console.log('MODE=' + (APPLY ? 'APPLY' : 'DRY-RUN'));
    console.log('COUNTS=' + JSON.stringify(counts));
    console.log('FILES=' + JSON.stringify(fileArchive.map(f => ({ name: f.name, reason: f.reason, missing: f.missing || false }))));
    if (!APPLY) {
      await conn.rollback();
      return;
    }

    fs.writeFileSync(archivePath, JSON.stringify(archive, null, 2), 'utf8');

    const del = async (table, ids) => {
      if (!ids.length) return 0;
      const [result] = await conn.query(`DELETE FROM ${table} WHERE id IN (${placeholders(ids)})`, ids);
      return result.affectedRows;
    };
    const delSessions = async (ids) => {
      if (!ids.length) return 0;
      const [result] = await conn.query(`DELETE FROM user_sessions WHERE session_id IN (${placeholders(ids)})`, ids);
      return result.affectedRows;
    };

    const deleted = {};
    deleted.assignment_submissions = await del('assignment_submissions', submissionIds);
    deleted.grades = await del('grades', gradeIds);
    deleted.attendance_records = await del('attendance_records', attRecordIds);
    deleted.attendance_sessions = await del('attendance_sessions', attSessionIds);
    deleted.announcements = await del('announcements', annIds);
    deleted.assignments = await del('assignments', assignmentIds);
    deleted.timetable = await del('timetable', timetableIds);
    deleted.teaching_assignments = await del('teaching_assignments', taIds);
    deleted.classes = await del('classes', classIds);
    deleted.subjects = await del('subjects', subjectIds);
    deleted.student_registry = await del('student_registry', registryIds);
    deleted.user_sessions = await delSessions(ujiSessionIds);
    deleted.password_reset_tokens = await del('password_reset_tokens', tokenIds);
    deleted.users = await del('users', userIds);
    deleted.academic_years = await del('academic_years', yearIds);

    let removedFiles = 0;
    for (const file of fileArchive) {
      const full = path.join(uploadDir, file.name);
      if (fs.existsSync(full)) {
        fs.unlinkSync(full);
        removedFiles += 1;
      }
    }
    deleted.files = removedFiles;

    await conn.execute(
      `INSERT INTO audit_logs (actor_id, event_type, entity_type, entity_id, details)
       VALUES (NULL, 'maintenance.uji_artifacts_cleanup', 'maintenance', NULL, ?)`,
      [JSON.stringify({ archive: path.basename(archivePath), counts: deleted })]
    );

    await conn.commit();

    const lines = [];
    lines.push(`CLEANUP ARTEFAK UJI - ${new Date().toISOString()}`);
    lines.push(`MODE=APPLY`);
    lines.push(`BACKUP_DB=backups/sekolah_cerdas_sebelum_cleanup_*.sql (dibuat sebelum script ini)`);
    lines.push(`ARCHIVE=${archivePath}`);
    lines.push(`COUNTS=${JSON.stringify(deleted)}`);
    lines.push(`FILES=${JSON.stringify(fileArchive)}`);
    lines.push('');
    for (const [k, v] of Object.entries(deleted)) lines.push(`DELETED ${k}: ${v}`);
    fs.writeFileSync(logPath, lines.join('\n'), 'utf8');
    console.log('ARCHIVE=' + archivePath);
    console.log('LOG=' + logPath);
    console.log('DELETED=' + JSON.stringify(deleted));
  } catch (error) {
    try { await conn.rollback(); } catch {}
    throw error;
  } finally {
    conn.release();
  }
}

main()
  .catch(error => { console.error('CLEANUP_ERROR:', error.message); process.exitCode = 1; })
  .finally(async () => { await pool.end().catch(() => {}); });
