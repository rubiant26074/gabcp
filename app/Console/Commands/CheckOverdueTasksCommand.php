<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Task\CheckOverdueTasksAction;
use Illuminate\Console\Command;

class CheckOverdueTasksCommand extends Command
{
    protected $signature = 'tasks:check-overdue';

    protected $description = 'Periksa tugas yang mendekati batas waktu atau sudah melewati target selesai (overdue) dan kirim notifikasi.';

    public function handle(CheckOverdueTasksAction $action): int
    {
        $result = $action->execute();

        $this->info(sprintf(
            'Pemeriksaan tugas overdue selesai. Warning terkirim: %d, Overdue terkirim: %d.',
            $result['warning_sent'],
            $result['overdue_sent'],
        ));

        return self::SUCCESS;
    }
}
