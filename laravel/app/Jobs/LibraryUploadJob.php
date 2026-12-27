<?php

namespace App\Jobs;

use App\Models\LibraryBook;
use App\Models\LibraryUploadJob as LibraryUploadRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LibraryUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public readonly int $uploadJobId)
    {
    }

    public function handle(): void
    {
        $record = LibraryUploadRecord::find($this->uploadJobId);
        if (! $record) {
            Log::warning('LibraryUploadJob: record tidak ditemukan', ['id' => $this->uploadJobId]);

            return;
        }
        if ($record->status === 'completed') {
            return;
        }

        $record->status = 'processing';
        $record->error = null;
        $record->save();

        $disk = Storage::disk('local');
        $tempPath = $record->temp_path;

        try {
            if (! $disk->exists($tempPath)) {
                throw new \RuntimeException('Berkas sementara tidak ditemukan. Silakan unggah ulang.');
            }

            $metadata = is_array($record->metadata) ? $record->metadata : [];
            $ext = strtolower(pathinfo($record->original_name, PATHINFO_EXTENSION) ?: pathinfo($tempPath, PATHINFO_EXTENSION));
            $base = Str::slug(pathinfo($record->original_name, PATHINFO_FILENAME)) ?: 'buku-digital';
            $base = substr($base, 0, 80);
            $finalName = $base.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).($ext ? '.'.$ext : '');
            $destination = 'library/uploads/'.$finalName;

            if (! $disk->move($tempPath, $destination)) {
                throw new \RuntimeException('Gagal memindahkan berkas ke penyimpanan buku digital.');
            }

            $size = $disk->size($destination);

            $targetClasses = $metadata['target_classes'] ?? ['all'];
            if (is_array($targetClasses)) {
                $targetClasses = array_values(array_filter(array_map('strval', $targetClasses), fn ($v) => $v !== ''));
                if ($targetClasses === []) {
                    $targetClasses = ['all'];
                }
                $targetClasses = json_encode($targetClasses, JSON_UNESCAPED_UNICODE);
            }

            $book = LibraryBook::create([
                'title' => $metadata['title'] ?? pathinfo($record->original_name, PATHINFO_FILENAME),
                'author' => $metadata['author'] ?? null,
                'publisher' => $metadata['publisher'] ?? null,
                'isbn' => ($metadata['isbn'] ?? '') !== '' ? $metadata['isbn'] : null,
                'category' => $metadata['category'] ?? null,
                'description' => $metadata['description'] ?? null,
                'book_type' => 'digital',
                'status' => 'active',
                'loan_policy' => $metadata['loan_policy'] ?? 'returnable',
                'physical_copy_count' => 0,
                'digital_license_count' => max(1, (int) ($metadata['digital_license_count'] ?? 1)),
                'fine_per_day' => 0,
                'fine_enabled' => false,
                'target_classes' => $targetClasses,
                'download_policy' => $metadata['download_policy'] ?? 'allow',
                'digital_file_path' => $destination,
                'digital_file_name' => $record->original_name,
                'digital_file_size' => $size,
                'created_by' => $record->user_id,
                'updated_by' => $record->user_id,
            ]);

            $record->status = 'completed';
            $record->book_id = $book->id;
            $record->completed_at = now();
            $record->error = null;
            $record->save();

            Log::info('LibraryUploadJob selesai', ['upload_job_id' => $record->id, 'book_id' => $book->id]);
        } catch (\Throwable $e) {
            Log::error('LibraryUploadJob gagal: '.$e->getMessage(), ['upload_job_id' => $record->id]);

            $record->status = 'failed';
            $record->error = Str::limit($e->getMessage(), 1000);
            $record->save();
        }
    }

    public function failed(\Throwable $exception): void
    {
        $record = LibraryUploadRecord::find($this->uploadJobId);
        if ($record && $record->status !== 'completed') {
            $record->status = 'failed';
            $record->error = Str::limit('Antrean gagal: '.$exception->getMessage(), 1000);
            $record->save();
        }
        Log::error('LibraryUploadJob failed(): '.$exception->getMessage(), ['upload_job_id' => $this->uploadJobId]);
    }
}
