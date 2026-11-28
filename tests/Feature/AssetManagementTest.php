<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Schedule\GenerateDailyFixedTasksAction;
use App\Enums\AssetStatus;
use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\FixedSchedule;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->supervisor = User::factory()->create(['role' => UserRole::Supervisor]);
        $this->manpowerUser = User::factory()->create(['role' => UserRole::Manpower]);
        $this->location = Location::query()->firstOrFail();
    }

    public function test_guest_is_redirected_to_login_for_asset_routes(): void
    {
        $asset = $this->createAsset();

        $this->get(route('assets.index'))->assertRedirect(route('login'));
        $this->get(route('assets.create'))->assertRedirect(route('login'));
        $this->post(route('assets.store'), [])->assertRedirect(route('login'));
        $this->get(route('assets.show', $asset))->assertRedirect(route('login'));
        $this->get(route('assets.edit', $asset))->assertRedirect(route('login'));
        $this->put(route('assets.update', $asset), [])->assertRedirect(route('login'));
        $this->delete(route('assets.destroy', $asset))->assertRedirect(route('login'));
        $this->get(route('assets.qr', $asset))->assertRedirect(route('login'));
    }

    public function test_manpower_is_forbidden_from_crud_but_can_view_asset_and_qr(): void
    {
        $asset = $this->createAsset([
            'code' => 'AC-SCAN-01',
            'name' => 'AC Split Ruang Server',
        ]);

        $this->actingAs($this->manpowerUser)
            ->get(route('assets.index'))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->get(route('assets.create'))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->post(route('assets.store'), [
                'code' => 'AC-UNAUTH-01',
                'name' => 'Unauthorized Asset',
                'status' => AssetStatus::Operational->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->get(route('assets.edit', $asset))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->put(route('assets.update', $asset), [
                'code' => 'AC-SCAN-01',
                'name' => 'Modified by Manpower',
                'status' => AssetStatus::Broken->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->delete(route('assets.destroy', $asset))
            ->assertForbidden();

        // Manpower BOLEH mengakses show dan qr saat scan QR aset
        $this->actingAs($this->manpowerUser)
            ->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('AC-SCAN-01')
            ->assertSee('AC Split Ruang Server');

        $this->actingAs($this->manpowerUser)
            ->get(route('assets.qr', $asset))
            ->assertOk()
            ->assertSee('AC-SCAN-01')
            ->assertSee('AC Split Ruang Server');
    }

    public function test_admin_and_supervisor_can_view_and_filter_assets_index(): void
    {
        $otherLocation = Location::query()->create(['name' => 'Gudang Timur', 'is_active' => true]);

        $matchingAsset = $this->createAsset([
            'location_id' => $this->location->id,
            'code' => 'GEN-001',
            'name' => 'Genset Utama 50kVA',
            'serial_number' => 'SN-GEN-999',
            'status' => AssetStatus::Operational,
        ]);

        $otherAsset = $this->createAsset([
            'location_id' => $otherLocation->id,
            'code' => 'PMP-002',
            'name' => 'Pompa Air Cadangan',
            'serial_number' => 'SN-PMP-111',
            'status' => AssetStatus::Maintenance,
        ]);

        // Filter search, location_id, status sebagai Admin
        $this->actingAs($this->admin)
            ->get(route('assets.index', [
                'search' => 'GEN-001',
                'location_id' => $this->location->id,
                'status' => AssetStatus::Operational->value,
            ]))
            ->assertOk()
            ->assertSee($matchingAsset->name)
            ->assertDontSee($otherAsset->name);

        // Filter sebagai Supervisor
        $this->actingAs($this->supervisor)
            ->get(route('assets.index', [
                'location_id' => $otherLocation->id,
                'status' => AssetStatus::Maintenance->value,
            ]))
            ->assertOk()
            ->assertSee($otherAsset->name)
            ->assertDontSee($matchingAsset->name);
    }

    public function test_admin_and_supervisor_can_crud_assets_and_view_show_and_qr(): void
    {
        // Create & Store oleh Admin
        $this->actingAs($this->admin)
            ->get(route('assets.create'))
            ->assertOk();

        $this->actingAs($this->admin)
            ->post(route('assets.store'), [
                'location_id' => $this->location->id,
                'code' => 'CHL-101',
                'name' => 'Chiller Lantai 1',
                'category' => 'HVAC',
                'brand_model' => 'Daikin VRV',
                'serial_number' => 'SN-CHL-101',
                'status' => AssetStatus::Operational->value,
                'notes' => 'Perawatan rutin setiap bulan.',
                'is_active' => 1,
            ])
            ->assertRedirect(route('assets.index'));

        $asset = Asset::query()->where('code', 'CHL-101')->firstOrFail();

        // Buat relasi FixedSchedule & Task agar halaman show juga merender tabel relasi tanpa error Blade
        $manpower = Manpower::factory()->create();
        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $asset->id,
            'title' => 'Cek Tekanan Chiller',
        ]);
        Task::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $asset->id,
            'fixed_schedule_id' => $schedule->id,
            'created_by' => $this->admin->id,
            'title' => 'Inspeksi Chiller Harian',
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
        ]);

        // Show & QR oleh Admin & Supervisor
        $this->actingAs($this->admin)
            ->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('CHL-101')
            ->assertSee('Cek Tekanan Chiller')
            ->assertSee('Inspeksi Chiller Harian');

        $this->actingAs($this->supervisor)
            ->get(route('assets.qr', $asset))
            ->assertOk()
            ->assertSee('CHL-101')
            ->assertSee('Chiller Lantai 1');

        // Edit & Update oleh Supervisor
        $this->actingAs($this->supervisor)
            ->get(route('assets.edit', $asset))
            ->assertOk()
            ->assertSee('CHL-101');

        $this->actingAs($this->supervisor)
            ->put(route('assets.update', $asset), [
                'location_id' => $this->location->id,
                'code' => 'CHL-101',
                'name' => 'Chiller Lantai 1 Updated',
                'category' => 'HVAC',
                'brand_model' => 'Daikin VRV IV',
                'serial_number' => 'SN-CHL-101-REV',
                'status' => AssetStatus::Maintenance->value,
                'notes' => 'Sedang servis berkala.',
                'is_active' => 0,
            ])
            ->assertRedirect(route('assets.index'));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Chiller Lantai 1 Updated',
            'status' => AssetStatus::Maintenance->value,
            'is_active' => false,
        ]);

        // Destroy oleh Admin (soft delete)
        $this->actingAs($this->admin)
            ->delete(route('assets.destroy', $asset))
            ->assertRedirect(route('assets.index'));

        $this->assertSoftDeleted('assets', ['id' => $asset->id]);
    }

    public function test_generate_daily_fixed_tasks_copies_asset_id_from_fixed_schedule_to_task(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $asset = $this->createAsset(['code' => 'LFT-01', 'name' => 'Lift Penumpang 1']);

        $schedule = FixedSchedule::factory()->create([
            'manpower_id' => $manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $asset->id,
            'title' => 'Pengecekan Lift Pagi',
            'frequency' => ScheduleFrequency::Daily,
            'is_active' => true,
        ]);

        $targetDate = CarbonImmutable::parse('2026-11-26');
        $result = app(GenerateDailyFixedTasksAction::class)->execute($targetDate);

        $this->assertSame(1, $result['created_count']);

        $this->assertDatabaseHas('tasks', [
            'fixed_schedule_id' => $schedule->id,
            'manpower_id' => $manpower->id,
            'asset_id' => $asset->id,
            'title' => 'Pengecekan Lift Pagi',
        ]);

        $generatedTask = Task::query()
            ->where('fixed_schedule_id', $schedule->id)
            ->firstOrFail();

        $this->assertSame($asset->id, $generatedTask->asset_id);
        $this->assertSame('2026-11-26', $generatedTask->scheduled_date?->toDateString());
    }

    public function test_ajax_adhoc_task_with_asset_id_stores_asset_and_returns_asset_metadata(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $asset = $this->createAsset([
            'code' => 'PNL-09',
            'name' => 'Panel Listrik Utama',
        ]);

        $response = $this->actingAs($this->supervisor)->postJson(route('ajax.tasks.adhoc'), [
            'manpower_id' => $manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $asset->id,
            'title' => 'Cek MCB Panel Utama',
            'estimated_minutes' => 45,
            'scheduled_date' => '2026-11-26',
            'scheduled_start_time' => '09:00',
            'auto_start' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('task.asset_id', $asset->id)
            ->assertJsonPath('task.asset_name', 'Panel Listrik Utama')
            ->assertJsonPath('task.asset_code', 'PNL-09');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Cek MCB Panel Utama',
            'asset_id' => $asset->id,
            'schedule_type' => TaskScheduleType::Adhoc->value,
        ]);
    }

    public function test_ajax_matrix_task_with_asset_id_stores_asset_and_returns_asset_metadata(): void
    {
        $manpower = Manpower::factory()->create(['is_active' => true]);
        $asset = $this->createAsset([
            'code' => 'HYD-03',
            'name' => 'Pompa Hydrant Diesel',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('ajax.fixed-schedules.matrix.tasks.store'), [
            'manpower_id' => $manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $asset->id,
            'scheduled_date' => '2026-11-26',
            'title' => 'Warm-up Pompa Hydrant',
            'scheduled_start_time' => '10:00',
            'estimated_minutes' => 30,
        ]);

        $response->assertCreated()
            ->assertJsonPath('task.asset_id', $asset->id)
            ->assertJsonPath('task.asset_name', 'Pompa Hydrant Diesel')
            ->assertJsonPath('task.asset_code', 'HYD-03');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Warm-up Pompa Hydrant',
            'asset_id' => $asset->id,
            'schedule_type' => TaskScheduleType::Fixed->value,
        ]);
    }

    public function test_system_reset_database_clears_assets_to_zero(): void
    {
        $activeAsset = $this->createAsset(['code' => 'AST-RST-1']);
        $trashedAsset = $this->createAsset(['code' => 'AST-RST-2']);
        $trashedAsset->delete();

        $this->assertSame(2, Asset::withTrashed()->count());

        $response = $this->actingAs($this->admin)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertSame(0, Asset::withTrashed()->count());
        $this->assertDatabaseMissing('assets', ['id' => $activeAsset->id]);
        $this->assertDatabaseMissing('assets', ['id' => $trashedAsset->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createAsset(array $overrides = []): Asset
    {
        static $sequence = 1;
        $seq = $sequence++;

        return Asset::query()->create(array_merge([
            'location_id' => $this->location->id,
            'code' => 'AST-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'name' => 'Aset Uji '.$seq,
            'category' => 'Umum',
            'brand_model' => 'Generic Model',
            'serial_number' => 'SN-TEST-'.$seq,
            'status' => AssetStatus::Operational,
            'notes' => null,
            'is_active' => true,
        ], $overrides));
    }
}
