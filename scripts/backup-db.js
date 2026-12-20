import 'dotenv/config';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

// Backup database MySQL via mysqldump tanpa menampilkan password.
// Password dikirim lewat environment MYSQL_PWD ke proses anak, bukan argumen command line.
const dbName = process.env.DB_NAME || 'sekolah_cerdas';
const stamp = new Date().toISOString().replace(/[-:T]/g, '').slice(0, 14);
const dir = path.resolve('backups');
fs.mkdirSync(dir, { recursive: true });
const out = path.join(dir, `sekolah_cerdas_auto_${stamp}.sql`);

const args = [
  '--host', process.env.DB_HOST || '127.0.0.1',
  '--port', String(process.env.DB_PORT || '3306'),
  '--user', process.env.DB_USER || 'root',
  '--single-transaction',
  '--routines',
  '--triggers',
  '--databases', dbName
];

function resolveMysqldump() {
  if (process.env.MYSQLDUMP_PATH) return process.env.MYSQLDUMP_PATH;
  const probe = spawnSync('mysqldump', ['--version'], { encoding: 'utf8' });
  if (!probe.error && probe.status === 0) return 'mysqldump';
  const candidates = [
    'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
    'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
    'C:\\xampp\\mysql\\bin\\mysqldump.exe'
  ];
  return candidates.find(candidate => fs.existsSync(candidate)) || 'mysqldump';
}

const result = spawnSync(resolveMysqldump(), args, {
  env: { ...process.env, MYSQL_PWD: process.env.DB_PASSWORD || '' },
  encoding: 'buffer',
  maxBuffer: 256 * 1024 * 1024
});

if (result.error) {
  console.error('Backup gagal: mysqldump tidak ditemukan. Pastikan MySQL client ada di PATH.');
  process.exit(1);
}
if (result.status !== 0) {
  console.error('Backup gagal:', String(result.stderr || '').slice(0, 500));
  process.exit(1);
}

fs.writeFileSync(out, result.stdout);
console.log(`Backup database selesai: ${out} (${result.stdout.length} byte)`);

// Retensi opsional: hanya berjalan bila diminta eksplisit (--keep=N).
// Hanya menghapus file backup otomatis dengan pola nama yang dibuat skrip ini.
const keepArg = process.argv.find(arg => arg.startsWith('--keep='));
if (keepArg) {
  const keep = Math.max(1, Number(keepArg.split('=')[1]) || 14);
  const files = fs.readdirSync(dir)
    .filter(name => /^sekolah_cerdas_auto_\d{14}\.sql$/.test(name))
    .sort()
    .reverse();
  for (const name of files.slice(keep)) {
    fs.unlinkSync(path.join(dir, name));
    console.log('Hapus backup otomatis lama:', name);
  }
}
