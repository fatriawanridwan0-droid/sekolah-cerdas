<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassRoleController extends Controller
{
    public function index(Request $request)
    {
        $classId = (int) $request->query('class_id');
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->select('c.id', 'c.name', 'l.code as level_code', 'ay.name as year_name', 'ay.is_active')
            ->orderByDesc('ay.is_active')->orderBy('l.id')->orderBy('c.name')->get();
        $selectedClass = $classId ? $classes->firstWhere('id', $classId) : $classes->first();
        $classId = $selectedClass->id ?? 0;
        $homeroomTeacher = $classId ? DB::table('classes as c')->leftJoin('users as u','u.id','=','c.homeroom_teacher_id')->where('c.id',$classId)->select('u.id','u.full_name','u.identifier')->first() : null;

        $students = $classId
            ? DB::table('users')->where('role', 'student')->where('class_id', $classId)->where('is_active', 1)->orderBy('full_name')->get(['id', 'identifier', 'full_name'])
            : collect();

        $roles = $classId
            ? DB::table('class_student_roles as csr')
                ->join('users as u', 'u.id', '=', 'csr.student_user_id')
                ->leftJoin('users as ab', 'ab.id', '=', 'csr.assigned_by')
                ->where('csr.class_id', $classId)
                ->orderBy('csr.role_type')->orderBy('u.full_name')
                ->get(['csr.*', 'u.full_name as student_name', 'u.identifier as student_identifier', 'ab.full_name as assigned_by_name'])
            : collect();

        return view('admin.class-roles.index', compact('classes', 'selectedClass', 'classId', 'students', 'roles', 'homeroomTeacher'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_user_id' => ['required', 'integer', 'exists:users,id'],
            'role_type' => ['required', 'in:ketua_kelas,bendahara'],
        ]);
        $student = DB::table('users')->where('id', $data['student_user_id'])->where('role', 'student')->where('class_id', $data['class_id'])->where('is_active', 1)->first();
        if (!$student) {
            return back()->with('flash', ['type' => 'danger', 'message' => 'Siswa tidak valid / bukan anggota kelas ini.']);
        }

        DB::table('class_student_roles')->updateOrInsert(
            ['class_id' => $data['class_id'], 'student_user_id' => $data['student_user_id'], 'role_type' => $data['role_type']],
            ['status' => 'active', 'assigned_by' => $request->user()->id, 'approved_by' => $request->user()->id, 'approved_at' => now(), 'updated_at' => now(), 'created_at' => now()]
        );

        $className = DB::table('classes')->where('id', $data['class_id'])->value('name');
        $roleLabel = $data['role_type'] === 'ketua_kelas' ? 'Ketua Kelas' : 'Bendahara';
        Notify::send((int)$student->id, "Anda ditetapkan sebagai $roleLabel", "Anda mendapat peran $roleLabel untuk kelas $className.", '/student', 'role_assignment', ['class_id' => $data['class_id'], 'role_type' => $data['role_type']]);
        Audit::log($request, 'admin.class_student_role_assigned', 'class_student_role', null, $data);

        return redirect('/admin/class-roles?class_id='.$data['class_id'])->with('flash', ['type' => 'success', 'message' => "Peran $roleLabel berhasil ditetapkan."]);
    }

    public function destroy(Request $request, $id)
    {
        $row = DB::table('class_student_roles')->where('id', (int)$id)->first();
        if (!$row) return back()->with('flash', ['type' => 'danger', 'message' => 'Data tidak ditemukan.']);
        DB::table('class_student_roles')->where('id', $row->id)->delete();
        Audit::log($request, 'admin.class_student_role_removed', 'class_student_role', $row->id, ['class_id' => $row->class_id, 'role_type' => $row->role_type]);
        return back()->with('flash', ['type' => 'success', 'message' => 'Peran siswa dihapus.']);
    }
}
