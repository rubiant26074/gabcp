<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateDailyFixedTasksCommand extends Command
{
    protected $signature = 'tasks:generate-daily {--date= : Tanggal target (YYYY-MM-DD)}';

    protected $description = 'Generate tugas harian secara idempoten dari template fixed_schedules.';

    public function handle(GenerateDailyFixedTasksAction $action): int
    {
        $dateOption = $this->option('date');
        $targetDate = $dateOption ? Carbon::parse((string) $dateOption) : now();

        $result = $action->execute($targetDate);

        $this->info(sprintf(
            'Generate jadwal tetap untuk %s selesai. Dibuat: %d, Dilewati: %d.',
            $result['date'],
            $result['created_count'],
            $result['skipped_count'],
        ));

        return self::SUCCESS;
    }
}
