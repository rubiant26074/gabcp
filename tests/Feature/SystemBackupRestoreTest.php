<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SystemBackupRestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_backup_and_restore_endpoints(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Manpower]);

        $this->actingAs($staff)
            ->get(route('system.backup.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('system.backup.download'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('system.restore'), [
                'backup_file' => UploadedFile::fake()->createWithContent('backup.json', '{}'),
                'confirmation' => 'RESTORE',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_download_and_restore_database_backup(): void
    {
        $admin = User::factory()->admin()->create();
        $location = Location::query()->create([
            'name' => 'Ruang Panel Utama',
            'is_active' => true,
        ]);
        $manpower = Manpower::factory()->create([
            'name' => 'Budi Teknisi',
            'is_active' => true,
        ]);

        // 1. Buka halaman backup & restore
        $this->actingAs($admin)
            ->get(route('system.backup.index'))
            ->assertOk()
            ->assertSee('Backup & Restore Database');

        // 2. Download backup JSON
        $downloadResponse = $this->actingAs($admin)
            ->post(route('system.backup.download'))
            ->assertOk();

        $jsonContent = $downloadResponse->streamedContent();
        $decoded = json_decode($jsonContent, true);

        $this->assertIsArray($decoded);
        $this->assertSame('GA Monitoring', $decoded['app'] ?? null);
        $this->assertNotEmpty($decoded['checksum'] ?? null);
        $this->assertArrayHasKey('locations', $decoded['tables'] ?? []);
        $this->assertArrayHasKey('manpowers', $decoded['tables'] ?? []);

        // 3. Hapus & ubah data setelah backup dibuat
        Location::query()->whereKey($location->id)->delete();
        Manpower::query()->whereKey($manpower->id)->forceDelete();
        Location::query()->create(['name' => 'Lokasi Baru Sementara', 'is_active' => true]);

        $this->assertDatabaseMissing('locations', ['name' => 'Ruang Panel Utama']);
        $this->assertDatabaseMissing('manpowers', ['name' => 'Budi Teknisi']);

        // 4. Restore dari file backup yang diunduh
        $backupFile = UploadedFile::fake()->createWithContent('backup-ga.json', $jsonContent);

        $this->actingAs($admin)
            ->post(route('system.restore'), [
                'backup_file' => $backupFile,
                'confirmation' => 'RESTORE',
            ])
            ->assertRedirect(route('system.backup.index'))
            ->assertSessionHas('success');

        // Data kembali ke kondisi saat backup, data sementara hilang
        $this->assertDatabaseHas('locations', ['name' => 'Ruang Panel Utama']);
        $this->assertDatabaseHas('manpowers', ['name' => 'Budi Teknisi']);
        $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Baru Sementara']);
    }

    public function test_restore_rejects_tampered_checksum_or_invalid_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $location = Location::query()->create(['name' => 'Lokasi Asli', 'is_active' => true]);

        $downloadResponse = $this->actingAs($admin)
            ->post(route('system.backup.download'))
            ->assertOk();

        $decoded = json_decode($downloadResponse->streamedContent(), true);
        $decoded['checksum'] = 'checksum-palsu-tidak-valid';
        $tamperedFile = UploadedFile::fake()->createWithContent(
            'tampered.json',
            (string) json_encode($decoded)
        );

        // Checksum tidak cocok ditolak dan data asli tetap aman
        $this->actingAs($admin)
            ->post(route('system.restore'), [
                'backup_file' => $tamperedFile,
                'confirmation' => 'RESTORE',
            ])
            ->assertRedirect(route('system.backup.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('locations', ['id' => $location->id, 'name' => 'Lokasi Asli']);

        // Konfirmasi salah ditolak validasi
        $validFile = UploadedFile::fake()->createWithContent('valid.json', $downloadResponse->streamedContent());
        $this->actingAs($admin)
            ->post(route('system.restore'), [
                'backup_file' => $validFile,
                'confirmation' => 'SALAH',
            ])
            ->assertSessionHasErrors('confirmation');
    }
}
