<?php

use Illuminate\Support\Facades\DB;

// Inventaris akun pengguna (read-only) -> Excel .xlsx
// Tidak pernah mengekspor password/hash/token/session.
require __DIR__ . '/../laravel/vendor/autoload.php';
$app = require __DIR__ . '/../laravel/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

class SimpleXlsx
{
    private array $sheets = [];

    public function addSheet(string $name, array $rows): void
    {
        $this->sheets[$name] = $rows;
    }

    private function esc(string $value): string
    {
        $clean = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value);
        return htmlspecialchars($clean ?? $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function col(int $index): string
    {
        $name = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod).$name;
            $index = (int) (($index - $mod) / 26);
        }
        return $name;
    }

    private function sheetXml(array $rows): string
    {
        $widths = [];
        foreach ($rows as $row) {
            $i = 0;
            foreach (array_values($row) as $value) {
                $widths[$i] = min(60, max($widths[$i] ?? 10, mb_strlen((string) ($value ?? '')) + 2));
                $i++;
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        if ($widths) {
            $xml .= '<cols>';
            foreach ($widths as $i => $width) {
                $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$width.'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }
        $xml .= '<sheetData>';
        foreach ($rows as $r => $row) {
            $xml .= '<row r="'.($r + 1).'">';
            foreach (array_values($row) as $c => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $ref = $this->col($c).($r + 1);
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$ref.'"><v>'.$value.'</v></c>';
                } else {
                    $style = $r === 0 ? ' s="1"' : '';
                    $xml .= '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$this->esc((string) $value).'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        return $xml.'</sheetData></worksheet>';
    }

    public function save(string $path): void
    {
        if (is_file($path)) {
            unlink($path);
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Gagal membuat file xlsx.');
        }
        $names = array_keys($this->sheets);
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($names as $i => $name) {
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $zip->addFromString('[Content_Types].xml', $contentTypes.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($names as $i => $name) {
            $workbook .= '<sheet name="'.$this->esc($name).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }
        $zip->addFromString('xl/workbook.xml', $workbook.'</sheets></workbook>');
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($names as $i => $name) {
            $rels .= '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>';
        }
        $rels .= '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>');
        foreach ($names as $i => $name) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $this->sheetXml($this->sheets[$name]));
        }
        $zip->close();
    }
}

$stamp = now()->format('Ymd-His');
$outDir = base_path('../laporan');
if (! is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}
$outPath = $outDir.DIRECTORY_SEPARATOR."INVENTARIS_AKUN_SEKOLAH_CERDAS_{$stamp}.xlsx";

// ---------- Sumber data (tanpa password/hash/token) ----------
$users = DB::table('users as u')
    ->leftJoin('classes as c', 'c.id', '=', 'u.class_id')
    ->leftJoin('levels as l', 'l.id', '=', 'c.level_id')
    ->leftJoin('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
    ->leftJoin('users as cb', 'cb.id', '=', 'u.created_by')
    ->select('u.id', 'u.identifier', 'u.full_name', 'u.email', 'u.role', 'u.is_active', 'u.must_change_password',
        'u.last_login_at', 'u.created_by', 'cb.full_name as created_by_name', 'u.class_id', 'c.name as class_name',
        'l.code as level_code', 'ay.name as year_name', 'u.created_at', 'u.updated_at')
    ->orderBy('u.id')->get();

$registryByUser = DB::table('student_registry')->whereNotNull('claimed_user_id')->get()->keyBy('claimed_user_id');
$registryByNumber = DB::table('student_registry')->get()->keyBy('student_number');
$teaching = DB::table('teaching_assignments as ta')
    ->join('classes as c', 'c.id', '=', 'ta.class_id')
    ->join('subjects as s', 's.id', '=', 'ta.subject_id')
    ->select('ta.teacher_id', 'c.name as class_name', 's.name as subject_name')
    ->orderBy('ta.teacher_id')->get()->groupBy('teacher_id');
$homeroom = DB::table('classes')->whereNotNull('homeroom_teacher_id')
    ->select('homeroom_teacher_id', 'name')->orderBy('name')->get()->groupBy('homeroom_teacher_id');

$category = ['admin' => 'Admin', 'teacher' => 'Guru', 'student' => 'Siswa'];
$accounts = [];
$issuesSummary = [];
$addIssue = function (string $type) use (&$issuesSummary) {
    $issuesSummary[$type] = ($issuesSummary[$type] ?? 0) + 1;
};

foreach ($users as $u) {
    $registry = $registryByUser->get($u->id);
    if (! $registry) {
        $candidate = $registryByNumber->get($u->identifier);
        if ($candidate && (! $candidate->claimed_user_id || (int) $candidate->claimed_user_id === (int) $u->id)) {
            $registry = $candidate;
        }
    }
    $teach = $teaching->get($u->id, collect());
    $wali = $homeroom->get($u->id, collect());
    $issues = [];
    $issue = function (string $text, string $type) use (&$issues, $addIssue) {
        $issues[] = $text;
        $addIssue($type);
    };
    if (! $u->email) {
        $issue('Email kosong', 'Email kosong');
    } elseif (! filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
        $issue('Email tidak valid', 'Email tidak valid');
    }
    if ($u->role === 'student' && ! $u->class_id) {
        $issue('Siswa tanpa kelas', 'Siswa tanpa kelas');
    }
    if ($u->role !== 'student' && $u->class_id) {
        $issue('Non-siswa punya class_id', 'Non-siswa punya class_id');
    }
    if ($u->role === 'student' && ! $registry) {
        $issue('Siswa tanpa data daftar induk', 'Siswa tanpa data daftar induk');
    }
    if ($u->role === 'teacher' && $teach->isEmpty()) {
        $issue('Guru tanpa penugasan mengajar', 'Guru tanpa penugasan mengajar');
    }
    if (! $u->created_by) {
        $issue('Tanpa pembuat akun (created_by)', 'Tanpa pembuat akun');
    }
    if (! isset($category[$u->role])) {
        $issue('Role tidak dikenal', 'Role tidak dikenal');
    }

    $accounts[] = [
        'user_id' => (int) $u->id,
        'identifier' => $u->identifier,
        'username' => '-',
        'full_name' => $u->full_name,
        'email' => $u->email ?? '',
        'phone' => '-',
        'role' => $u->role,
        'category' => $category[$u->role] ?? 'Lainnya',
        'status' => $u->is_active ? 'Aktif' : 'Nonaktif',
        'class_id' => $u->class_id ?? '',
        'class_name' => $u->class_name ?? '',
        'level' => $u->level_code ?? '',
        'year' => $u->year_name ?? '',
        'must_change' => $u->must_change_password ? 'Ya' : 'Tidak',
        'last_login' => $u->last_login_at ?? '',
        'created_by' => $u->created_by ?? '',
        'created_by_name' => $u->created_by_name ?? '',
        'created_at' => $u->created_at,
        'updated_at' => $u->updated_at,
        'kandidat_role' => match ($u->role) {
            'admin' => 'super_admin atau admin_sekolah (perlu keputusan)',
            'teacher' => 'guru',
            'student' => 'siswa',
            default => 'perlu pemeriksaan',
        },
        'kandidat_profesi' => match ($u->role) {
            'admin' => 'administrator_sistem',
            'teacher' => $wali->isEmpty() ? 'guru' : 'guru; wali_kelas',
            'student' => 'siswa',
            default => 'perlu pemeriksaan',
        },
        'issues' => implode('; ', $issues),
        'registry_number' => $registry->student_number ?? '',
        'registry_email' => $registry->email ?? '',
        'registry_class' => $registry->class_id ?? '',
        'registry_status' => $registry ? ($registry->is_claimed ? 'Sudah aktivasi' : 'Belum aktivasi') : 'Tanpa daftar induk',
        'teaching_count' => $teach->count(),
        'teaching_list' => $teach->map(fn ($t) => $t->class_name.' '.$t->subject_name)->implode('; '),
        'homeroom_list' => $wali->pluck('name')->implode('; '),
        'issue_count' => count($issues),
    ];
}

// ---------- Sheet ----------
$rowsAll = array_map(fn ($a) => [$a['user_id'], $a['identifier'], $a['username'], $a['full_name'], $a['email'], $a['phone'],
    $a['role'], $a['category'], $a['status'], $a['class_id'], $a['class_name'], $a['level'], $a['year'], $a['must_change'],
    $a['last_login'], $a['created_by'], $a['created_by_name'], $a['created_at'], $a['updated_at'],
    $a['kandidat_role'], $a['kandidat_profesi'], $a['issues']], $accounts);

$sheetAll = array_merge([['User ID', 'Nomor Induk / Login', 'Username', 'Nama Lengkap', 'Email', 'Telepon', 'Role Lama', 'Kategori Akun',
    'Status Akun', 'Class ID', 'Nama Kelas', 'Jenjang', 'Tahun Ajaran', 'Wajib Ganti Password', 'Terakhir Login', 'Created By (ID)',
    'Created By (Nama)', 'Dibuat', 'Diperbarui', 'Kandidat Role Baru (rekomendasi)', 'Kandidat Profesi (rekomendasi)', 'Potensi Masalah']], $rowsAll);

$byRole = fn (string $role) => array_values(array_filter($accounts, fn ($a) => $a['role'] === $role));

$adminSheet = [['User ID', 'Nomor Induk', 'Nama Lengkap', 'Email', 'Status', 'Terakhir Login', 'Kandidat Role Baru', 'Catatan']];
foreach ($byRole('admin') as $a) {
    $adminSheet[] = [$a['user_id'], $a['identifier'], $a['full_name'], $a['email'], $a['status'], $a['last_login'], $a['kandidat_role'],
        'Hanya satu yang menjadi Super Admin; sisanya Admin Sekolah'];
}

$guruSheet = [['User ID', 'Nomor Induk', 'Nama Lengkap', 'Email', 'Status', 'Jumlah Penugasan', 'Penugasan (kelas mapel)', 'Kelas Wali', 'Kandidat Profesi']];
foreach ($byRole('teacher') as $a) {
    $guruSheet[] = [$a['user_id'], $a['identifier'], $a['full_name'], $a['email'], $a['status'], $a['teaching_count'],
        $a['teaching_list'], $a['homeroom_list'], $a['kandidat_profesi']];
}

$siswaSheet = [['User ID', 'Nomor Induk', 'Nama Lengkap', 'Email', 'Status', 'Kelas', 'Jenjang', 'Tahun Ajaran', 'NIS Daftar Induk', 'Email Daftar Induk', 'Status Aktivasi']];
foreach ($byRole('student') as $a) {
    $siswaSheet[] = [$a['user_id'], $a['identifier'], $a['full_name'], $a['email'], $a['status'], $a['class_name'], $a['level'],
        $a['year'], $a['registry_number'], $a['registry_email'], $a['registry_status']];
}

$relSheet = [['User ID', 'Nomor Induk', 'Role Lama', 'Kelas Akun', 'NIS Daftar Induk', 'Class ID Daftar Induk', 'Jumlah Penugasan Mengajar',
    'Penugasan Mengajar', 'Kelas Wali', 'Created By', 'Nama Pembuat', 'Jumlah Potensi Masalah']];
foreach ($accounts as $a) {
    $relSheet[] = [$a['user_id'], $a['identifier'], $a['role'], $a['class_name'], $a['registry_number'], $a['registry_class'],
        $a['teaching_count'], $a['teaching_list'], $a['homeroom_list'], $a['created_by'], $a['created_by_name'], $a['issue_count']];
}

$countRole = fn (string $role) => count($byRole($role));
$active = count(array_filter($accounts, fn ($a) => $a['status'] === 'Aktif'));
$unclaimed = DB::table('student_registry')->where('is_claimed', 0)->count();
$claimedMissing = DB::table('student_registry as sr')->leftJoin('users as u', 'u.id', '=', 'sr.claimed_user_id')
    ->whereNotNull('sr.claimed_user_id')->whereNull('u.id')->count();
$dupEmail = DB::table('users')->whereNotNull('email')->groupBy('email')->havingRaw('COUNT(*) > 1')->get()->count();

$summary = [
    ['Kategori', 'Jumlah', 'Keterangan'],
    ['Total akun', count($accounts), 'Seluruh baris tabel users'],
    ['Admin', $countRole('admin'), 'Kandidat Super Admin/Admin Sekolah'],
    ['Guru', $countRole('teacher'), 'Kandidat pegawai profesi guru'],
    ['Siswa', $countRole('student'), 'Kandidat akun siswa'],
    ['Akun aktif', $active, 'is_active = 1'],
    ['Akun nonaktif', count($accounts) - $active, 'is_active = 0'],
    ['Wajib ganti password', count(array_filter($accounts, fn ($a) => $a['must_change'] === 'Ya')), 'must_change_password = 1'],
    ['Belum pernah login', count(array_filter($accounts, fn ($a) => $a['last_login'] === '')), 'last_login_at kosong'],
    ['Siswa dengan daftar induk', count(array_filter($accounts, fn ($a) => $a['role'] === 'student' && $a['registry_number'] !== '')), 'student_registry cocok'],
    ['Daftar induk belum aktivasi', $unclaimed, 'is_claimed = 0 (bukan akun)'],
    ['Daftar induk menunjuk akun hilang', $claimedMissing, 'claimed_user_id tidak ada di users'],
    ['Email duplikat', $dupEmail, 'seharusnya 0 setelah unique index'],
    ['Akun dengan potensi masalah', count(array_filter($accounts, fn ($a) => $a['issues'] !== '')), 'Lihat sheet Potensi_Masalah'],
];
foreach ($issuesSummary as $type => $count) {
    $summary[] = ['Masalah: '.$type, $count, 'Akun terdampak'];
}

$issueSheet = [['Tipe Masalah', 'Jumlah', 'Tindakan']];
foreach ($issuesSummary as $type => $count) {
    $issueSheet[] = [$type, $count, 'Perlu diverifikasi sebelum pemetaan role'];
}
$issueSheet[] = ['Daftar induk belum aktivasi', $unclaimed, 'Bukan akun; bisa diaktivasi siswa'];
$issueSheet[] = ['Daftar induk menunjuk akun hilang', $claimedMissing, 'Periksa relasi claimed_user_id'];
$issueSheet[] = ['Email duplikat', $dupEmail, $dupEmail ? 'Periksa akun terkait' : 'Tidak ada'];

$kamus = [['Nama Kolom', 'Sumber', 'Arti', 'Keterangan']];
foreach ([
    ['User ID', 'users.id', 'Kunci utama akun', 'Angka unik'],
    ['Nomor Induk / Login', 'users.identifier', 'Nomor induk/NIP/NIS untuk login', 'Unik'],
    ['Username', '-', 'Nama pengguna', 'Tidak tersedia di skema; login memakai identifier'],
    ['Nama Lengkap', 'users.full_name', 'Nama pengguna', ''],
    ['Email', 'users.email', 'Email akun', 'Unik bila terisi; bisa kosong'],
    ['Telepon', '-', 'Nomor telepon', 'Tidak tersedia di skema'],
    ['Role Lama', 'users.role', 'Role enum lama', 'admin/teacher/student'],
    ['Kategori Akun', 'turunan role', 'Kelompok akun', 'Admin/Guru/Siswa'],
    ['Status Akun', 'users.is_active', 'Aktif atau nonaktif', ''],
    ['Class ID', 'users.class_id', 'Kelas siswa', 'Khusus siswa'],
    ['Nama Kelas', 'classes.name', 'Nama rombel', ''],
    ['Jenjang', 'levels.code', 'SD/SMP/SMA', 'Target: PAUD/TK/SMK menyusul'],
    ['Tahun Ajaran', 'academic_years.name', 'Tahun kelas', ''],
    ['Wajib Ganti Password', 'users.must_change_password', 'Harus ganti saat login', ''],
    ['Terakhir Login', 'users.last_login_at', 'Waktu login terakhir', 'Kosong = belum pernah'],
    ['Created By', 'users.created_by', 'Akun pembuat', 'Bisa kosong'],
    ['Dibuat/Diperbarui', 'users.created_at/updated_at', 'Waktu data', ''],
    ['Kandidat Role Baru', 'rekomendasi', 'Usulan role FASE 3', 'Bukan perubahan data'],
    ['Kandidat Profesi', 'rekomendasi', 'Usulan profesi FASE 3', 'Bukan perubahan data'],
    ['Potensi Masalah', 'analisis', 'Hal yang perlu diperiksa', ''],
    ['NIS Daftar Induk', 'student_registry.student_number', 'NIS di daftar induk', ''],
    ['Email Daftar Induk', 'student_registry.email', 'Email di daftar induk', ''],
    ['Status Aktivasi', 'student_registry.is_claimed', 'Sudah/belum aktivasi', ''],
    ['Class ID Daftar Induk', 'student_registry.class_id', 'Kelas di daftar induk', ''],
    ['Jumlah Penugasan Mengajar', 'teaching_assignments', 'Banyak penugasan', ''],
    ['Penugasan Mengajar', 'teaching_assignments + classes + subjects', 'Daftar kelas mapel', 'Digabung dalam satu sel'],
    ['Kelas Wali', 'classes.homeroom_teacher_id', 'Kelas binaan', ''],
] as $row) {
    $kamus[] = $row;
}

$xlsx = new SimpleXlsx();
$xlsx->addSheet('Ringkasan', $summary);
$xlsx->addSheet('Semua_Akun', $sheetAll);
$xlsx->addSheet('Admin', $adminSheet);
$xlsx->addSheet('Guru', $guruSheet);
$xlsx->addSheet('Siswa', $siswaSheet);
$xlsx->addSheet('Relasi_Akun', $relSheet);
$xlsx->addSheet('Potensi_Masalah', $issueSheet);
$xlsx->addSheet('Kamus_Data', $kamus);
$xlsx->save($outPath);

// ---------- Validasi ----------
$dbTotal = (int) DB::table('users')->count();
$uniqueIds = count(array_unique(array_map(fn ($a) => $a['user_id'], $accounts)));
$dbRoleCounts = DB::table('users')->groupBy('role')->select('role', DB::raw('COUNT(*) as c'))->pluck('c', 'role')->map(fn ($v) => (int) $v)->all();
$exportRoleCounts = ['admin' => $countRole('admin'), 'teacher' => $countRole('teacher'), 'student' => $countRole('student')];
echo "FILE={$outPath}\n";
echo 'UKURAN='.filesize($outPath)." byte\n";
echo "TOTAL_DB={$dbTotal} BARIS_EKSPOR=".count($accounts)." USER_ID_UNIK={$uniqueIds}\n";
echo 'ROLE_DB='.json_encode($dbRoleCounts).' ROLE_EKSPOR='.json_encode($exportRoleCounts)."\n";
echo 'RELASI_BARIS='.count($relSheet)."\n";
$valid = $dbTotal === count($accounts) && $uniqueIds === $dbTotal && $dbRoleCounts == $exportRoleCounts;
echo 'VALIDASI='.($valid ? 'LULUS' : 'GAGAL')."\n";
