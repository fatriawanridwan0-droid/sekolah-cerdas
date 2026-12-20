<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    public function index()
    {
        $options = DB::table('teaching_assignments as ta')
            ->join('users as u', 'u.id', '=', 'ta.teacher_id')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->where('ay.is_active', 1)
            ->select('ta.id', 'u.full_name as teacher_name', 'c.name as class_name', 'l.code as level_code', 's.name as subject_name')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('s.name')->get();
        $schedule = DB::table('timetable as t')
            ->join('teaching_assignments as ta', 'ta.id', '=', 't.teaching_assignment_id')
            ->join('users as u', 'u.id', '=', 'ta.teacher_id')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->select('t.*', 'u.full_name as teacher_name', 'c.name as class_name', 'l.code as level_code', 's.name as subject_name')
            ->orderBy('t.day_of_week')->orderBy('t.starts_at')->orderBy('c.name')->get();
        return view('admin.timetable', compact('options', 'schedule'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'min:1'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'starts_at' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'ends_at' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);
        if ($data['ends_at'] <= $data['starts_at']) {
            return redirect('/admin/timetable')->with('flash', ['type' => 'danger', 'message' => 'Jadwal tidak valid. Jam selesai harus setelah jam mulai.']);
        }
        $assignment = DB::table('teaching_assignments')->where('id', $data['teaching_assignment_id'])->first();
        if (! $assignment) {
            return redirect('/admin/timetable')->with('flash', ['type' => 'danger', 'message' => 'Penugasan guru tidak ditemukan.']);
        }
        $room = $data['room'] ?? '';
        $conflict = DB::table('timetable as t')
            ->join('teaching_assignments as ta', 'ta.id', '=', 't.teaching_assignment_id')
            ->where('t.day_of_week', $data['day_of_week'])
            ->where('t.starts_at', '<', $data['ends_at'])
            ->where('t.ends_at', '>', $data['starts_at'])
            ->where(function ($w) use ($assignment, $room) {
                $w->where('ta.class_id', $assignment->class_id)->orWhere('ta.teacher_id', $assignment->teacher_id);
                if ($room !== '') {
                    $w->orWhere('t.room', $room);
                }
            })->exists();
        if ($conflict) {
            return redirect('/admin/timetable')->with('flash', ['type' => 'danger', 'message' => 'Jadwal bentrok: kelas atau guru sudah memiliki pelajaran pada rentang waktu tersebut.']);
        }
        $id = DB::table('timetable')->insertGetId([
            'teaching_assignment_id' => $data['teaching_assignment_id'], 'day_of_week' => $data['day_of_week'],
            'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'room' => $data['room'] ?? null,
        ]);
        Audit::log($request, 'admin.timetable_created', 'timetable', $id, ['day' => $data['day_of_week']]);
        return redirect('/admin/timetable')->with('flash', ['type' => 'success', 'message' => 'Jadwal pelajaran berhasil disimpan.']);
    }
}


