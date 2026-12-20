import { pool } from '../src/db/pool.js';

// Riwayat versi pengumpulan tugas: setiap siswa mengirim ulang, versi sebelumnya diarsipkan di sini.
const sql = `CREATE TABLE IF NOT EXISTS assignment_submission_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id BIGINT UNSIGNED NOT NULL,
  assignment_id BIGINT UNSIGNED NOT NULL,
  student_id BIGINT UNSIGNED NOT NULL,
  answer_text TEXT NULL,
  stored_file_name VARCHAR(255) NULL,
  original_file_name VARCHAR(255) NULL,
  submitted_at DATETIME NOT NULL,
  score DECIMAL(6,2) NULL,
  feedback TEXT NULL,
  graded_at DATETIME NULL,
  archived_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_version_submission (submission_id, id),
  INDEX idx_version_assignment_student (assignment_id, student_id),
  CONSTRAINT fk_version_submission FOREIGN KEY (submission_id) REFERENCES assignment_submissions(id) ON DELETE CASCADE,
  CONSTRAINT fk_version_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
  CONSTRAINT fk_version_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`;

try {
  await pool.query(sql);
  console.log('Tabel assignment_submission_versions siap digunakan.');
} finally {
  await pool.end();
}
