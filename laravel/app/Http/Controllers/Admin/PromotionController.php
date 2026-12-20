<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PromotionController extends Controller
{
    private function years()
    {
        return DB::table('academic_years')->orderByDesc('starts_on')->get();
    }

    private function classesWithCounts(int $yearId)
    {
        return DB::table('classes as c')
            ->join('levels as l', 'l.id', '=', 'c.level_id')
            ->leftJoin('users as u', function ($join) {
                $join->on('u.class_id', '=', 'c.id')->where('u.role', 'student');
            })
            ->where('c.academic_year_id', $yearId)
            ->groupBy('c.id', 'c.name', 'c.grade_number', 'c.section', 'l.id', 'l.code')
            ->select('c.id', 'c.name', 'c.grade_number', 'c.section', 'l.code as level_code', 'l.id as level_id', DB::raw('COUNT(u.id) as student_count'))
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')
            ->get();
    }

    public function index(Request $request)
    {
        $years = $this->years();
        if ($years->isEmpty()) {
            return view('admin.promotion', ['years' => $years, 'sourceClasses' => collect(), 'targetClasses' => collect(), 'studentsByClass' => collect(), 'suggested' => [], 'sourceYearId' => 0, 'targetYearId' => 0]);
        }
        $activeId = (int) ($years->firstWhere('is_active', 1)?->id ?? $years->first()->id);
        $sourceYearId = (int) $request->query('source_year_id', $activeId);
        if (! $years->contains(fn ($y) => (int) $y->id === $sourceYearId)) {
            $sourceYearId = $activeId;
        }
        $other = $years->first(fn ($y) => (int) $y->id !== $sourceYearId);
        $targetYearId = (int) $request->query('target_year_id', $other?->id ?? 0);
        if (! $years->contains(fn ($y) => (int) $y->id === $targetYearId) || $targetYearId === $sourceYearId) {
            $targetYearId = (int) ($other?->id ?? 0);
        }

        $sourceClasses = $this->classesWithCounts($sourceYearId);
        $targetClasses = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->where('c.academic_year_id', $targetYearId)
            ->select('c.id', 'c.name', 'c.grade_number', 'c.section', 'l.code as level_code', 'l.id as level_id')
            ->orderBy('l.id')->orderBy('c.grade_number')->orderBy('c.section')->get();
        $studentsByClass = DB::table('users')->where('role', 'student')
            ->whereIn('class_id', $sourceClasses->pluck('id'))
            ->orderBy('class_id')->orderBy('full_name')
            ->select('id', 'identifier', 'full_name', 'class_id')->get()->groupBy('class_id');
        $suggested = [];
        foreach ($sourceClasses as $c) {
            $match = $targetClasses->first(fn ($t) => (int) $t->level_id === (int) $c->level_id
                && (int) $t->grade_number === (int) $c->grade_number + 1 && $t->section === $c->section);
            $suggested[(int) $c->id] = $match?->id;
        }

        return view('admin.promotion', compact('years', 'sourceYearId', 'targetYearId', 'sourceClasses', 'targetClasses', 'studentsByClass', 'suggested'));
    }

    public function rollover(Request $request)
    {
        $data = $request->validate([
            'source_year_id' => ['required', 'integer', 'min:1'],
            'target_year_id' => ['required', 'integer', 'min:1', 'different:source_year_id'],
        ]);
        $sourceYear = DB::table('academic_years')->where('id', $data['source_year_id'])->exists();
        $targetYear = DB::table('academic_years')->where('id', $data['target_year_id'])->exists();
        if (! $sourceYear || ! $targetYear) {
            return redirect('/admin/promotion')->with('flash', ['type' => 'danger', 'message' => 'Tahun ajaran tidak ditemukan.']);
        }
        $maxGrade = ['SD' => 6, 'SMP' => 9, 'SMA' => 12];
        $source = DB::table('classes as c')->join('levels as l', 'l.id', '=', 'c.level_id')
            ->where('c.academic_year_id', $data['source_year_id'])
            ->select('c.id', 'c.grade_number', 'c.section', 'c.level_id', 'l.code as level_code')->get();
        $created = 0;
        $skipped = 0;
        DB::transaction(function () use ($source, $data, $maxGrade, &$created, &$skipped) {
            foreach ($source as $c) {
                $next = (int) $c->grade_number + 1;
                if ($next > ($maxGrade[$c->level_code] ?? 12)) {
                    $skipped++;
                    continue;
                }
                $exists = DB::table('classes')->where('academic_year_id', $data['target_year_id'])
                    ->where('level_id', $c->level_id)->where('grade_number', $next)->where('section', $c->section)->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }
                DB::table('classes')->insert([
                    'level_id' => $c->level_id, 'academic_year_id' => $data['target_year_id'],
                    'grade_number' => $next, 'section' => $c->section, 'name' => $next.$c->section,
                    'homeroom_teacher_id' => null,
                ]);
                $created++;
            }
        });
        Audit::log($request, 'admin.promotion_rollover', 'academic_year', $data['target_year_id'], ['created' => $created, 'skipped' => $skipped]);
        return redirect("/admin/promotion?source_year_id={$data['source_year_id']}&target_year_id={$data['target_year_id']}")
            ->with('flash', ['type' => 'success', 'message' => "{$created} kelas dibuat di tahun tujuan, {$skipped} dilewati (sudah ada atau tingkat terakhir)."]);
    }

    public function promote(Request $request)
    {
        $data = $request->validate([
            'source_year_id' => ['required', 'integer', 'min:1'],
            'target_year_id' => ['required', 'integer', 'min:1', 'different:source_year_id'],
            'target' => ['array'],
            'target.*' => ['nullable', 'integer', 'min:1'],
            'retain' => ['array'],
            'retain.*' => ['array'],
            'retain.*.*' => ['integer', 'min:1'],
        ]);
        $yearsOk = DB::table('academic_years')->whereIn('id', [$data['source_year_id'], $data['target_year_id']])->count() === 2;
        if (! $yearsOk) {
            return redirect('/admin/promotion')->with('flash', ['type' => 'danger', 'message' => 'Tahun ajaran tidak ditemukan.']);
        }
        $mappings = collect($data['target'] ?? [])->filter(fn ($value) => (int) $value > 0);
        if ($mappings->isEmpty()) {
            return redirect("/admin/promotion?source_year_id={$data['source_year_id']}&target_year_id={$data['target_year_id']}")
                ->with('flash', ['type' => 'warning', 'message' => 'Pilih minimal satu kelas tujuan sebelum menjalankan kenaikan kelas.']);
        }
        $targetIds = DB::table('classes')->where('academic_year_id', $data['target_year_id'])->pluck('id')->map(fn ($v) => (int) $v)->all();
        $sourceIds = DB::table('classes')->where('academic_year_id', $data['source_year_id'])->pluck('id')->map(fn ($v) => (int) $v)->all();
        [$moved, $retained, $pairs] = DB::transaction(function () use ($mappings, $targetIds, $sourceIds, $data) {
            $moved = 0;
            $retained = 0;
            $pairs = 0;
            foreach ($mappings as $sourceClassId => $targetClassId) {
                $sourceClassId = (int) $sourceClassId;
                $targetClassId = (int) $targetClassId;
                if (! in_array($sourceClassId, $sourceIds, true) || ! in_array($targetClassId, $targetIds, true)) {
                    continue;
                }
                $retainIds = array_map('intval', $data['retain'][$sourceClassId] ?? []);
                $users = DB::table('users')->where('class_id', $sourceClassId)->where('role', 'student');
                if ($retainIds) {
                    $users->whereNotIn('id', $retainIds);
                }
                $moved += $users->update(['class_id' => $targetClassId]);
                $registry = DB::table('student_registry')->where('class_id', $sourceClassId);
                if ($retainIds) {
                    $registry->where(fn ($w) => $w->whereNull('claimed_user_id')->orWhereNotIn('claimed_user_id', $retainIds));
                }
                $registry->update(['class_id' => $targetClassId]);
                $retained += count($retainIds);
                $pairs++;
            }
            return [$moved, $retained, $pairs];
        });
        Audit::log($request, 'admin.students_promoted', 'academic_year', $data['target_year_id'], [
            'sourceYearId' => (int) $data['source_year_id'], 'targetYearId' => (int) $data['target_year_id'],
            'classesMapped' => $pairs, 'moved' => $moved, 'retained' => $retained,
        ]);
        return redirect("/admin/promotion?source_year_id={$data['source_year_id']}&target_year_id={$data['target_year_id']}")
            ->with('flash', ['type' => 'success', 'message' => "Kenaikan kelas selesai: {$moved} siswa dipindahkan, {$retained} ditandai tinggal kelas, {$pairs} kelas dipetakan."]);
    }
}


