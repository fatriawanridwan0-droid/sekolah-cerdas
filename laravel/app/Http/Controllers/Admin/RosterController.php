<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RosterController extends Controller
{
    private function filtered(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $classId = (int) $request->query('class_id', 0);
        $status = in_array($request->query('status'), ['claimed', 'unclaimed'], true) ? $request->query('status') : 'all';
        $query = DB::table('student_registry as sr')
            ->join('classes as c', 'c.id', '=', 'sr.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($w) use ($like) {
                $w->where('sr.student_number', 'like', $like)
                    ->orWhere('sr.full_name', 'like', $like)
                    ->orWhere('sr.email', 'like', $like);
            });
        }
        if ($classId > 0) {
            $query->where('sr.class_id', $classId);
        }
        if ($status === 'claimed') {
            $query->where('sr.is_claimed', 1);
        }
        if ($status === 'unclaimed') {
            $query->where('sr.is_claimed', 0);
        }
        return [$query, $q, $classId, $status];
    }

    public function index(Request $request)
    {
        [$query, $q, $classId, $status] = $this->filtered($request);
        $classes = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $filterClasses = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('student_registry as sr', 'sr.class_id', '=', 'c.id')
            ->distinct()->select('c.id', 'c.name', 'l.code as level_code', 'l.id as level_id', 'c.grade_number', 'c.section')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $roster = $query->select('sr.id', 'sr.student_number', 'sr.full_name', 'sr.email', 'sr.is_claimed', 'c.name as class_name', 'l.code as level_code')
            ->orderByDesc('sr.created_at')->orderByDesc('sr.id')
            ->paginate(50)->withQueryString();
        return view('admin.roster.index', compact('classes', 'filterClasses', 'roster', 'q', 'classId', 'status'));
    }

    public function export(Request $request)
    {
        [$query] = $this->filtered($request);
        $rows = $query->select('sr.student_number', 'sr.full_name', 'l.code as level_code', 'c.name as class_name', 'sr.email', 'sr.is_claimed')
            ->orderByDesc('sr.created_at')->orderByDesc('sr.id')->get()
            ->map(fn ($r) => [$r->student_number, $r->full_name, $r->level_code, $r->class_name, $r->email, $r->is_claimed ? 'Sudah aktivasi' : 'Menunggu aktivasi'])
            ->all();
        return Csv::response('daftar-induk-siswa.csv', ['NIS/NISN', 'Nama', 'Jenjang', 'Kelas', 'Email', 'Aktivasi'], $rows);
    }

    public function edit($id)
    {
        $roster = DB::table('student_registry as sr')
            ->join('classes as c', 'c.id', '=', 'sr.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->leftJoin('users as u', 'u.id', '=', 'sr.created_by')
            ->where('sr.id', (int) $id)
            ->select(
                'sr.id', 'sr.student_number', 'sr.full_name', 'sr.email',
                'sr.class_id', 'sr.claimed_user_id', 'sr.is_claimed',
                'sr.created_by', 'sr.created_at',
                'c.name as class_name', 'l.code as level_code',
                'u.role as creator_role', 'u.full_name as creator_name'
            )
            ->first();

        if (! $roster) {
            abort(404, 'Daftar induk tidak ditemukan.');
        }

        // Tentukan level akun pembuat (termasuk cek role RBAC aktif)
        $accountLevel = 'Belum ditetapkan';
        if ($roster->created_by) {
            $isCreatorSuper = DB::table('user_roles as ur')
                ->join('roles as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', $roster->created_by)
                ->where('r.is_active', 1)
                ->where('r.is_super', 1)
                ->exists();
            if ($isCreatorSuper) {
                $accountLevel = 'Super Admin';
            } else {
                $accountLevel = match ($roster->creator_role) {
                    'admin' => 'Admin Sekolah',
                    'teacher' => 'Guru',
                    'student' => 'Siswa',
                    'parent' => 'Orang Tua',
                    default => 'Lainnya ('.$roster->creator_role.')',
                };
            }
        }

        // Ambil daftar kelas untuk form
        $classes = DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')
            ->get();

        return view('admin.roster.edit', compact('roster', 'accountLevel', 'classes'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $existing = DB::table('student_registry')->where('id', $id)->first();
        if (! $existing) {
            abort(404, 'Daftar induk tidak ditemukan.');
        }
        if ((int) $existing->is_claimed === 1) {
            return redirect('/admin/roster')->with('flash', ['type' => 'warning', 'message' => 'Data daftar induk yang sudah diaktivasi tidak dapat diubah dari menu ini. Ubah data siswa melalui Manajemen Pengguna.']);
        }

        $data = $request->validate([
            'student_number' => ['required', 'string', 'min:3', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'class_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:190'],
        ]);

        $class = DB::table('classes as c')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('c.id', $data['class_id'])
            ->where('ay.is_active', 1)
            ->first();

        if (! $class) {
            return redirect('/admin/roster')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan atau bukan bagian dari tahun ajaran aktif.']);
        }

        try {
            DB::table('student_registry')
                ->where('id', $id)
                ->update([
                    'student_number' => $data['student_number'],
                    'full_name' => $data['full_name'],
                    'class_id' => $data['class_id'],
                    'email' => mb_strtolower($data['email']),
                ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/roster')->with('flash', ['type' => 'danger', 'message' => 'Nomor induk siswa sudah terdaftar.']);
            }
            throw $e;
        }

        Audit::log($request, 'admin.student_registry_updated', 'student_registry', $id, [
            'studentNumber' => $data['student_number'],
        ]);

        return redirect('/admin/roster')->with('flash', ['type' => 'success', 'message' => 'Data daftar induk siswa berhasil diupdate.']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_number' => ['required', 'string', 'min:3', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'class_id' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:190'],
        ]);
        $class = DB::table('classes as c')->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('c.id', $data['class_id'])->where('ay.is_active', 1)->first();
        if (! $class) {
            return redirect('/admin/roster')->with('flash', ['type' => 'danger', 'message' => 'Kelas tidak ditemukan atau bukan bagian dari tahun ajaran aktif.']);
        }
        try {
            $id = DB::table('student_registry')->insertGetId([
                'student_number' => $data['student_number'],
                'full_name' => $data['full_name'],
                'class_id' => $data['class_id'],
                'email' => $data['email'],
                'created_by' => $request->user()->id,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/roster')->with('flash', ['type' => 'danger', 'message' => 'Nomor induk siswa sudah terdaftar.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.student_pre_registered', 'student_registry', $id, ['studentNumber' => $data['student_number']]);
        return redirect('/admin/roster')->with('flash', ['type' => 'success', 'message' => 'Siswa ditambahkan ke daftar induk. Siswa dapat membuat akun dengan data yang cocok.']);
    }
}


