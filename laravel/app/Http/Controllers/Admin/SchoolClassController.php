<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolClassController extends Controller
{
    private const LEVEL_GRADES = [
        'SD' => [1, 6],
        'SMP' => [7, 9],
        'SMA' => [10, 12],
    ];

    public function index(Request $request)
    {
        $levels = DB::table('levels')->orderBy('id')->get();
        $years = DB::table('academic_years')->orderByDesc('starts_on')->get();

        // @e30: hanya user dengan profesi "guru" (bukan semua role teacher)
        $teachers = DB::table('users as u')
            ->join('user_professions as up', 'up.user_id', '=', 'u.id')
            ->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('u.is_active', 1)
            ->where('up.is_active', 1)
            ->where(function ($q) {
                $q->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']);
            })
            ->select('u.id', 'u.identifier', 'u.full_name')
            ->distinct()
            ->orderBy('u.full_name')
            ->get();

        $gradeQuery = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->selectSub(function ($query) {
                $query->from('class_teacher_access as cta')
                    ->join('users as u', 'u.id', '=', 'cta.teacher_id')
                    ->whereColumn('cta.class_id', 'c.id')
                    ->where('cta.access_type', 'homeroom')
                    ->where('cta.status', 'accepted')
                    ->selectRaw("GROUP_CONCAT(u.full_name ORDER BY u.full_name SEPARATOR ', ')");
            }, 'homeroom_teachers')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section');

        // Template kelas unik per jenjang/tingkat/rombel untuk multi-select @e31/@e32
        $classTemplates = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->select('c.grade_number', 'c.section', 'c.name', 'l.id as level_id', 'l.code as level_code')
            ->distinct()
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')
            ->get();

        $showAll = $request->boolean('all');
        $classes = $showAll ? (clone $gradeQuery)->get() : (clone $gradeQuery)->paginate(10)->withQueryString();

        return view('admin.classes.index', compact('levels', 'years', 'teachers', 'classes', 'classTemplates', 'showAll'));
    }

    /** @e30: pencarian wali kelas minimal 3 huruf, hanya profesi guru. */
    public function teacherSearch(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json(['items' => [], 'message' => 'Ketik minimal 3 huruf.']);
        }
        $like = '%' . $q . '%';
        $items = DB::table('users as u')
            ->join('user_professions as up', 'up.user_id', '=', 'u.id')
            ->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('u.is_active', 1)
            ->where('up.is_active', 1)
            ->where(function ($query) {
                $query->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']);
            })
            ->where(function ($query) use ($like) {
                $query->where('u.full_name', 'like', $like)->orWhere('u.identifier', 'like', $like);
            })
            ->select('u.id', 'u.identifier', 'u.full_name')
            ->distinct()
            ->orderBy('u.full_name')
            ->limit(30)
            ->get();

        return response()->json(['items' => $items]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'level_id' => ['nullable', 'integer', 'min:1'],
            'academic_year_id' => ['nullable', 'integer', 'min:1'],
            'academic_year_ids' => ['nullable', 'array'],
            'academic_year_ids.*' => ['integer', 'min:1'],
            'class_options' => ['nullable', 'array'],
            'class_options.*' => ['string', 'max:30'],
            'grade_number' => ['nullable', 'integer', 'min:1', 'max:12'],
            'section' => ['nullable', 'string', 'max:12'],
            'homeroom_teacher_ids' => ['nullable', 'array'],
            'homeroom_teacher_ids.*' => ['integer', 'min:1', 'distinct'],
        ]);

        $yearIds = array_values(array_unique(array_map('intval', array_merge(
            (array) ($data['academic_year_ids'] ?? []),
            $data['academic_year_id'] ? [$data['academic_year_id']] : []
        ))));
        abort_if(! $yearIds, 422, 'Pilih minimal satu tahun ajaran.');

        // Bentuk pasangan (grade_number, section) dari multi-select kelas atau input lama
        $pairs = [];
        foreach ((array) ($data['class_options'] ?? []) as $opt) {
            $parts = explode('|', (string) $opt);
            if (count($parts) === 2 && ctype_digit($parts[0]) && trim($parts[1]) !== '') {
                $pairs[] = [(int) $parts[0], mb_strtoupper(trim($parts[1]))];
            }
        }
        if (! $pairs && ! empty($data['grade_number']) && ! empty($data['section'])) {
            $pairs[] = [(int) $data['grade_number'], mb_strtoupper($data['section'])];
        }
        abort_if(! $pairs, 422, 'Pilih minimal satu kelas/rombel.');

        $teacherIds = array_values(array_unique(array_map('intval', $data['homeroom_teacher_ids'] ?? [])));
        if ($teacherIds) {
            $validTeachers = DB::table('users as u')
                ->join('user_professions as up', 'up.user_id', '=', 'u.id')
                ->join('professions as p', 'p.id', '=', 'up.profession_id')
                ->whereIn('u.id', $teacherIds)
                ->where('u.is_active', 1)->where('up.is_active', 1)
                ->where(function ($q) { $q->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']); })
                ->distinct()->pluck('u.id')->map(fn ($v) => (int) $v)->all();
            if (count($validTeachers) !== count($teacherIds)) {
                return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Semua wali kelas harus merupakan guru aktif.']);
            }
        }

        $years = DB::table('academic_years')->whereIn('id', $yearIds)->get()->keyBy('id');
        abort_if($years->isEmpty(), 422, 'Tahun ajaran tidak ditemukan.');
        $levels = DB::table('levels')->get()->keyBy('code');

        $created = 0;
        $skipped = 0;
        foreach ($yearIds as $yearId) {
            foreach ($pairs as [$grade, $section]) {
                $level = $data['level_id']
                    ? $levels->first(fn ($l) => (int) $l->id === (int) $data['level_id'])
                    : $levels->first(function ($l) use ($grade) {
                        $range = self::LEVEL_GRADES[$l->code] ?? null;
                        return $range && $grade >= $range[0] && $grade <= $range[1];
                    });
                if (! $level) {
                    $skipped++;
                    continue;
                }
                $range = self::LEVEL_GRADES[$level->code] ?? null;
                if ($range && ($grade < $range[0] || $grade > $range[1])) {
                    $skipped++;
                    continue;
                }
                $name = $grade . $section;
                try {
                    $exists = DB::table('classes')->where('level_id', $level->id)
                        ->where('academic_year_id', $yearId)->where('name', $name)->exists();
                    if ($exists) { $skipped++; continue; }
                    DB::transaction(function () use ($level, $yearId, $grade, $section, $name, $teacherIds, $request) {
                        $classId = DB::table('classes')->insertGetId([
                            'level_id' => $level->id, 'academic_year_id' => $yearId,
                            'grade_number' => $grade, 'section' => $section, 'name' => $name,
                            'homeroom_teacher_id' => $teacherIds[0] ?? null,
                        ]);
                        foreach ($teacherIds as $teacherId) {
                            DB::table('class_teacher_access')->insertOrIgnore([
                                'class_id' => $classId, 'teacher_id' => $teacherId,
                                'invited_by' => $request->user()->id,
                                'access_type' => 'homeroom', 'status' => 'accepted',
                                'accepted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    });
                    $created++;
                } catch (QueryException $e) {
                    if ($e->getCode() === '23000') { $skipped++; continue; }
                    throw $e;
                }
            }
        }

        Audit::log($request, 'admin.class_created', 'class', null, [
            'created' => $created, 'skipped' => $skipped, 'years' => $yearIds,
        ]);
        return redirect('/admin/classes')->with('flash', [
            'type' => $created ? 'success' : 'warning',
            'message' => "{$created} kelas berhasil dibuat" . ($skipped ? ", {$skipped} dilewati (sudah ada / tingkat tidak sesuai)" : '') . '.',
        ]);
    }

    public function edit($id)
    {
        $schoolClass = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('c.id', (int) $id)
            ->select('c.*', 'l.code as level_code', 'ay.name as year_name')->first();
        if (! $schoolClass) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan.']);
        }
        $teachers = DB::table('users as u')
            ->join('user_professions as up', 'up.user_id', '=', 'u.id')
            ->join('professions as p', 'p.id', '=', 'up.profession_id')
            ->where('u.is_active', 1)->where('up.is_active', 1)
            ->where(function ($q) { $q->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']); })
            ->select('u.id', 'u.identifier', 'u.full_name')->distinct()->orderBy('u.full_name')->get();
        $homeroomTeacherIds = DB::table('class_teacher_access')
            ->where('class_id', (int) $id)->where('access_type', 'homeroom')->where('status', 'accepted')
            ->pluck('teacher_id')->map(fn ($teacherId) => (int) $teacherId)->all();
        if ($schoolClass->homeroom_teacher_id && !in_array((int) $schoolClass->homeroom_teacher_id, $homeroomTeacherIds, true)) {
            $homeroomTeacherIds[] = (int) $schoolClass->homeroom_teacher_id;
        }
        return view('admin.classes.edit', compact('schoolClass', 'teachers', 'homeroomTeacherIds'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $data = $request->validate([
            'section' => ['required', 'string', 'min:1', 'max:12'],
            'homeroom_teacher_ids' => ['nullable', 'array'],
            'homeroom_teacher_ids.*' => ['integer', 'min:1', 'distinct'],
        ]);
        $teacherIds = array_values(array_unique(array_map('intval', $data['homeroom_teacher_ids'] ?? [])));
        if ($teacherIds) {
            $validTeachers = DB::table('users as u')
                ->join('user_professions as up', 'up.user_id', '=', 'u.id')
                ->join('professions as p', 'p.id', '=', 'up.profession_id')
                ->whereIn('u.id', $teacherIds)->where('u.is_active', 1)->where('up.is_active', 1)
                ->where(function ($q) { $q->where('p.code', 'guru')->orWhereRaw('LOWER(p.name) = ?', ['guru']); })
                ->distinct()->pluck('u.id')->count();
            if ($validTeachers !== count($teacherIds)) {
                return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Semua wali kelas harus merupakan guru aktif.']);
            }
        }
        $class = DB::table('classes')->where('id', $id)->first();
        if (! $class) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan.']);
        }
        $section = mb_strtoupper($data['section']);
        $name = $class->grade_number . $section;
        try {
            DB::transaction(function () use ($id, $section, $name, $teacherIds, $request) {
                DB::table('classes')->where('id', $id)->update([
                    'section' => $section, 'name' => $name, 'homeroom_teacher_id' => $teacherIds[0] ?? null,
                ]);
                DB::table('class_teacher_access')->where('class_id', $id)->where('access_type', 'homeroom')->delete();
                foreach ($teacherIds as $teacherId) {
                    DB::table('class_teacher_access')->updateOrInsert(
                        ['class_id' => $id, 'teacher_id' => $teacherId],
                        ['invited_by' => $request->user()->id, 'access_type' => 'homeroom',
                         'status' => 'accepted', 'accepted_at' => now(), 'created_at' => now(), 'updated_at' => now()]
                    );
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/classes')->with('flash', ['type' => 'warning', 'message' => 'Kelas dengan rombel tersebut sudah ada pada tahun ajaran ini.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.class_updated', 'class', $id, ['name' => $name, 'homeroom_teacher_ids' => $teacherIds]);
        return redirect('/admin/classes')->with('flash', ['type' => 'success', 'message' => "Kelas {$name} berhasil diperbarui."]);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $usage = DB::selectOne('SELECT
            (SELECT COUNT(*) FROM users WHERE class_id=?) AS users,
            (SELECT COUNT(*) FROM student_registry WHERE class_id=?) AS registry,
            (SELECT COUNT(*) FROM teaching_assignments WHERE class_id=?) AS teaching,
            (SELECT COUNT(*) FROM assignments WHERE class_id=?) AS assignments,
            (SELECT COUNT(*) FROM grades WHERE class_id=?) AS grades,
            (SELECT COUNT(*) FROM attendance_sessions WHERE class_id=?) AS attendance,
            (SELECT COUNT(*) FROM timetable t JOIN teaching_assignments ta ON ta.id=t.teaching_assignment_id WHERE ta.class_id=?) AS timetable,
            (SELECT COUNT(*) FROM announcements WHERE class_id=?) AS announcements',
            [$id, $id, $id, $id, $id, $id, $id, $id]);
        $used = array_sum(array_map('intval', (array) $usage));
        if ($used > 0) {
            return redirect('/admin/classes')->with('flash', ['type' => 'warning', 'message' => 'Kelas tidak dapat dihapus karena masih memiliki data terkait.']);
        }
        $class = DB::table('classes')->where('id', $id)->first();
        if (! $class) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan.']);
        }
        DB::table('classes')->where('id', $id)->delete();
        Audit::log($request, 'admin.class_deleted', 'class', $id, ['name' => $class->name]);
        return redirect('/admin/classes')->with('flash', ['type' => 'success', 'message' => 'Kelas berhasil dihapus.']);
    }

    /** Data bersama + kop surat otomatis sesuai level sekolah untuk cetak/ekspor. */
    private function printData(): array
    {
        $school = DB::table('sekolah')->where('is_active', 1)->orderByDesc('id')->first();
        $levelCodes = array_filter(array_map('trim', explode(',', (string) ($school->kop_surat_besar_levels ?? ''))));
        $kopFile = $school->kop_surat_besar ?? null;
        $kopLevel = $levelCodes ? implode(' / ', $levelCodes) : 'Semua Level';
        $rows = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.homeroom_teacher_id')
            ->select('l.code as level_code', 'c.name as class_name', 'ay.name as year_name', 'u.full_name as homeroom_teacher')
            ->orderBy('l.id')->orderBy('c.name')->get();
        return [
            'school' => $school,
            'kopUrl' => $kopFile ? route('admin.sekolah.media', ['file' => basename($kopFile)]) : null,
            'kopPath' => $kopFile ? 'file:///' . str_replace('\\', '/', base_path() . '/' . $kopFile) : null,
            'kopLevel' => $kopLevel,
            'dateLabel' => \App\Support\DocSign::indonesianDate(now()),
            'rows' => $rows,
        ];
    }

    /** @e34: Cetak PDF daftar kelas dengan kop surat otomatis. */
    public function printClasses()
    {
        $data = $this->printData();
        $data['forPdf'] = true;
        $pdf = Pdf::loadView('admin.classes.print', $data)->setPaper('a4', 'portrait');
        return $pdf->download('Daftar_Kelas_' . date('Ymd') . '.pdf');
    }

    /** @e34: Ekspor Excel (.xls) daftar kelas dengan kop surat. */
    public function exportClasses()
    {
        $data = $this->printData();
        $data['forPdf'] = false;
        $html = view('admin.classes.print', $data)->render();
        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Daftar_Kelas_' . date('Ymd') . '.xls"',
        ]);
    }
}
