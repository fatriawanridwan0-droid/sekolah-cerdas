<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    private function classes()
    {
        return DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)->select('c.id', 'c.name', 'l.code as level_code')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
    }

    public function index()
    {
        $classes = $this->classes();
        $announcements = DB::table('announcements as a')
            ->leftJoin('classes as c', 'c.id', '=', 'a.class_id')
            ->join('users as u', 'u.id', '=', 'a.created_by')
            ->select('a.*', 'c.name as class_name', 'u.full_name as creator_name')
            ->orderByDesc('a.published_at')->limit(100)->get();
        return view('admin.announcements.index', compact('classes', 'announcements'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! $data) {
            return redirect('/admin/announcements')->with('flash', ['type' => 'danger', 'message' => 'Lengkapi judul, isi, dan kelas jika pengumuman ditujukan ke satu kelas.']);
        }
        $id = DB::table('announcements')->insertGetId([
            'title' => $data['title'], 'body' => $data['body'], 'audience' => $data['audience'],
            'class_id' => $data['audience'] === 'class' ? $data['class_id'] : null, 'created_by' => $request->user()->id,
        ]);
        Audit::log($request, 'admin.announcement_created', 'announcement', $id, ['audience' => $data['audience']]);
        return redirect('/admin/announcements')->with('flash', ['type' => 'success', 'message' => 'Pengumuman berhasil dipublikasikan.']);
    }

    public function edit($id)
    {
        $announcement = DB::table('announcements')->where('id', (int) $id)->first();
        if (! $announcement) {
            return redirect('/admin/announcements')->with('flash', ['type' => 'danger', 'message' => 'Pengumuman tidak ditemukan.']);
        }
        $classes = $this->classes();
        return view('admin.announcements.edit', compact('announcement', 'classes'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        $data = $this->validated($request);
        if (! $data) {
            return redirect('/admin/announcements')->with('flash', ['type' => 'danger', 'message' => 'Lengkapi judul, isi, dan kelas jika pengumuman ditujukan ke satu kelas.']);
        }
        $updated = DB::table('announcements')->where('id', $id)->update([
            'title' => $data['title'], 'body' => $data['body'], 'audience' => $data['audience'],
            'class_id' => $data['audience'] === 'class' ? $data['class_id'] : null,
        ]);
        if (! $updated) {
            return redirect('/admin/announcements')->with('flash', ['type' => 'danger', 'message' => 'Pengumuman tidak ditemukan.']);
        }
        Audit::log($request, 'admin.announcement_updated', 'announcement', $id, ['audience' => $data['audience']]);
        return redirect('/admin/announcements')->with('flash', ['type' => 'success', 'message' => 'Pengumuman berhasil diperbarui.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        $announcement = DB::table('announcements')->where('id', $id)->first();
        if (! $announcement) {
            return redirect('/admin/announcements')->with('flash', ['type' => 'danger', 'message' => 'Pengumuman tidak ditemukan.']);
        }
        DB::table('announcements')->where('id', $id)->delete();
        Audit::log($request, 'admin.announcement_deleted', 'announcement', $id, ['title' => $announcement->title]);
        return redirect('/admin/announcements')->with('flash', ['type' => 'success', 'message' => 'Pengumuman berhasil dihapus.']);
    }

    private function validated(Request $request): ?array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'body' => ['required', 'string', 'min:5', 'max:10000'],
            'audience' => ['required', 'in:all,students,teachers,class'],
            'class_id' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($data['audience'] === 'class' && empty($data['class_id'])) {
            return null;
        }
        return $data;
    }
}


