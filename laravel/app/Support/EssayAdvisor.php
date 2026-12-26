<?php

namespace App\Support;

class EssayAdvisor
{
    /**
     * Rekomendasi skor esai berbasis cakupan kata kunci dari rubrik.
     * Rubrik dipisah dengan koma/titik koma/baris baru. Setiap frasa:
     * semua tokennya harus muncul di jawaban agar dianggap terpenuhi.
     * Hasil HANYA rekomendasi — guru tetap menentukan nilai akhir.
     */
    public static function recommend(string $answer, ?string $rubric, float $points): array
    {
        $answerNorm = self::normalize($answer);
        $phrases = self::phrases((string) $rubric);

        if ($phrases === []) {
            return [
                'score' => null,
                'note' => 'Rubrik/kata kunci kosong. Rekomendasi otomatis tidak tersedia; nilai manual oleh guru.',
                'found' => [],
                'missing' => [],
            ];
        }
        if ($answerNorm === '') {
            return [
                'score' => 0.0,
                'note' => 'Jawaban kosong. Kata kunci terpenuhi: 0/' . count($phrases) . '.',
                'found' => [],
                'missing' => $phrases,
            ];
        }

        $found = [];
        $missing = [];
        foreach ($phrases as $phrase) {
            $tokens = array_values(array_filter(explode(' ', self::normalize($phrase)), fn($t) => mb_strlen($t) > 2));
            if ($tokens === []) {
                continue;
            }
            $ok = true;
            foreach ($tokens as $tok) {
                if (!str_contains($answerNorm, $tok)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $found[] = $phrase;
            } else {
                $missing[] = $phrase;
            }
        }

        $total = count($found) + count($missing);
        $coverage = $total > 0 ? count($found) / $total : 0.0;
        $cosine = self::cosine($answerNorm, self::normalize(implode(' ', $phrases)));
        // Gabungan cakupan kata kunci (dominan) + kemiripan TF cosine terhadap rubrik.
        $blend = ($coverage * 0.65) + ($cosine * 0.35);
        $score = round($points * min(1.0, $blend), 2);
        $note = 'Kata kunci terpenuhi ' . count($found) . '/' . $total . ' (' . (int) round($coverage * 100) . '%); kemiripan kosinus TF terhadap rubrik ' . (int) round($cosine * 100) . '%.';
        if ($missing !== []) {
            $note .= ' Belum ditemukan: ' . implode('; ', array_slice($missing, 0, 8)) . '.';
        }
        $note .= ' Ini rekomendasi heuristik, wajib diperiksa guru sebelum nilai diterbitkan.';

        return ['score' => $score, 'note' => $note, 'found' => $found, 'missing' => $missing];
    }

    /** Kosinus TF sederhana antara jawaban dan teks referensi (rubrik). */
    private static function cosine(string $a, string $b): float
    {
        $tokens = fn(string $t) => array_values(array_filter(explode(' ', $t), fn($x) => mb_strlen($x) > 2));
        $ta = $tokens($a);
        $tb = $tokens($b);
        if ($ta === [] || $tb === []) {
            return 0.0;
        }
        $fa = array_count_values($ta);
        $fb = array_count_values($tb);
        $dot = 0.0;
        foreach ($fa as $tok => $n) {
            if (isset($fb[$tok])) {
                $dot += $n * $fb[$tok];
            }
        }
        $ma = 0.0;
        foreach ($fa as $n) {
            $ma += $n * $n;
        }
        $mb = 0.0;
        foreach ($fb as $n) {
            $mb += $n * $n;
        }
        $denom = sqrt($ma) * sqrt($mb);
        return $denom > 0 ? $dot / $denom : 0.0;
    }

    private static function phrases(string $rubric): array
    {
        $parts = preg_split('/[,;\n]+/u', $rubric) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '' && mb_strlen($p) >= 3) {
                // buang awalan seperti "kata kunci:" / label
                $p = preg_replace('/^(kata kunci|jawaban|kunci|rubrik|pedoman)\s*[:\-]\s*/iu', '', $p);
                if (trim($p) !== '') {
                    $out[] = trim($p);
                }
            }
        }
        return array_values(array_unique($out));
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $text = preg_replace('/\s+/u', ' ', trim((string) $text));
        return $text;
    }
}
