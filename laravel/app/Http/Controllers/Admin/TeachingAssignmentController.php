<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeachingAssignmentController extends Controller
{
    public function index()
    {
        $teachers = DB::table('users')->where('role', 'teacher')->where('is_active', 1)->orderBy('full_name')->get();
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $subjects = DB::table('subjects')->where('is_active', 1)->orderBy('name')->get();
        $assignments = DB::table('teaching_assignments as ta')
            ->join('users as u', 'u.id', '=', 'ta.teacher_id')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->select('ta.id', 'u.full_name as teacher_name', 'c.name as class_name', 'l.code as level_code', 's.name as subject_name')
            ->orderBy('l.id')->orderBy('c.name')->orderBy('s.name')->get();
        return view('admin.teaching-assignments', compact('teachers', 'classes', 'subjects', 'assignments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => ['required', 'integer', 'min:1'],
            'class_id' => ['required', 'integer', 'min:1'],
            'subject_id' => ['required', 'integer', 'min:1'],
        ]);
        $teacher = DB::table('users')->where('id', $data['teacher_id'])->where('role', 'teacher')->where('is_active', 1)->exists();
        $subject = DB::table('subjects')->where('id', $data['subject_id'])->where('is_active', 1)->first();
        $class = DB::table('classes')->where('id', $data['class_id'])->first();
        if (! $teacher || ! $subject || ! $class || ($subject->level_id && (int) $subject->level_id !== (int) $class->level_id)) {
            return redirect('/admin/teaching-assignments')->with('flash', ['type' => 'danger', 'message' => 'Penugasan tidak valid. Pastikan guru aktif dan jenjang mata pelajaran sesuai kelas.']);
        }
        try {
            $id = DB::table('teaching_assignments')->insertGetId([
                'teacher_id' => $data['teacher_id'], 'class_id' => $data['class_id'], 'subject_id' => $data['subject_id'],
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/teaching-assignments')->with('flash', ['type' => 'warning', 'message' => 'Penugasan tersebut sudah tersedia.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.teaching_assignment_created', 'teaching_assignment', $id, [
            'teacherId' => $data['teacher_id'], 'classId' => $data['class_id'], 'subjectId' => $data['subject_id'],
        ]);
        return redirect('/admin/teaching-assignments')->with('flash', ['type' => 'success', 'message' => 'Penugasan guru berhasil disimpan.']);
    }
}


