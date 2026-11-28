<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Task\ApproveTaskAction;
use App\Actions\Task\CompleteTaskAction;
use App\Enums\AssetStatus;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceTicket;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supervisor;

    private User $manpowerUser;

    private User $otherManpowerUser;

    private Location $location;

    private Location $otherLocation;

    private Asset $asset;

    private Manpower $manpower;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin GA',
            'role' => UserRole::Admin,
        ]);

        $this->supervisor = User::factory()->create([
            'name' => 'Supervisor GA',
            'role' => UserRole::Supervisor,
        ]);

        $this->manpowerUser = User::factory()->create([
            'name' => 'Staff Pelapor',
            'role' => UserRole::Manpower,
        ]);

        $this->otherManpowerUser = User::factory()->create([
            'name' => 'Staff Lain',
            'role' => UserRole::Manpower,
        ]);

        $locations = Location::query()->orderBy('id')->take(2)->get();
        $this->location = $locations->firstOrFail();
        $this->otherLocation = $locations->count() > 1
            ? $locations->last()
            : Location::query()->create([
                'name' => 'Gedung Tambahan',
                'code' => 'GDG-TMB',
                'is_active' => true,
            ]);

        $this->asset = Asset::query()->create([
            'location_id' => $this->location->id,
            'code' => 'AST-TKT-01',
            'name' => 'AC Split Lobby',
            'category' => 'HVAC',
            'brand_model' => 'Daikin 2PK',
            'serial_number' => 'SN-TKT-001',
            'status' => AssetStatus::Operational,
            'is_active' => true,
        ]);

        $this->manpower = Manpower::factory()->create([
            'name' => 'Teknisi Lapangan',
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login_for_ticket_routes(): void
    {
        $ticket = $this->createTicket($this->manpowerUser);

        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->get(route('tickets.create'))->assertRedirect(route('login'));
        $this->post(route('tickets.store'), [])->assertRedirect(route('login'));
        $this->get(route('tickets.show', $ticket))->assertRedirect(route('login'));
        $this->post(route('tickets.convert', $ticket), [])->assertRedirect(route('login'));
        $this->post(route('tickets.reject', $ticket), [])->assertRedirect(route('login'));
    }

    public function test_manpower_can_create_ticket_and_triggers_notification_and_activity_log(): void
    {
        $this->actingAs($this->manpowerUser)
            ->get(route('tickets.create'))
            ->assertOk();

        $response = $this->actingAs($this->manpowerUser)->post(route('tickets.store'), [
            'requester_department' => 'Finance',
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
            'title' => 'AC Lobby Tidak Dingin',
            'description' => 'Suhu ruangan di atas 28 derajat sejak pagi.',
            'priority' => TicketPriority::High->value,
        ]);

        $ticket = ServiceTicket::query()->firstOrFail();

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $this->assertMatchesRegularExpression('/^TKT-\d{8}-[A-Z0-9]{4}$/', $ticket->ticket_code);
        $this->assertSame($this->manpowerUser->id, $ticket->requester_id);
        $this->assertSame($this->manpowerUser->name, $ticket->requester_name);
        $this->assertSame('Finance', $ticket->requester_department);
        $this->assertSame($this->location->id, $ticket->location_id);
        $this->assertSame($this->asset->id, $ticket->asset_id);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame(TicketStatus::Open, $ticket->status);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->admin->id,
            'type' => 'ticket_created',
            'url' => route('tickets.show', $ticket, false),
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->supervisor->id,
            'type' => 'ticket_created',
            'url' => route('tickets.show', $ticket, false),
        ]);

        $this->assertSame(
            0,
            AppNotification::query()->where('user_id', $this->manpowerUser->id)->count()
        );

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->manpowerUser->id,
            'action' => 'ticket.created',
            'subject_type' => 'ServiceTicket',
            'subject_id' => $ticket->id,
        ]);
    }

    public function test_custom_requester_role_can_create_and_view_own_ticket(): void
    {
        $createPermission = Permission::query()->where('slug', 'tickets.create')->firstOrFail();

        $requesterRole = Role::query()->create([
            'name' => 'Requester',
            'slug' => 'requester',
            'badge_color' => 'slate',
            'description' => 'Pelapor tiket layanan GA.',
            'is_system' => false,
        ]);
        $requesterRole->permissions()->sync([$createPermission->id]);

        $requester = User::factory()->create([
            'name' => 'Pelapor Divisi HR',
            'role' => UserRole::Manpower,
            'role_id' => $requesterRole->id,
        ]);

        $this->actingAs($requester)
            ->post(route('tickets.store'), [
                'location_id' => $this->location->id,
                'title' => 'Lampu Ruang Rapat Mati',
                'description' => 'Dua lampu LED di ruang rapat utama berkedip.',
                'priority' => TicketPriority::Normal->value,
            ])
            ->assertRedirect();

        $ticket = ServiceTicket::query()->where('requester_id', $requester->id)->firstOrFail();

        $this->actingAs($requester)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->ticket_code);
    }

    public function test_manpower_can_view_own_ticket_but_is_forbidden_from_viewing_others_or_managing_tickets(): void
    {
        $ownTicket = $this->createTicket($this->manpowerUser, [
            'title' => 'Tiket Milik Sendiri',
        ]);
        $otherTicket = $this->createTicket($this->otherManpowerUser, [
            'title' => 'Tiket Milik User Lain',
        ]);

        $this->actingAs($this->manpowerUser)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee($ownTicket->ticket_code)
            ->assertDontSee($otherTicket->ticket_code);

        $this->actingAs($this->manpowerUser)
            ->get(route('tickets.show', $ownTicket))
            ->assertOk()
            ->assertSee($ownTicket->title);

        $this->actingAs($this->manpowerUser)
            ->get(route('tickets.show', $otherTicket))
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->post(route('tickets.convert', $ownTicket), [
                'manpower_id' => $this->manpower->id,
                'estimated_minutes' => 45,
            ])
            ->assertForbidden();

        $this->actingAs($this->manpowerUser)
            ->post(route('tickets.reject', $ownTicket), [
                'resolution_notes' => 'Ditolak tanpa izin.',
            ])
            ->assertForbidden();
    }

    public function test_admin_and_supervisor_can_view_all_tickets_and_filter_results(): void
    {
        $matchingTicket = $this->createTicket($this->manpowerUser, [
            'ticket_code' => 'TKT-20261127-AC01',
            'title' => 'Perbaikan Chiller Gedung A',
            'priority' => TicketPriority::Urgent,
            'status' => TicketStatus::Open,
            'location_id' => $this->location->id,
        ]);

        $nonMatchingTicket = $this->createTicket($this->otherManpowerUser, [
            'ticket_code' => 'TKT-20261127-LM02',
            'title' => 'Ganti Kunci Pintu Gudang',
            'priority' => TicketPriority::Low,
            'status' => TicketStatus::Rejected,
            'location_id' => $this->otherLocation->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee($matchingTicket->ticket_code)
            ->assertSee($nonMatchingTicket->ticket_code);

        $this->actingAs($this->supervisor)
            ->get(route('tickets.index', [
                'search' => 'Chiller',
                'status' => TicketStatus::Open->value,
                'priority' => TicketPriority::Urgent->value,
                'location_id' => $this->location->id,
            ]))
            ->assertOk()
            ->assertSee($matchingTicket->ticket_code)
            ->assertDontSee($nonMatchingTicket->ticket_code);
    }

    public function test_admin_and_supervisor_can_convert_open_ticket_to_adhoc_task(): void
    {
        $ticket = $this->createTicket($this->manpowerUser, [
            'title' => 'Kebocoran Pipa Pantry',
            'description' => 'Keran wastafel pantry lantai 2 menetes terus.',
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
            'status' => TicketStatus::Open,
        ]);

        $response = $this->actingAs($this->supervisor)->post(route('tickets.convert', $ticket), [
            'manpower_id' => $this->manpower->id,
            'estimated_minutes' => 60,
            'auto_start' => '1',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertSame($this->supervisor->id, $ticket->handled_by);
        $this->assertNotNull($ticket->task_id);

        /** @var Task $task */
        $task = Task::query()->findOrFail($ticket->task_id);
        $this->assertSame($this->manpower->id, $task->manpower_id);
        $this->assertSame($this->location->id, $task->location_id);
        $this->assertSame($this->asset->id, $task->asset_id);
        $this->assertSame(TaskScheduleType::Adhoc, $task->schedule_type);
        $this->assertSame(TaskStatus::InProgress, $task->status);
        $this->assertSame($ticket->title, $task->title);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->supervisor->id,
            'action' => 'ticket.converted',
            'subject_type' => 'ServiceTicket',
            'subject_id' => $ticket->id,
        ]);

        // Tiket yang sudah in_progress tidak boleh dikonversi ulang.
        $this->actingAs($this->admin)
            ->post(route('tickets.convert', $ticket), [
                'manpower_id' => $this->manpower->id,
                'estimated_minutes' => 30,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_ticket_auto_resolves_when_linked_task_is_completed_via_approve_or_complete_action(): void
    {
        // Kasus 1: Selesai melalui ApproveTaskAction (waiting_approval -> completed)
        $taskForApproval = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
            'created_by' => $this->admin->id,
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::WaitingApproval,
            'submitted_at' => now()->subMinutes(5),
        ]);

        $ticketForApproval = $this->createTicket($this->manpowerUser, [
            'status' => TicketStatus::InProgress,
            'task_id' => $taskForApproval->id,
            'handled_by' => $this->admin->id,
        ]);

        app(ApproveTaskAction::class)->execute($taskForApproval, $this->admin);

        $ticketForApproval->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticketForApproval->status);
        $this->assertNotNull($ticketForApproval->resolved_at);

        // Kasus 2: Selesai melalui CompleteTaskAction (in_progress -> completed)
        $taskForDirectComplete = Task::factory()->create([
            'manpower_id' => $this->manpower->id,
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
            'created_by' => $this->supervisor->id,
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::InProgress,
            'started_at' => now()->subMinutes(15),
        ]);

        $ticketForDirectComplete = $this->createTicket($this->otherManpowerUser, [
            'status' => TicketStatus::InProgress,
            'task_id' => $taskForDirectComplete->id,
            'handled_by' => $this->supervisor->id,
        ]);

        app(CompleteTaskAction::class)->execute($taskForDirectComplete, 'Pekerjaan selesai tuntas.');

        $ticketForDirectComplete->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticketForDirectComplete->status);
        $this->assertNotNull($ticketForDirectComplete->resolved_at);
    }

    public function test_admin_and_supervisor_can_reject_open_ticket_with_required_resolution_notes(): void
    {
        $ticket = $this->createTicket($this->manpowerUser, [
            'status' => TicketStatus::Open,
        ]);

        $this->actingAs($this->admin)
            ->post(route('tickets.reject', $ticket), [
                'resolution_notes' => '',
            ])
            ->assertSessionHasErrors('resolution_notes');

        $response = $this->actingAs($this->supervisor)->post(route('tickets.reject', $ticket), [
            'resolution_notes' => 'Duplikat dengan tiket sebelumnya yang sudah ditangani.',
        ]);

        $response->assertRedirect(route('tickets.show', $ticket));
        $response->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Rejected, $ticket->status);
        $this->assertSame($this->supervisor->id, $ticket->handled_by);
        $this->assertSame('Duplikat dengan tiket sebelumnya yang sudah ditangani.', $ticket->resolution_notes);
        $this->assertNotNull($ticket->resolved_at);

        $log = ActivityLog::query()
            ->where('action', 'ticket.rejected')
            ->where('subject_id', $ticket->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($this->supervisor->id, $log->user_id);
    }

    public function test_system_reset_database_clears_service_tickets_to_zero(): void
    {
        $this->createTicket($this->manpowerUser);
        $this->createTicket($this->otherManpowerUser);

        $this->assertSame(2, ServiceTicket::query()->count());

        $response = $this->actingAs($this->admin)->post(route('system.reset-database'), [
            'confirmation' => 'RESET',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');
        $this->assertSame(0, ServiceTicket::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTicket(User $requester, array $overrides = []): ServiceTicket
    {
        static $sequence = 1;
        $seq = $sequence++;

        return ServiceTicket::query()->create(array_merge([
            'ticket_code' => 'TKT-20261127-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'requester_id' => $requester->id,
            'requester_name' => $requester->name,
            'requester_department' => 'Operasional',
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
            'title' => 'Laporan Gangguan #'.$seq,
            'description' => 'Deskripsi gangguan operasional #'.$seq,
            'priority' => TicketPriority::Normal,
            'status' => TicketStatus::Open,
        ], $overrides));
    }
}
