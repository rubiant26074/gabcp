<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class DatabaseBackupService
{
    /**
     * Urutan tabel dari parent ke child untuk menjaga integritas foreign key.
     *
     * @var list<string>
     */
    private const TABLES_ORDER = [
        'roles',
        'permissions',
        'role_permission',
        'users',
        'locations',
        'assets',
        'manpowers',
        'manpower_leaves',
        'fixed_schedules',
        'fixed_schedule_checklists',
        'tasks',
        'task_checklists',
        'task_evidences',
        'task_materials',
        'service_tickets',
        'app_notifications',
        'notification_settings',
        'activity_logs',
    ];

    /**
     * @return array<string, int>
     */
    public function getSummary(): array
    {
        $summary = [];

        foreach (self::TABLES_ORDER as $table) {
            $summary[$table] = Schema::hasTable($table)
                ? DB::table($table)->count()
                : 0;
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function createBackupPayload(): array
    {
        $tables = [];

        foreach (self::TABLES_ORDER as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->values()
                ->all();

            $tables[$table] = $rows;
        }

        $encodedTables = json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $checksum = hash('sha256', $encodedTables === false ? '' : $encodedTables);

        return [
            'app' => 'GA Monitoring',
            'version' => '1.0',
            'created_at' => now('Asia/Jakarta')->toIso8601String(),
            'db_driver' => DB::getDriverName(),
            'tables_order' => array_keys($tables),
            'checksum' => $checksum,
            'tables' => $tables,
        ];
    }

    /**
     * Memvalidasi payload backup dan melakukan restore penuh dalam transaksi.
     *
     * @param  array<string, mixed>  $payload
     * @return array{tables_restored: int, rows_restored: int}
     */
    public function restoreFromPayload(array $payload): array
    {
        if (($payload['app'] ?? null) !== 'GA Monitoring' || ! is_array($payload['tables'] ?? null)) {
            throw new InvalidArgumentException('Format file backup tidak valid atau bukan berasal dari aplikasi GA Monitoring.');
        }

        $tables = $payload['tables'];
        $expectedChecksum = (string) ($payload['checksum'] ?? '');
        $encodedTables = json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $actualChecksum = hash('sha256', $encodedTables === false ? '' : $encodedTables);

        if ($expectedChecksum === '' || ! hash_equals($expectedChecksum, $actualChecksum)) {
            throw new InvalidArgumentException('Checksum file backup tidak cocok. File mungkin rusak atau telah dimodifikasi.');
        }

        $tablesRestored = 0;
        $rowsRestored = 0;

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($tables, &$tablesRestored, &$rowsRestored): void {
                // Hapus data eksisting dari child ke parent
                foreach (array_reverse(self::TABLES_ORDER) as $table) {
                    if (array_key_exists($table, $tables) && Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                // Masukkan kembali data dari parent ke child
                foreach (self::TABLES_ORDER as $table) {
                    if (! array_key_exists($table, $tables) || ! Schema::hasTable($table)) {
                        continue;
                    }

                    $rows = $tables[$table];
                    if (! is_array($rows)) {
                        continue;
                    }

                    $tablesRestored++;

                    if ($rows === []) {
                        continue;
                    }

                    foreach (array_chunk($rows, 100) as $chunk) {
                        $normalizedChunk = array_map(
                            static fn (mixed $row): array => is_array($row) ? $row : (array) $row,
                            $chunk
                        );
                        DB::table($table)->insert($normalizedChunk);
                        $rowsRestored += count($normalizedChunk);
                    }
                }
            });
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Gagal memulihkan database: '.$e->getMessage(), 0, $e);
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return [
            'tables_restored' => $tablesRestored,
            'rows_restored' => $rowsRestored,
        ];
    }
}
