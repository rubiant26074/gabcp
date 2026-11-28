<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\System\ResetDatabaseAction;
use Illuminate\Console\Command;

class ResetDatabaseCommand extends Command
{
    protected $signature = 'app:reset-data {--force : Jalankan reset tanpa prompt konfirmasi interaktif}';

    protected $description = 'Mereset seluruh data manpower, jadwal tetap, dan tugas kembali ke 0 (akun users tetap dipertahankan)';

    public function handle(ResetDatabaseAction $action): int
    {
        if (! $this->option('force') && ! $this->confirm('Semua data manpower, jadwal tetap, dan tugas akan dihapus permanen. Lanjutkan?')) {
            $this->info('Reset database dibatalkan.');

            return self::SUCCESS;
        }

        $counts = $action->execute();

        $this->info(
            "Database berhasil direset ke 0. Dihapus: {$counts['manpowers_deleted']} manpower, {$counts['fixed_schedules_deleted']} jadwal tetap, {$counts['tasks_deleted']} tugas."
        );

        return self::SUCCESS;
    }
}
