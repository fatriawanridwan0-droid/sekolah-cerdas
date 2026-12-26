<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Notify
{
    public static function send(int $userId, string $title, ?string $body = null, ?string $link = null, string $type = 'info', array $data = []): void
    {
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => empty($data) ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'link' => $link,
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public static function sendMany(array $userIds, string $title, ?string $body = null, ?string $link = null, string $type = 'info', array $data = []): void
    {
        $now = now();
        $rows = [];
        foreach (array_unique(array_filter(array_map('intval', $userIds))) as $userId) {
            $rows[] = [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => empty($data) ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'link' => $link,
                'is_read' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('notifications')->insert($chunk);
        }
    }
}
