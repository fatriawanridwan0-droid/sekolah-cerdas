import dotenv from 'dotenv';
import fs from 'node:fs/promises';
import mysql from 'mysql2/promise';

dotenv.config();
const dbName = process.env.DB_NAME || 'sekolah_cerdas';
if (!/^[A-Za-z0-9_]+$/.test(dbName)) throw new Error('DB_NAME hanya boleh berisi huruf, angka, dan underscore.');
const connection = await mysql.createConnection({
  host: process.env.DB_HOST || '127.0.0.1',
  port: Number(process.env.DB_PORT || 3306),
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  allowPublicKeyRetrieval: true,
  multipleStatements: true
});
try {
  await connection.query(`CREATE DATABASE IF NOT EXISTS \`${dbName}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`);
  await connection.changeUser({ database: dbName });
  const schema = await fs.readFile(new URL('../database/schema.sql', import.meta.url), 'utf8');
  await connection.query(schema);
  console.log(`Schema berhasil diinisialisasi pada database ${dbName}.`);
} finally {
  await connection.end();
}
