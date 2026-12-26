<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledAssignments extends Command
{
    protected $signature = 'assignments:publish-scheduled';
    protected $description = 'Terbitkan tugas terjadwal yang waktunya sudah tiba';

    public function handle(): int
    {
        $now = now();
        $rows = DB::table('assignments')
            ->where('status', 'scheduled')
            ->where('is_published', 0)
            ->whereNotNull('publish_at')
            ->where('publish_at', '<=', $now)
            ->get();
        $count = 0;
        foreach ($rows as $a) {
            DB::table('assignments')->where('id', $a->id)->update([
                'is_published' => 1,
                'status' => 'published',
                'published_at' => $now,
                'updated_at' => $now,
            ]);
            $count++;
        }
        $this->info("Published: {$count}");
        return self::SUCCESS;
    }
}
