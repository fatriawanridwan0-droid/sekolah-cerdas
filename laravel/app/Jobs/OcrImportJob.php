<?php

namespace App\Jobs;

use App\Support\AssignmentImport;
use App\Support\JobRun;
use App\Support\Notify;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OcrImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int,int> */
    public array $backoff = [10, 60, 300];

    public function __construct(
        public string $storedPath,
        public string $originalName,
        public ?int $actorId = null,
        public ?int $runId = null
    ) {
    }

    public function handle(): void
    {
        if ($this->runId) {
            JobRun::markProcessing($this->runId);
        }
        try {
            if (!Settings::bool('ocr_enabled', true)) {
                throw new \RuntimeException('Fitur OCR sedang dimatikan oleh Super Admin.');
            }
            $absPath = Storage::disk('uploads')->path($this->storedPath);
            $extracted = AssignmentImport::extractText($absPath, $this->originalName);
            $text = trim((string) ($extracted['text'] ?? ''));
            if ($text === '') {
                throw new \RuntimeException($extracted['warning'] ?: 'Tidak ada teks yang terbaca dari dokumen.');
            }
            $questions = AssignmentImport::parseQuestions($text);

            $textRel = 'assignment-imports/extracted/run-' . ($this->runId ?? 'x') . '-' . uniqid() . '.txt';
            Storage::disk('uploads')->put($textRel, $text);

            $result = [
                'chars' => mb_strlen($text),
                'questions' => count($questions),
                'text_path' => $textRel,
                'original_name' => $this->originalName,
            ];
            if ($this->runId) {
                JobRun::markSucceeded($this->runId, $result);
            }
            if ($this->actorId) {
                Notify::send(
                    $this->actorId,
                    'OCR Massal Selesai: ' . $this->originalName,
                    "OCR selesai. Terdeteksi " . count($questions) . " soal dari dokumen \"{$this->originalName}\". Buka halaman Import Soal untuk membuat pratinjau tugas.",
                    '/teacher/assignments/import?run=' . ($this->runId ?? ''),
                    'ocr_import_done',
                    ['run_id' => $this->runId, 'questions' => count($questions)]
                );
            }
        } catch (\Throwable $e) {
            if ($this->runId) {
                JobRun::markFailed($this->runId, $e);
            }
            Log::warning('ocr_import_job_failed', ['run_id' => $this->runId, 'file' => $this->originalName, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * @return array{run_id:int|null,created:bool}
     */
    public static function dispatchUnique(string $storedPath, string $originalName, ?int $actorId = null): array
    {
        $dedupe = 'ocr_import:' . substr(md5($storedPath . '|' . $originalName), 0, 12);
        $claim = JobRun::claim('ocr_import', $dedupe, [
            'stored_path' => $storedPath,
            'original_name' => $originalName,
        ], null, null, $actorId);
        if (! $claim['created']) {
            return $claim;
        }
        static::dispatch($storedPath, $originalName, $actorId, $claim['run_id']);
        return $claim;
    }
}
