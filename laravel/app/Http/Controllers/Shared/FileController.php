<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

class FileController extends Controller
{
    public function show(Request $request, $filename)
    {
        $filename = basename((string) $filename);
        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT student_id, teacher_id FROM (
                SELECT sub.student_id, a.teacher_id FROM assignment_submissions sub
                JOIN assignments a ON a.id=sub.assignment_id WHERE sub.stored_file_name=?
                UNION
                SELECT v.student_id, a.teacher_id FROM assignment_submission_versions v
                JOIN assignments a ON a.id=v.assignment_id WHERE v.stored_file_name=?
            ) AS file_owner LIMIT 1', [$filename, $filename]);
        if (! $row) {
            abort(404);
        }
        $user = $request->user();
        $allowed = $user->role === 'admin'
            || ($user->role === 'student' && (int) $row->student_id === (int) $user->id)
            || ($user->role === 'teacher' && (int) $row->teacher_id === (int) $user->id);
        if (! $allowed) {
            abort(403);
        }
        if (! \Illuminate\Support\Facades\Storage::disk('uploads')->exists($filename)) {
            abort(404);
        }
        return \Illuminate\Support\Facades\Storage::disk('uploads')->download($filename);
    }
}


