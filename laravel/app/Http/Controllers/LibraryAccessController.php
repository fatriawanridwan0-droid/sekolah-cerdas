<?php

namespace App\Http\Controllers;

use App\Models\LibraryAccessHistory;
use App\Models\LibraryLoan;
use App\Models\User;
use App\Support\Audit;
use App\Support\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryAccessController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $query = User::query()
            ->where('role', '!=', 'parent')
            ->whereNotIn('id', function ($sub) {
                $sub->select('ur.user_id')
                    ->from('user_roles as ur')
                    ->join('roles as r', 'r.id', '=', 'ur.role_id')
                    ->where('r.code', 'orang_tua');
            })
            ->whereNotIn('id', function ($sub) {
                $sub->select('up.user_id')
                    ->from('user_professions as up')
                    ->join('professions as p', 'p.id', '=', 'up.profession_id')
                    ->where('p.code', 'orang_tua')
                    ->where('up.is_active', 1);
            })
            ->withCount([
                'libraryLoans as active_loans_count' => function ($q) {
                    $q->whereIn('status', ['active', 'overdue']);
                },
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        $students = $query->with('roles')->orderBy('full_name')->paginate(25)->withQueryString();

        $latestActions = LibraryAccessHistory::whereIn('user_id', $students->pluck('id'))
            ->orderByDesc('action_date')
            ->orderByDesc('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $classes = DB::table('classes')->orderBy('name')->get(['id', 'name']);

        $history = LibraryAccessHistory::with('user')
            ->latest('id')
            ->take(15)
            ->get();

        return view('library.access.index', compact('students', 'latestActions', 'classes', 'history'));
    }

    public function store(Request $request, User $user)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,graduate,withdraw,re_enroll,transfer',
            'reason' => 'nullable|string|max:255',
        ]);

        try {
            $record = $this->library->logAccessAction(
                $user,
                $validated['action'],
                $validated['reason'] ?? null,
                auth()->user()
            );
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        Audit::log($request, 'library.access.'.$validated['action'], 'library_access_history', $record->id, [
            'user_id' => $user->id,
            'reason' => $validated['reason'] ?? null,
        ]);

        return redirect()->route('library.access.index')->with('success', 'Status akses perpustakaan anggota berhasil diperbarui.');
    }
}
