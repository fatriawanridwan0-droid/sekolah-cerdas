import bcrypt from 'bcryptjs';
import dotenv from 'dotenv';
import mysql from 'mysql2/promise';

// Uji kenaikan kelas/rollover Laravel pada tahun ajaran UJI di database salinan.
dotenv.config({ path: 'D:/sekolah-cerdas/.env', quiet: true });
const env = process.env;
const BASE = process.env.LARAVEL_BASE || 'http://127.0.0.1:8081';
const results = [];
const record = (name, ok, detail = '') => results.push({ name, ok, detail });

const db = await mysql.createConnection({
  host: env.DB_HOST || '127.0.0.1', port: Number(env.DB_PORT || 3306), user: env.DB_USER || 'root',
  password: env.DB_PASSWORD || '', database: 'sekolah_cerdas_laravel', allowPublicKeyRetrieval: true, dateStrings: true,
});
const dbAll = async (sql, params = []) => (await db.query(sql, params))[0];
const dbOne = async (sql, params = []) => (await dbAll(sql, params))[0] || null;

const jar = new Map();
const cookieHeader = () => [...jar.entries()].map(([k, v]) => `${k}=${v}`).join('; ');
async function raw(p, { method = 'GET', form = null } = {}) {
  const headers = {};
  if (jar.size) headers.cookie = cookieHeader();
  let body;
  if (form) { body = new URLSearchParams(form); headers['content-type'] = 'application/x-www-form-urlencoded'; }
  const res = await fetch(BASE + p, { method, headers, body, redirect: 'manual' });
  if (typeof res.headers.getSetCookie === 'function') {
    for (const rawCookie of res.headers.getSetCookie()) {
      const pair = rawCookie.split(';')[0];
      const i = pair.indexOf('=');
      jar.set(pair.slice(0, i).trim(), pair.slice(i + 1).trim());
    }
  }
  return { status: res.status, location: res.headers.get('location') || '', text: await res.text() };
}
async function follow(p) {
  let current = p;
  for (let i = 0; i < 8; i += 1) {
    const res = await raw(current);
    if ([301, 302, 303, 307, 308].includes(res.status) && res.location) {
      const parsed = new URL(res.location, BASE);
      current = parsed.pathname + parsed.search;
      continue;
    }
    return res;
  }
  return { status: 0, text: '' };
}
const token = html => (String(html).match(/name="_token" value="([^"]+)"/) || [])[1] || '';

const loginPage = await follow('/login');
const login = await raw('/login', { method: 'POST', form: { _token: token(loginPage.text), identifier: 'ADMIN001', password: env.SEED_ADMIN_PASSWORD } });
record('Login admin untuk uji kenaikan kelas', login.status === 302, `HTTP ${login.status}`);

const page = await follow('/admin/promotion');
record('Halaman kenaikan kelas tampil', page.status === 200 && page.text.includes('Kenaikan Kelas') && page.text.includes('rollover'), `HTTP ${page.status}`);
const csrf = token(page.text);

const rid = Date.now().toString(36).toUpperCase().slice(-5);
const yearA = `UJI-PA-${rid}`;
const yearB = `UJI-PB-${rid}`;
await raw('/admin/academic-years', { method: 'POST', form: { _token: csrf, name: yearA, starts_on: '2030-07-01', ends_on: '2031-06-30' } });
await raw('/admin/academic-years', { method: 'POST', form: { _token: csrf, name: yearB, starts_on: '2031-07-01', ends_on: '2032-06-30' } });
const ya = await dbOne('SELECT id FROM academic_years WHERE name=?', [yearA]);
const yb = await dbOne('SELECT id FROM academic_years WHERE name=?', [yearB]);
record('Tahun ajaran uji dibuat', Boolean(ya) && Boolean(yb), `asal=${ya?.id} tujuan=${yb?.id}`);

const sd = await dbOne("SELECT id FROM levels WHERE code='SD'");
await raw('/admin/classes', { method: 'POST', form: { _token: csrf, level_id: sd.id, academic_year_id: ya.id, grade_number: 5, section: 'Z' } });
const sourceClass = await dbOne('SELECT id FROM classes WHERE academic_year_id=? AND section=?', [ya.id, 'Z']);
record('Kelas asal uji dibuat', Boolean(sourceClass), `id=${sourceClass?.id}`);

const rollover = await raw('/admin/promotion/rollover', { method: 'POST', form: { _token: csrf, source_year_id: ya.id, target_year_id: yb.id } });
const targetClass = await dbOne('SELECT id FROM classes WHERE academic_year_id=? AND grade_number=6 AND section=?', [yb.id, 'Z']);
record('Rollover membuat kelas tujuan', rollover.status === 302 && Boolean(targetClass), `HTTP ${rollover.status} id=${targetClass?.id}`);

const hash = await bcrypt.hash('TidakDipakai!123', 10);
const studentIds = [];
for (let i = 1; i <= 3; i += 1) {
  const [r] = await db.query(`INSERT INTO users (identifier, full_name, email, password_hash, role, class_id, is_active, must_change_password)
    VALUES (?, ?, ?, ?, 'student', ?, 1, 0)`,
    [`UJI-PROMO-${rid}-${i}`, `Siswa Promo ${i}`, `promo.${rid}.${i}@demo.sekolah.local`, hash, sourceClass.id]);
  studentIds.push(r.insertId);
}
await db.query('INSERT INTO student_registry (student_number, full_name, class_id, email, is_claimed, claimed_user_id) VALUES (?, ?, ?, ?, 1, ?)',
  [`UJI-PR-${rid}`, 'Registry Promo', sourceClass.id, `reg.${rid}@demo.sekolah.local`, studentIds[0]]);
await db.query('INSERT INTO student_registry (student_number, full_name, class_id, email, is_claimed, claimed_user_id) VALUES (?, ?, ?, ?, 0, NULL)',
  [`UJI-PR2-${rid}`, 'Registry Belum Aktivasi', sourceClass.id, `reg2.${rid}@demo.sekolah.local`]);

const promoPage = await follow(`/admin/promotion?source_year_id=${ya.id}&target_year_id=${yb.id}`);
const promoPost = await raw('/admin/promotion', { method: 'POST', form: {
  _token: token(promoPage.text), source_year_id: ya.id, target_year_id: yb.id,
  [`target[${sourceClass.id}]`]: targetClass.id,
  [`retain[${sourceClass.id}][]`]: studentIds[1],
} });
const moved1 = await dbOne('SELECT class_id FROM users WHERE id=?', [studentIds[0]]);
const retained = await dbOne('SELECT class_id FROM users WHERE id=?', [studentIds[1]]);
const moved3 = await dbOne('SELECT class_id FROM users WHERE id=?', [studentIds[2]]);
const regClaimed = await dbOne('SELECT class_id FROM student_registry WHERE claimed_user_id=?', [studentIds[0]]);
const regUnclaimed = await dbOne('SELECT class_id FROM student_registry WHERE student_number=?', [`UJI-PR2-${rid}`]);
const auditRow = await dbOne("SELECT details FROM audit_logs WHERE event_type='admin.students_promoted' ORDER BY id DESC LIMIT 1");
const auditDetails = auditRow ? (typeof auditRow.details === 'string' ? auditRow.details : JSON.stringify(auditRow.details)) : '';
record('Kenaikan kelas memindahkan siswa, mengecualikan tinggal kelas',
  promoPost.status === 302
    && Number(moved1.class_id) === Number(targetClass.id)
    && Number(retained.class_id) === Number(sourceClass.id)
    && Number(moved3.class_id) === Number(targetClass.id),
  `HTTP ${promoPost.status} pindah=${moved1.class_id}/${moved3.class_id} tinggal=${retained.class_id} target=${targetClass.id}`);
record('Daftar induk ikut pindah (aktivasi & belum)',
  Number(regClaimed.class_id) === Number(targetClass.id) && Number(regUnclaimed.class_id) === Number(targetClass.id),
  `claimed=${regClaimed.class_id} unclaimed=${regUnclaimed.class_id}`);
record('Audit kenaikan kelas tercatat', auditDetails.includes('moved'), `details=${auditDetails.slice(0, 120)}`);

await db.end();
const pass = results.filter(r => r.ok).length;
for (const r of results) console.log(`${r.ok ? 'PASS' : 'FAIL'} | ${r.name} | ${r.detail}`);
console.log(`RESULT total=${results.length} pass=${pass} fail=${results.length - pass}`);
process.exitCode = pass === results.length ? 0 : 1;
