<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolClassController extends Controller
{
    public function index()
    {
        $levels = DB::table('levels')->orderBy('id')->get();
        $years = DB::table('academic_years')->orderByDesc('starts_on')->get();
        $teachers = DB::table('users')->where('role', 'teacher')->where('is_active', 1)->orderBy('full_name')->get();
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name')
            ->selectSub(function ($query) {
                $query->from('class_teacher_access as cta')
                    ->join('users as u', 'u.id', '=', 'cta.teacher_id')
                    ->whereColumn('cta.class_id', 'c.id')
                    ->where('cta.access_type', 'homeroom')
                    ->where('cta.status', 'accepted')
                    ->selectRaw("GROUP_CONCAT(u.full_name ORDER BY u.full_name SEPARATOR ', ')");
            }, 'homeroom_teachers')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        return view('admin.classes.index', compact('levels', 'years', 'teachers', 'classes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'level_id' => ['required', 'integer', 'min:1'],
            'academic_year_id' => ['required', 'integer', 'min:1'],
            'grade_number' => ['required', 'integer', 'min:1', 'max:12'],
            'section' => ['required', 'string', 'max:12'],
            'homeroom_teacher_ids' => ['nullable', 'array'],
            'homeroom_teacher_ids.*' => ['integer', 'min:1', 'distinct'],
        ]);
        $level = DB::table('levels')->where('id', $data['level_id'])->first();
        $year = DB::table('academic_years')->where('id', $data['academic_year_id'])->first();
        if (! $level || ! $year) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Jenjang atau tahun ajaran tidak ditemukan.']);
        }
        $teacherIds = array_values(array_unique(array_map('intval', $data['homeroom_teacher_ids'] ?? [])));
        $activeTeacherCount = DB::table('users')
            ->whereIn('id', $teacherIds)
            ->where('role', 'teacher')
            ->where('is_active', 1)
            ->count();
        if ($activeTeacherCount !== count($teacherIds)) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Semua wali kelas harus merupakan akun guru aktif.']);
        }
        $code = $level->code;
        $grade = (int) $data['grade_number'];
        if (($code === 'SD' && $grade > 6) || ($code === 'SMP' && ($grade < 7 || $grade > 9)) || ($code === 'SMA' && ($grade < 10 || $grade > 12))) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Nomor tingkat tidak sesuai jenjang. SD: 1-6, SMP: 7-9, SMA: 10-12.']);
        }
        $section = mb_strtoupper($data['section']);
        $name = $grade.$section;
        try {
            DB::transaction(function () use ($data, $grade, $section, $name, $teacherIds, $request) {
                $classId = DB::table('classes')->insertGetId([
                    'level_id' => $data['level_id'], 'academic_year_id' => $data['academic_year_id'],
                    'grade_number' => $grade, 'section' => $section, 'name' => $name,
                    'homeroom_teacher_id' => $teacherIds[0] ?? null,
                ]);
                foreach ($teacherIds as $teacherId) {
                    DB::table('class_teacher_access')->insertOrIgnore([
                        'class_id' => $classId,
                        'teacher_id' => $teacherId,
                        'invited_by' => $request->user()->id,
                        'access_type' => 'homeroom',
                        'status' => 'accepted',
                        'accepted_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/classes')->with('flash', ['type' => 'warning', 'message' => 'Kelas tersebut sudah terdaftar pada tahun ajaran ini.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.class_created', 'class', null, ['name' => $name, 'level' => $code, 'homeroom_teacher_ids' => $teacherIds]);
        return redirect('/admin/classes')->with('flash', ['type' => 'success', 'message' => "Kelas {$code} {$name} berhasil dibuat."]);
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
        $teachers = DB::table('users')->where('role', 'teacher')->where('is_active', 1)->orderBy('full_name')->get();
        $homeroomTeacherIds = DB::table('class_teacher_access')
            ->where('class_id', (int) $id)
            ->where('access_type', 'homeroom')
            ->where('status', 'accepted')
            ->pluck('teacher_id')
            ->map(fn ($teacherId) => (int) $teacherId)
            ->all();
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
        $activeTeacherCount = DB::table('users')
            ->whereIn('id', $teacherIds)
            ->where('role', 'teacher')
            ->where('is_active', 1)
            ->count();
        if ($activeTeacherCount !== count($teacherIds)) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Semua wali kelas harus merupakan akun guru aktif.']);
        }
        $class = DB::table('classes')->where('id', $id)->first();
        if (! $class) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan.']);
        }
        $section = mb_strtoupper($data['section']);
        $name = $class->grade_number.$section;
        try {
            DB::transaction(function () use ($id, $section, $name, $teacherIds, $request) {
                DB::table('classes')->where('id', $id)->update([
                    'section' => $section,
                    'name' => $name,
                    'homeroom_teacher_id' => $teacherIds[0] ?? null,
                ]);
                DB::table('class_teacher_access')
                    ->where('class_id', $id)
                    ->where('access_type', 'homeroom')
                    ->delete();
                foreach ($teacherIds as $teacherId) {
                    DB::table('class_teacher_access')->updateOrInsert(
                        ['class_id' => $id, 'teacher_id' => $teacherId],
                        [
                            'invited_by' => $request->user()->id,
                            'access_type' => 'homeroom',
                            'status' => 'accepted',
                            'accepted_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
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
            return redirect('/admin/classes')->with('flash', ['type' => 'warning', 'message' => 'Kelas tidak dapat dihapus karena masih memiliki siswa, penugasan, jadwal, tugas, nilai, absensi, atau pengumuman.']);
        }
        $class = DB::table('classes')->where('id', $id)->first();
        if (! $class) {
            return redirect('/admin/classes')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan.']);
        }
        DB::table('classes')->where('id', $id)->delete();
        Audit::log($request, 'admin.class_deleted', 'class', $id, ['name' => $class->name]);
        return redirect('/admin/classes')->with('flash', ['type' => 'success', 'message' => 'Kelas berhasil dihapus.']);
    }
}


