<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;

use Barryvdh\DomPDF\Facade\Pdf;

class GuideController extends Controller
{
    public function pdf()
    {
        $pdf = Pdf::loadView('docs.panduan-pdf', [
            'generatedAt' => now(),
            'portalUrl' => config('app.url'),
        ])->setPaper('a4');
        return $pdf->stream('panduan-sekolah-cerdas.pdf');
    }
}


