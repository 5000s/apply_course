<?php

namespace App\Console\Commands;

use App\Services\TempMemberPurger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeTempMembers extends Command
{
    protected $signature = 'members:purge-temp
                            {--days=7 : ลบเฉพาะที่สร้างมานานกว่ากี่วัน}
                            {--force : ลบจริง (ไม่ใส่ = แสดงจำนวนเฉยๆ ไม่ลบ)}';

    protected $description = 'Soft delete temporary members (is_temp = 1) that have no applications and were created more than N days ago';

    public function handle(TempMemberPurger $purger): int
    {
        $days = (int) $this->option('days');
        $dryRun = !$this->option('force');

        $count = $purger->purge($days > 0 ? $days : TempMemberPurger::DEFAULT_DAYS, $dryRun);

        if ($dryRun) {
            $this->info("[dry-run] {$count} temporary member(s) would be soft deleted. Re-run with --force to delete.");
        } else {
            $this->info("{$count} temporary member(s) soft deleted.");
            Log::info("members:purge-temp soft deleted {$count} temporary member(s) older than {$days} days");
        }

        return self::SUCCESS;
    }
}
