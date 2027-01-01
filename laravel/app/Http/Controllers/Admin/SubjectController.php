<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubjectController extends Controller
{
    public function index()
    {
        $levels = DB::table('levels')->orderBy('id')->get();
        $subjects = DB::table('subjects as s')->leftJoin('levels as l', 'l.id', '=', 's.level_id')
            ->select('s.*', 'l.code as level_code')->orderBy('l.id')->orderBy('s.name')->get();
        return view('admin.subjects.index', compact('levels', 'subjects'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:30'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'level_id' => ['nullable', 'integer', 'min:1'],
            'jurusan' => ['nullable', 'in:IPA,IPS,Akuntansi,Pemasaran,TKJ,Otodidak,Bahasa,Matematika,Seni,Kesenian'],
        ]);
        try {
            $id = DB::table('subjects')->insertGetId([
                'code' => mb_strtoupper($data['code']), 'name' => $data['name'], 'level_id' => $data['level_id'] ?? null,
                'jurusan' => $data['jurusan'] ?? null,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/subjects')->with('flash', ['type' => 'warning', 'message' => 'Kode mata pelajaran sudah digunakan.']);
            }
            throw $e;
        }
        Audit::log($request, 'admin.subject_created', 'subject', $id, ['code' => mb_strtoupper($data['code'])]);
        return redirect('/admin/subjects')->with('flash', ['type' => 'success', 'message' => 'Mata pelajaran berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $subject = DB::table('subjects')->where('id', (int) $id)->first();
        if (! $subject) {
            return redirect('/admin/subjects')->with('flash', ['type' => 'danger', 'message' => 'Mata pelajaran tidak ditemukan.']);
        }
        $levels = DB::table('levels')->orderBy('id')->get();
        return view('admin.subjects.edit', compact('subject', 'levels'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $data = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:30'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'level_id' => ['nullable', 'integer', 'min:1'],
            'jurusan' => ['nullable', 'in:IPA,IPS,Akuntansi,Pemasaran,TKJ,Otodidak,Bahasa,Matematika,Seni,Kesenian'],
        ]);
        $active = $request->boolean('is_active');
        try {
            $updated = DB::table('subjects')->where('id', $id)->update([
                'code' => mb_strtoupper($data['code']), 'name' => $data['name'],
                'level_id' => $data['level_id'] ?? null, 'jurusan' => $data['jurusan'] ?? null,
                'is_active' => $active ? 1 : 0,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect('/admin/subjects')->with('flash', ['type' => 'warning', 'message' => 'Kode mata pelajaran sudah digunakan.']);
            }
            throw $e;
        }
        if (! $updated) {
            return redirect('/admin/subjects')->with('flash', ['type' => 'danger', 'message' => 'Mata pelajaran tidak ditemukan.']);
        }
        Audit::log($request, 'admin.subject_updated', 'subject', $id, ['code' => mb_strtoupper($data['code']), 'is_active' => $active]);
        return redirect('/admin/subjects')->with('flash', ['type' => 'success', 'message' => 'Mata pelajaran berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $usage = DB::selectOne('SELECT
            (SELECT COUNT(*) FROM teaching_assignments WHERE subject_id=?) AS teaching,
            (SELECT COUNT(*) FROM grades WHERE subject_id=?) AS grades,
            (SELECT COUNT(*) FROM assignments WHERE subject_id=?) AS assignments,
            (SELECT COUNT(*) FROM timetable t JOIN teaching_assignments ta ON ta.id=t.teaching_assignment_id WHERE ta.subject_id=?) AS timetable',
            [$id, $id, $id, $id]);
        if (array_sum(array_map('intval', (array) $usage)) > 0) {
            return redirect('/admin/subjects')->with('flash', ['type' => 'warning', 'message' => 'Mata pelajaran tidak dapat dihapus karena masih dipakai penugasan, jadwal, tugas, atau nilai. Nonaktifkan saja bila tidak dipakai lagi.']);
        }
        $subject = DB::table('subjects')->where('id', $id)->first();
        if (! $subject) {
            return redirect('/admin/subjects')->with('flash', ['type' => 'danger', 'message' => 'Mata pelajaran tidak ditemukan.']);
        }
        DB::table('subjects')->where('id', $id)->delete();
        Audit::log($request, 'admin.subject_deleted', 'subject', $id, ['code' => $subject->code]);
        return redirect('/admin/subjects')->with('flash', ['type' => 'success', 'message' => 'Mata pelajaran berhasil dihapus.']);
    }
}


