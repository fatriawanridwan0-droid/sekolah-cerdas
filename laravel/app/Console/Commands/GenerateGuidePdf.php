<?php

namespace App\Console\Commands;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;

class GenerateGuidePdf extends Command
{
    protected $signature = 'docs:pdf {--output= : Lokasi file keluaran (default: docs/PANDUAN_APLIKASI_SEKOLAH_CERDAS.pdf)}';

    protected $description = 'Membuat panduan aplikasi dalam bentuk PDF.';

    public function handle(): int
    {
        $pdf = Pdf::loadView('docs.panduan-pdf', [
            'generatedAt' => now(),
            'portalUrl' => config('app.url'),
        ])->setPaper('a4');
        $out = $this->option('output') ?: base_path('../docs/PANDUAN_APLIKASI_SEKOLAH_CERDAS.pdf');
        $dir = dirname($out);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($out, $pdf->output());
        $this->info("Panduan PDF dibuat: {$out} (".filesize($out).' byte)');
        return self::SUCCESS;
    }
}
