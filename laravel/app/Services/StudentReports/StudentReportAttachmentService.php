<?php

namespace App\Services\StudentReports;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StudentReportAttachmentService
{
    private const MEDIA_TYPES = [
        'image/jpeg' => ['image', 'jpg'],
        'image/png' => ['image', 'png'],
        'image/webp' => ['image', 'webp'],
        'video/mp4' => ['video', 'mp4'],
        'video/webm' => ['video', 'webm'],
        'application/pdf' => ['document', 'pdf'],
        'application/msword' => ['document', 'doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['document', 'docx'],
        'text/plain' => ['document', 'txt'],
    ];

    public function storeMany(array $files, int $reportId, ?int $messageId, int $userId): array
    {
        $storedPaths = [];

        try {
            foreach ($files as $file) {
                if (!$file instanceof UploadedFile || !$file->isValid()) {
                    throw ValidationException::withMessages(['attachments' => 'Salah satu lampiran gagal diunggah. Silakan coba kembali.']);
                }

                $mime = strtolower((string) $file->getMimeType());
                if (!isset(self::MEDIA_TYPES[$mime])) {
                    throw ValidationException::withMessages(['attachments' => 'Jenis file lampiran tidak didukung.']);
                }

                [$mediaType, $extension] = self::MEDIA_TYPES[$mime];
                $directory = "student-reports/{$reportId}";
                $storagePath = "{$directory}/" . Str::uuid() . ".{$extension}";
                $storedPath = $file->storeAs($directory, basename($storagePath), 'local');
                if ($storedPath === false) {
                    throw new RuntimeException('Lampiran tidak dapat disimpan. Silakan coba kembali.');
                }
                $storedPaths[] = $storedPath;

                DB::table('student_report_attachments')->insert([
                    'report_id' => $reportId,
                    'message_id' => $messageId,
                    'uploaded_by' => $userId,
                    'storage_path' => $storedPath,
                    'media_type' => $mediaType,
                    'mime_type' => $mime,
                    'extension' => $extension,
                    'size_bytes' => (int) $file->getSize(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $storedPaths;
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function deleteStorageFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
