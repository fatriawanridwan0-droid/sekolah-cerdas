<?php

namespace App\Http\Controllers;

use App\Models\LibrarySetting;
use App\Support\Audit;
use App\Support\LibraryService;
use Illuminate\Http\Request;

class LibrarySettingsController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index()
    {
        $settings = LibrarySetting::where('module', 'library')->orderBy('id')->get()->keyBy('key');

        $groups = [
            'Buku Fisik & Denda' => [
                'physical_loan_duration_days' => ['label' => 'Durasi peminjaman (hari)', 'type' => 'number'],
                'physical_fine_per_day' => ['label' => 'Denda per hari (Rp)', 'type' => 'number'],
                'physical_fine_max' => ['label' => 'Maksimum denda per pinjam (Rp)', 'type' => 'number'],
                'physical_fine_enabled' => ['label' => 'Aktifkan denda buku fisik', 'type' => 'bool'],
                'physical_allow_indefinite_loan' => ['label' => 'Izinkan peminjaman tanpa jatuh tempo', 'type' => 'bool'],
                'physical_indefinite_requires_approval' => ['label' => 'Peminjaman tanpa jatuh tempo butuh persetujuan', 'type' => 'bool'],
                'physical_late_status_enabled' => ['label' => 'Tandai keterlambatan otomatis', 'type' => 'bool'],
            ],
            'Buku Digital' => [
                'digital_access_duration_days' => ['label' => 'Durasi akses (hari)', 'type' => 'number'],
                'digital_allow_download' => ['label' => 'Izinkan unduh buku digital (global)', 'type' => 'bool'],
                'digital_auto_approve' => ['label' => 'Setujui otomatis peminjaman digital', 'type' => 'bool'],
            ],
            'Keanggotaan' => [
                'library_access_expire_months' => ['label' => 'Masa tunggu pencabutan akses (bulan)', 'type' => 'number'],
            ],
        ];

        return view('library.settings.index', compact('settings', 'groups'));
    }

    public function update(Request $request)
    {
        $input = $request->except(['_token', '_method']);

        $allowed = [
            'physical_loan_duration_days' => ['integer', 'min:1', 'max:365'],
            'physical_fine_per_day' => ['numeric', 'min:0', 'max:100000000'],
            'physical_fine_max' => ['numeric', 'min:0', 'max:1000000000'],
            'physical_fine_enabled' => ['boolean'],
            'physical_allow_indefinite_loan' => ['boolean'],
            'physical_indefinite_requires_approval' => ['boolean'],
            'physical_late_status_enabled' => ['boolean'],
            'digital_access_duration_days' => ['integer', 'min:1', 'max:365'],
            'digital_allow_download' => ['boolean'],
            'digital_auto_approve' => ['boolean'],
            'library_access_expire_months' => ['integer', 'min:0', 'max:120'],
        ];

        $rules = [];
        foreach ($allowed as $key => $constraints) {
            if (in_array('boolean', $constraints, true)) {
                $rules[$key] = 'nullable|boolean';
            } else {
                $rules[$key] = 'required|'.implode('|', $constraints);
            }
        }
        $validated = $request->validate($rules);
        $userId = auth()->id();

        foreach ($allowed as $key => $constraints) {
            if (in_array('boolean', $constraints, true)) {
                $value = $request->boolean($key) ? '1' : '0';
            } else {
                $value = $validated[$key];
            }
            $this->library->setSetting($key, $value, null, $userId);
        }

        Audit::log($request, 'library.settings.updated', 'library_setting', null, [
            'keys' => array_keys($allowed),
        ]);

        return redirect()->route('library.settings.index')->with('success', 'Pengaturan perpustakaan berhasil disimpan.');
    }
}
