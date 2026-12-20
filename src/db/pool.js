import 'dotenv/config';
import mysql from 'mysql2/promise';

const dbHost = process.env.DB_HOST || '127.0.0.1';
const isLoopbackHost = ['127.0.0.1', 'localhost', '::1'].includes(dbHost.toLowerCase());

export const pool = mysql.createPool({
  host: dbHost,
  port: Number(process.env.DB_PORT || 3306),
  database: process.env.DB_NAME || 'sekolah_cerdas',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  waitForConnections: true,
  connectionLimit: Number(process.env.DB_CONNECTION_LIMIT || 10),
  queueLimit: 0,
  timezone: '+07:00',
  dateStrings: true,
  charset: 'utf8mb4',
  // MySQL 8 caching_sha2_password memerlukan RSA key retrieval pada koneksi non-TLS.
  // Dibatasi hanya untuk host loopback lokal; host remote harus memakai TLS.
  allowPublicKeyRetrieval: isLoopbackHost
});

export async function query(sql, params = []) {
  const [rows] = await pool.execute(sql, params);
  return rows;
}
