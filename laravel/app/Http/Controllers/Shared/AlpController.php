<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Services\Access\PermissionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class AlpController extends Controller
{
    private const CATEGORIES = [
        'assessment' => 'ALP Assessment',
        'laporan' => 'ALP Laporan',
        'printout' => 'ALP Print Out',
    ];

    public function index(Request $request)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $files = [];
        foreach (array_keys(self::CATEGORIES) as $category) {
            foreach (Storage::disk('local')->files('alp/'.$category) as $path) {
                $filename = basename($path);
                $exists = DB::table('alp_files')
                    ->where('category', $category)
                    ->where('filename', $filename)
                    ->exists();
                if (! $exists) {
                    $baseSlug = Str::slug(pathinfo($filename, PATHINFO_FILENAME)) ?: 'alp-file';
                    $slug = $baseSlug;
                    $suffix = 2;
                    while (DB::table('alp_files')->where('slug', $slug)->exists()) {
                        $slug = $baseSlug.'-'.$suffix;
                        $suffix++;
                    }
                    DB::table('alp_files')->insert([
                        'category' => $category,
                        'filename' => $filename,
                        'display_name' => pathinfo($filename, PATHINFO_FILENAME),
                        'slug' => $slug,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            $metadata = DB::table('alp_files')->where('category', $category)->get()->keyBy('filename');
            $files[$category] = collect(Storage::disk('local')->files('alp/'.$category))
                ->map(fn ($path) => [
                    'name' => basename($path),
                    'size' => Storage::disk('local')->size($path),
                    'updated_at' => Storage::disk('local')->lastModified($path),
                    'display_name' => $metadata->get(basename($path))->display_name ?? basename($path),
                    'slug' => $metadata->get(basename($path))->slug ?? null,
                    'is_active' => $metadata->get(basename($path))->is_active ?? true,
                    'metadata_id' => $metadata->get(basename($path))->id ?? null,
                ])
                ->sortBy('name')
                ->values()
                ->all();
        }

        return view('shared.alp-downloads', [
            'categories' => self::CATEGORIES,
            'files' => $files,
            'downloadTokenConfigured' => DB::table('alp_download_tokens')->exists(),
            'assessmentForms' => [
                'pendaftaran-siswa' => 'Formulir Pendaftaran Siswa',
                'pendaftaran-staff-guru' => 'Formulir Pendaftaran Staff/Guru',
                'pendaftaran-akun-admin' => 'Formulir Pendaftaran Akun Admin',
                'pendaftaran-akun-orang-tua' => 'Formulir Pendaftaran Akun Orang Tua',
            ],
        ]);
    }

    public function generateToken(Request $request)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $token = 'ALP-'.Str::upper(Str::random(12));
        DB::table('alp_download_tokens')->delete();
        DB::table('alp_download_tokens')->insert([
            'token_hash' => Hash::make($token),
            'generated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Token ALP baru: '.$token,
        ]);
    }

    public function pull(Request $request)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $data = $request->validate([
            'category' => ['required', 'in:assessment,laporan,printout'],
            'slug' => ['required', 'string', 'max:150'],
            'token' => ['required', 'string'],
        ]);

        $storedToken = DB::table('alp_download_tokens')->first();
        abort_if(! $storedToken || ! Hash::check($data['token'], $storedToken->token_hash), 422, 'Token ALP tidak valid.');

        $file = DB::table('alp_files')
            ->where('category', $data['category'])
            ->where('slug', $data['slug'])
            ->where('is_active', 1)
            ->first();
        abort_if(! $file, 404, 'File ALP aktif dengan slug tersebut tidak ditemukan.');

        return redirect()->route('alp.download', [
            'category' => $file->category,
            'filename' => $file->filename,
        ]);
    }

    public function updateFile(Request $request, int $id)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:alp_files,slug,'.$id],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $file = DB::table('alp_files')->where('id', $id)->first();
        abort_if(! $file, 404);
        DB::table('alp_files')->where('id', $id)->update([
            'display_name' => $data['display_name'],
            'slug' => $data['slug'],
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Metadata file ALP diperbarui.']);
    }

    public function destroyFile(Request $request, int $id)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $file = DB::table('alp_files')->where('id', $id)->first();
        abort_if(! $file, 404);

        $path = 'alp/'.$file->category.'/'.$file->filename;
        Storage::disk('local')->delete($path);
        DB::table('alp_files')->where('id', $id)->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'File ALP berhasil dihapus.']);
    }

    public function upload(Request $request, string $category)
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);
        abort_unless(array_key_exists($category, self::CATEGORIES), 404);

        $data = Validator::make($request->all(), [
            'alp_file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:15360'],
        ])->validate();

        $originalName = $data['alp_file']->getClientOriginalName();
        $storedName = Str::uuid().'.'.$data['alp_file']->getClientOriginalExtension();
        $path = $data['alp_file']->storeAs('alp/'.$category, $storedName, 'local');
        abort_if(! $path, 500, 'File ALP gagal disimpan.');

        $slug = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'alp-file';
        $baseSlug = $slug;
        $suffix = 2;
        while (DB::table('alp_files')->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        DB::table('alp_files')->insert([
            'category' => $category,
            'filename' => $storedName,
            'display_name' => pathinfo($originalName, PATHINFO_FILENAME),
            'slug' => $slug,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'File ALP berhasil diunggah.']);
    }

    public function assessmentForm(Request $request, string $form): Response
    {
        abort_unless(app(PermissionService::class)->isSuperAdmin($request->user()), 403);

        $forms = [
            'pendaftaran-siswa' => 'Formulir Pendaftaran Siswa',
            'pendaftaran-staff-guru' => 'Formulir Pendaftaran Staff/Guru',
            'pendaftaran-akun-admin' => 'Formulir Pendaftaran Akun Admin',
            'pendaftaran-akun-orang-tua' => 'Formulir Pendaftaran Akun Orang Tua',
        ];
        abort_if(! array_key_exists($form, $forms), 404);

        $pdf = Pdf::loadView('shared.alp-assessment-form', [
            'title' => $forms[$form],
            'formCode' => $form,
        ])->setPaper('a4', 'portrait');

        return $pdf->download(str_replace('-', '_', $form).'.pdf');
    }

    public function download(Request $request, string $category, string $filename): BinaryFileResponse
    {
        abort_unless(array_key_exists($category, self::CATEGORIES), 404);

        $safeFilename = basename($filename);
        abort_if($safeFilename !== $filename, 404);

        $path = 'alp/'.$category.'/'.$safeFilename;
        abort_unless(Storage::disk('local')->exists($path), 404);
        $metadata = DB::table('alp_files')->where('category', $category)->where('filename', $safeFilename)->first();
        abort_if($metadata && ! (bool) $metadata->is_active, 403);

        $absolutePath = Storage::disk('local')->path($path);
        return response()->download($absolutePath, $safeFilename);
    }
}
