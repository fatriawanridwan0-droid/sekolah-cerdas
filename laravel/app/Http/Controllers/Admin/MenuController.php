<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Audit;

class MenuController extends Controller
{
    public function index()
    {
        $menus = DB::table('menus')->orderBy('sort_order')->orderBy('id')->paginate(20);
        return view('admin.menu.index', compact('menus'));
    }

    public function create()
    {
        $menu = null;
        $parents = DB::table('menus')->whereNull('parent_id')->orderBy('sort_order')->get();
        return view('admin.menu.form', compact('menu', 'parents'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key_code' => 'required|string|max:100|unique:menus,key_code',
            'label' => 'nullable|string|max:150',
            'route_path' => 'nullable|string|max:255',
            'parent_id' => 'nullable|integer|exists:menus,id',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('menus')->insertGetId([
            'key_code' => $validated['key_code'],
            'label' => $this->labelForKey($validated['key_code'], $validated['label'] ?? null),
            'route_path' => $validated['route_path'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
            'required_level' => $this->requiredLevelForKey($validated['key_code']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.menu_created', 'menu', $id, ['key_code' => $validated['key_code']]);

        return redirect()->route('admin.menu')->with('flash', ['type' => 'success', 'message' => 'Menu berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $menu = DB::table('menus')->find((int) $id);
        if (! $menu) {
            abort(404, 'Menu tidak ditemukan.');
        }
        $parents = DB::table('menus')
            ->whereNull('parent_id')
            ->where('id', '<>', (int) $id)
            ->orderBy('sort_order')
            ->get();
        return view('admin.menu.form', compact('menu', 'parents'));
    }

    public function update(Request $request, $id)
    {
        $id = (int) $id;
        if (! DB::table('menus')->where('id', $id)->exists()) {
            abort(404, 'Menu tidak ditemukan.');
        }

        $validated = $request->validate([
            'key_code' => 'required|string|max:100|unique:menus,key_code,' . $id,
            'label' => 'nullable|string|max:150',
            'route_path' => 'nullable|string|max:255',
            'parent_id' => 'nullable|integer|exists:menus,id',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        // Prevent circular parent reference
        if ($validated['parent_id'] && (int) $validated['parent_id'] === $id) {
            return back()->withErrors(['parent_id' => 'Menu tidak boleh menjadi parent dirinya sendiri.'])->withInput();
        }

        DB::table('menus')->where('id', $id)->update([
            'key_code' => $validated['key_code'],
            'label' => $this->labelForKey($validated['key_code'], $validated['label'] ?? null),
            'route_path' => $validated['route_path'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', false),
            'required_level' => $this->requiredLevelForKey($validated['key_code']),
            'updated_at' => now(),
        ]);

        Audit::log($request, 'admin.menu_updated', 'menu', $id, ['key_code' => $validated['key_code']]);

        return redirect()->route('admin.menu')->with('flash', ['type' => 'success', 'message' => 'Menu berhasil diupdate.']);
    }

    public function destroy(Request $request, $id)
    {
        $id = (int) $id;
        // Check if menu has children
        $hasChildren = DB::table('menus')->where('parent_id', $id)->exists();
        if ($hasChildren) {
            return redirect()->route('admin.menu')->with('flash', ['type' => 'warning', 'message' => 'Menu tidak dapat dihapus karena memiliki submenu. Hapus submenu terlebih dahulu.']);
        }

        $deleted = DB::table('menus')->where('id', $id)->delete();
        if (! $deleted) {
            abort(404, 'Menu tidak ditemukan.');
        }

        Audit::log($request, 'admin.menu_deleted', 'menu', $id, []);

        return redirect()->route('admin.menu')->with('flash', ['type' => 'success', 'message' => 'Menu berhasil dihapus.']);
    }

    private function requiredLevelForKey(string $keyCode): ?string
    {
        if ($keyCode === 'admin.queue-settings') {
            return 'super_admin';
        }
        if (str_starts_with($keyCode, 'admin.')) {
            return 'admin';
        }
        if (str_starts_with($keyCode, 'teacher.')) {
            return 'teacher';
        }
        if (str_starts_with($keyCode, 'student.')) {
            return 'student';
        }
        return null;
    }

    private function labelForKey(string $keyCode, ?string $label): string
    {
        $label = trim((string) $label);
        if ($label !== '') {
            return $label;
        }

        $segment = collect(explode('.', trim($keyCode)))
            ->filter()
            ->last() ?: 'Menu';

        return ucfirst(str_replace(['-', '_'], ' ', (string) $segment));
    }
}
