<?php

namespace App\Http\Controllers;

use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryFine;
use App\Models\LibraryLoan;
use App\Support\Audit;
use App\Support\LibraryService;
use App\Support\SimpleXlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryReportsController extends Controller
{
    public function __construct(private readonly LibraryService $library)
    {
    }

    public function index(Request $request)
    {
        $this->library->syncOverdueLoans();
        $data = $this->buildData($request, 10);

        return view('library.reports.index', $data);
    }

    public function exportPdf(Request $request)
    {
        $this->library->syncOverdueLoans();
        $data = $this->buildData($request, null);
        $data['generatedBy'] = auth()->user()?->full_name;
        $data['generatedAt'] = now();

        Audit::log($request, 'library.report.export_pdf', 'library_report', null, [
            'date_from' => $data['dateFrom'],
            'date_to' => $data['dateTo'],
        ]);

        $pdf = Pdf::loadView('library.reports.pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('laporan-perpustakaan-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportExcel(Request $request)
    {
        $this->library->syncOverdueLoans();
        $data = $this->buildData($request, null);
        $loans = $data['loans'];

        $classes = DB::table('classes')->pluck('name', 'id');

        $headers = ['No', 'Kode Anggota', 'Nama Siswa', 'Kelas', 'Jenis', 'Kode Buku', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo / Berakhir', 'Tanggal Kembali', 'Status'];
        $rows = [];
        foreach ($loans as $i => $loan) {
            $book = $loan->resolvedBook();
            $rows[] = [
                $i + 1,
                $loan->student?->identifier ?? '-',
                $loan->student?->full_name ?? '-',
                $loan->student?->class_id ? ($classes[$loan->student->class_id] ?? $loan->student->class_id) : '-',
                $loan->loan_type,
                $book?->id ? 'BK-'.str_pad((string) $book->id, 4, '0', STR_PAD_LEFT) : '-',
                $book?->title ?? '-',
                $loan->loan_date?->format('Y-m-d') ?? '-',
                $loan->loan_type === 'digital'
                    ? ($loan->expires_at?->format('Y-m-d H:i') ?? '-')
                    : ($loan->due_date?->format('Y-m-d') ?? 'Tanpa jatuh tempo'),
                $loan->return_date?->format('Y-m-d') ?? '-',
                $this->library->getLoanStatusLabel($loan->status),
            ];
        }

        Audit::log($request, 'library.report.export_excel', 'library_report', null, [
            'date_from' => $data['dateFrom'],
            'date_to' => $data['dateTo'],
            'rows' => count($rows),
        ]);

        return SimpleXlsx::downloadResponse(
            'laporan-perpustakaan-'.now()->format('Ymd-His').'.xlsx',
            'Laporan Peminjaman',
            $headers,
            $rows
        );
    }

    private function buildData(Request $request, ?int $limit): array
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $totalBooks = LibraryBook::where('status', 'active')->count();
        $totalPhysicalBooks = LibraryBook::where('status', 'active')->where('book_type', 'fisik')->count();
        $totalDigitalBooks = LibraryBook::where('status', 'active')->where('book_type', 'digital')->count();
        $totalCopies = LibraryCopy::count();
        $totalDigitalLicenses = (int) LibraryBook::where('status', 'active')->where('book_type', 'digital')->sum('digital_license_count');
        $activeLoans = LibraryLoan::where('status', 'active')->count();
        $returnedLoans = LibraryLoan::where('status', 'returned')->count();
        $overdueLoans = LibraryLoan::where('status', 'overdue')->count();
        $unpaidFines = (float) LibraryFine::where('status', 'unpaid')->sum('amount');
        $paidFines = (float) LibraryFine::where('status', 'paid')->sum('amount');

        $booksByStatus = LibraryBook::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $query = LibraryLoan::with(['student', 'copy.book', 'book', 'fine']);

        if ($dateFrom) {
            $query->whereDate('loan_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('loan_date', '<=', $dateTo);
        }
        if ($request->filled('loan_type')) {
            $query->where('loan_type', $request->input('loan_type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $query->latest('loan_date')->latest('id');
        $loans = $limit ? $query->take($limit)->get() : $query->get();

        return [
            'totalBooks' => $totalBooks,
            'totalPhysicalBooks' => $totalPhysicalBooks,
            'totalDigitalBooks' => $totalDigitalBooks,
            'totalCopies' => $totalCopies,
            'totalDigitalLicenses' => $totalDigitalLicenses,
            'activeLoans' => $activeLoans,
            'returnedLoans' => $returnedLoans,
            'overdueLoans' => $overdueLoans,
            'totalFines' => $unpaidFines,
            'unpaidFines' => $unpaidFines,
            'paidFines' => $paidFines,
            'booksByStatus' => $booksByStatus,
            'loans' => $loans,
            'recentLoans' => $loans,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }
}
