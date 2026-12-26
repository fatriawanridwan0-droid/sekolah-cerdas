<?php

namespace App\Support;

class AssignmentImport
{
    public static function extractText(string $path, string $originalName, ?string $mime = null): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $warning = null;
        $text = '';
        try {
            if (in_array($ext, ['txt','md','csv'])) {
                $text = (string) file_get_contents($path);
            } elseif ($ext === 'docx') {
                $text = self::extractDocx($path);
            } elseif ($ext === 'pdf') {
                $text = self::extractPdfBasic($path);
                if (trim($text) === '' && !\App\Support\Settings::bool('ocr_enabled', true)) {
                    $warning = 'Fitur OCR sedang dimatikan oleh Super Admin. Tempel teks soal secara manual.';
                } elseif (trim($text) === '') {
                    $ocr = self::ocrPdfScan($path);
                    $text = $ocr['text'];
                    $warning = $ocr['warning'] ?: 'PDF tidak berisi teks langsung; hasil berikut dari OCR halaman hasil pindai (periksa kembali).';
                }
            } elseif (in_array($ext, ['jpg','jpeg','png','gif','webp','bmp'])) {
                if (!\App\Support\Settings::bool('ocr_enabled', true)) {
                    $warning = 'Fitur OCR sedang dimatikan oleh Super Admin. Tempel teks hasil OCR manual pada kolom teks.';
                } else {
                    $ocr = self::ocrImage($path);
                    $text = $ocr['text'];
                    $warning = $ocr['warning'];
                }
            } else {
                $warning = 'Format belum didukung untuk ekstraksi otomatis. Silakan tempel teks soal secara manual.';
            }
        } catch (\Throwable $e) {
            $warning = 'Gagal membaca dokumen: ' . $e->getMessage();
        }
        $text = trim(preg_replace("/\r\n?/", "\n", (string)$text));
        return ['text' => $text, 'warning' => $warning];
    }

    private static function ocrImage(string $path): array
    {
        $exe = env('TESSERACT_PATH', 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe');
        if (!is_file($exe)) {
            return ['text' => '', 'warning' => 'Engine OCR (Tesseract) tidak ditemukan di server (' . $exe . '). Atur TESSERACT_PATH atau tempel teks hasil OCR manual.'];
        }
        try {
            $process = new \Symfony\Component\Process\Process([$exe, $path, 'stdout', '-l', 'ind+eng', '--psm', '6']);
            $process->setTimeout(120);
            $process->run();
            $out = trim($process->getOutput());
            if ($out === '') {
                return ['text' => '', 'warning' => 'OCR tidak menemukan teks pada gambar. Pastikan gambar jelas/tidak miring, atau tempel teks secara manual.'];
            }
            return ['text' => $out, 'warning' => null];
        } catch (\Throwable $e) {
            return ['text' => '', 'warning' => 'OCR gagal dijalankan: ' . $e->getMessage() . '. Tempel teks secara manual.'];
        }
    }

    private static function ocrPdfScan(string $path): array
    {
        $ppm = env('PDFTOPPM_PATH', 'C:\\Users\\Admin\\AppData\\Local\\Microsoft\\WinGet\\Packages\\oschwartz10612.Poppler_Microsoft.Winget.Source_8wekyb3d8bbwe\\poppler-26.09.0\\Library\\bin\\pdftoppm.exe');
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'scu_pdf_' . uniqid();
        if (!@mkdir($dir, 0777, true) && !is_dir($dir)) {
            return ['text' => '', 'warning' => 'Gagal membuat folder sementara untuk OCR PDF scan.'];
        }
        try {
            $process = new \Symfony\Component\Process\Process([$ppm, '-png', '-r', '200', $path, $dir . DIRECTORY_SEPARATOR . 'page']);
            $process->setTimeout(180);
            $process->run();
            if (!$process->isSuccessful()) {
                return ['text' => '', 'warning' => 'Rasterisasi PDF scan gagal (pdftoppm). Pastikan Poppler terpasang atau atur PDFTOPPM_PATH; atau tempel teks manual.'];
            }
            $pages = glob($dir . DIRECTORY_SEPARATOR . 'page*.png') ?: [];
            sort($pages);
            $pages = array_slice($pages, 0, 20);
            $parts = [];
            foreach ($pages as $i => $img) {
                $ocr = self::ocrImage($img);
                if ($ocr['text'] !== '') {
                    $parts[] = $ocr['text'];
                }
                if ($i === 0 && $ocr['warning'] !== null && $ocr['text'] === '') {
                    return ['text' => '', 'warning' => $ocr['warning']];
                }
            }
            return ['text' => trim(implode("\n\n", $parts)), 'warning' => $parts === [] ? 'OCR PDF scan tidak menemukan teks. Periksa kualitas pindaian atau tempel teks manual.' : null];
        } catch (\Throwable $e) {
            return ['text' => '', 'warning' => 'OCR PDF scan gagal: ' . $e->getMessage()];
        } finally {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) { @unlink($f); }
            @rmdir($dir);
        }
    }

    private static function extractDocx(string $path): string
    {
        if (!class_exists('ZipArchive')) return '';
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return '';
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (!$xml) return '';
        $xml = preg_replace('/<w:p[^>]*>/', "\n", $xml);
        $xml = preg_replace('/<w:tab[^>]*>/', "\t", $xml);
        $xml = preg_replace('/<[^>]+>/', '', $xml);
        $xml = html_entity_decode($xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $lines = array_map(fn($l)=>trim(preg_replace('/\s+/u',' ', $l)), preg_split("/\n/", $xml));
        $lines = array_values(array_filter($lines, fn($l)=>$l !== ''));
        return implode("\n", $lines);
    }

    private static function extractPdfBasic(string $path): string
    {
        $content = @file_get_contents($path);
        if (!$content) return '';
        $text = '';
        // basic extraction: grab text in parentheses in text streams
        if (preg_match_all('/\((.*?)\)\s*(Tj|TJ)/s', $content, $matches)) {
            foreach ($matches[1] as $m) {
                $m = stripcslashes($m);
                $m = preg_replace('/[^\P{C}\n\t]/u', '', $m);
                $text .= $m . "\n";
            }
        }
        // fallback: decode simple streams
        if (trim($text) === '' && preg_match_all('/stream\s*(.*?)\s*endstream/s', $content, $streams)) {
            foreach ($streams[1] as $s) {
                $decoded = @gzuncompress($s);
                if ($decoded === false) $decoded = @gzdecode($s);
                if ($decoded === false) $decoded = $s;
                if (preg_match_all('/\((.*?)\)\s*Tj/s', $decoded, $m2)) {
                    foreach ($m2[1] as $t) $text .= stripcslashes($t) . "\n";
                }
            }
        }
        $text = preg_replace('/\n{3,}/', "\n\n", trim($text));
        return $text;
    }

    public static function parseQuestions(string $text): array
    {
        $lines = preg_split("/\n/", str_replace(["\r\n", "\r"], "\n", $text));
        $questions = [];
        $current = null;
        $optionBuffer = [];
        $lastOptionIndex = null;

        $flush = function () use (&$questions, &$current, &$optionBuffer, &$lastOptionIndex) {
            if (!$current) return;
            $prompt = trim($current['prompt'] ?? '');
            if ($prompt === '') { $current = null; $optionBuffer = []; $lastOptionIndex = null; return; }
            $opts = [];
            $correct = strtoupper(trim((string)($current['answer_key'] ?? '')));
            foreach ($optionBuffer as $i => $opt) {
                $key = $opt['key'];
                $opts[] = [
                    'text' => $opt['text'],
                    'is_correct' => ($correct !== '' && strtoupper($key) === $correct) ? 1 : 0,
                ];
            }
            $type = count($opts) >= 2 ? 'mcq' : 'essay';
            $questions[] = [
                'type' => $type,
                'prompt' => $prompt,
                'points' => 1,
                'rubric' => $type === 'essay' ? ($current['answer_key'] ?? '') : '',
                'options' => $opts,
            ];
            $current = null; $optionBuffer = []; $lastOptionIndex = null;
        };

        foreach ($lines as $raw) {
            $line = trim($raw);
            if ($line === '') continue;

            if (preg_match('/^(?:soal\s*)?(\d+)[\).:\-]\s*(.+)$/iu', $line, $m)) {
                $flush();
                $current = ['prompt' => $m[2], 'answer_key' => ''];
                continue;
            }
            if (preg_match('/^([A-Ea-e])[\).]\s*(.+)$/u', $line, $m)) {
                if (!$current) $current = ['prompt' => '', 'answer_key' => ''];
                $optionBuffer[] = ['key' => strtoupper($m[1]), 'text' => trim($m[2])];
                $lastOptionIndex = count($optionBuffer) - 1;
                continue;
            }
            if (preg_match('/^(?:jawaban|kunci(?:\s*jawaban)?|answer)\s*[:\-]\s*([A-Ea-e])\b/iu', $line, $m)) {
                if (!$current) $current = ['prompt' => '', 'answer_key' => ''];
                $current['answer_key'] = strtoupper($m[1]);
                continue;
            }
            if (preg_match('/^(?:jawaban|kunci(?:\s*jawaban)?|rubrik|pedoman)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                if (!$current) $current = ['prompt' => '', 'answer_key' => ''];
                $current['answer_key'] = trim($m[1]);
                continue;
            }

            // continuation line
            if ($lastOptionIndex !== null && $current && !preg_match('/^\d+[\).]/', $line)) {
                $optionBuffer[$lastOptionIndex]['text'] .= ' ' . $line;
            } elseif ($current) {
                $current['prompt'] .= "\n" . $line;
            } else {
                // text before first numbered question -> ignore as header
            }
        }
        $flush();

        // fallback: if no numbered questions found but there is text, create one essay prompt
        if (empty($questions) && trim($text) !== '') {
            $questions[] = ['type' => 'essay', 'prompt' => trim($text), 'points' => 1, 'rubric' => '', 'options' => []];
        }
        return $questions;
    }
}
