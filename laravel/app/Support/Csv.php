<?php

namespace App\Support;

class Csv
{
    private static function escape($value): string
    {
        $text = $value === null ? '' : (string) $value;
        return preg_match('/[";\r\n]/', $text) ? '"'.str_replace('"', '""', $text).'"' : $text;
    }

    public static function response(string $filename, array $header, array $rows)
    {
        $lines = [implode(';', array_map([self::class, 'escape'], $header))];
        foreach ($rows as $row) {
            $lines[] = implode(';', array_map([self::class, 'escape'], array_values($row)));
        }
        return response("\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
