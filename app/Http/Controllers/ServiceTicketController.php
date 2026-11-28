<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Task\CreateAdhocTaskAction;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\Ticket\ConvertTicketToTaskRequest;
use App\Http\Requests\Ticket\RejectTicketRequest;
use App\Http\Requests\Ticket\StoreServiceTicketRequest;
use App\Models\Asset;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\ServiceTicket;
use App\Services\ActivityLogService;
use App\Services\AppNotificationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceTicketController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ServiceTicket::class);

        $user = $request->user();
        $canManage = (bool) $user?->hasPermission('tickets.manage');

        $tickets = ServiceTicket::query()
            ->with(['location', 'asset', 'task.manpower', 'requester', 'handler'])
            ->when(
                ! $canManage,
                fn ($query) => $query->where('requester_id', $user?->id)
            )
            ->when(
                $request->filled('search'),
                fn ($query) => $query->where(function ($q) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $q->where('ticket_code', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('requester_name', 'like', $term);
                })
            )
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString())
            )
            ->when(
                $request->filled('priority'),
                fn ($query) => $query->where('priority', $request->string('priority')->toString())
            )
            ->when(
                $request->filled('location_id'),
                fn ($query) => $query->where('location_id', $request->integer('location_id'))
            )
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'canManage' => $canManage,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', ServiceTicket::class);

        return view('tickets.create', [
            'locations' => Location::query()->active()->orderBy('name')->get(['id', 'name']),
            'assets' => Asset::query()->active()->orderBy('name')->get(['id', 'code', 'name', 'location_id']),
            'priorities' => TicketPriority::cases(),
        ]);
    }

    public function store(
        StoreServiceTicketRequest $request,
        ActivityLogService $activityLogService,
        AppNotificationService $notificationService,
    ): RedirectResponse {
        $this->authorize('create', ServiceTicket::class);

        $user = $request->user();
        $validated = $request->validated();

        $ticket = ServiceTicket::query()->create([
            'ticket_code' => $this->generateUniqueTicketCode(),
            'requester_id' => $user->id,
            'requester_name' => $user->name,
            'requester_department' => $validated['requester_department'] ?? null,
            'location_id' => $validated['location_id'] ?? null,
            'asset_id' => $validated['asset_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => TicketStatus::Open,
        ]);

        $activityLogService->record(
            'ticket.created',
            "Membuat tiket layanan \"{$ticket->title}\" ({$ticket->ticket_code}).",
            $ticket,
            [
                'ticket_code' => $ticket->ticket_code,
                'priority' => $ticket->priority->value,
                'location_id' => $ticket->location_id,
                'asset_id' => $ticket->asset_id,
            ],
            $user,
        );

        $notificationService->notifyTicketCreated($ticket);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_code} berhasil diajukan.");
    }

    public function show(Request $request, ServiceTicket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load(['location', 'asset', 'task.manpower', 'requester', 'handler']);
        $canManage = (bool) $request->user()?->hasPermission('tickets.manage');

        return view('tickets.show', [
            'ticket' => $ticket,
            'manpowers' => Manpower::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'division']),
            'canManage' => $canManage,
        ]);
    }

    public function convertToTask(
        ConvertTicketToTaskRequest $request,
        ServiceTicket $ticket,
        CreateAdhocTaskAction $adhocAction,
        ActivityLogService $activityLogService,
    ): RedirectResponse {
        $this->authorize('manage', $ticket);

        if ($ticket->status !== TicketStatus::Open) {
            return back()->with('error', 'Tiket hanya dapat dikonversi ke tugas jika masih berstatus Menunggu.');
        }

        $validated = $request->validated();
        $user = $request->user();

        $result = $adhocAction->execute([
            'manpower_id' => (int) $validated['manpower_id'],
            'location_id' => $ticket->location_id,
            'asset_id' => $ticket->asset_id,
            'created_by' => $user->id,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'estimated_minutes' => (int) $validated['estimated_minutes'],
            'auto_start' => $request->boolean('auto_start'),
        ]);

        $task = $result['task'];

        $ticket->update([
            'status' => TicketStatus::InProgress,
            'task_id' => $task->id,
            'handled_by' => $user->id,
        ]);

        $activityLogService->record(
            'ticket.converted',
            "Mengonversi tiket {$ticket->ticket_code} menjadi tugas #{$task->id}.",
            $ticket,
            [
                'ticket_code' => $ticket->ticket_code,
                'task_id' => $task->id,
                'manpower_id' => $task->manpower_id,
            ],
            $user,
        );

        $message = "Tiket {$ticket->ticket_code} berhasil dikonversi menjadi tugas untuk {$task->manpower?->name}.";
        if ($result['warning'] !== null) {
            $message .= ' '.$result['warning'];
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', $message);
    }

    public function reject(
        RejectTicketRequest $request,
        ServiceTicket $ticket,
        ActivityLogService $activityLogService,
    ): RedirectResponse {
        $this->authorize('manage', $ticket);

        if ($ticket->status !== TicketStatus::Open) {
            return back()->with('error', 'Tiket hanya dapat ditolak jika masih berstatus Menunggu.');
        }

        $user = $request->user();
        $notes = $request->string('resolution_notes')->toString();

        $ticket->update([
            'status' => TicketStatus::Rejected,
            'handled_by' => $user->id,
            'resolution_notes' => $notes,
            'resolved_at' => now('Asia/Jakarta'),
        ]);

        $activityLogService->record(
            'ticket.rejected',
            "Menolak tiket {$ticket->ticket_code}.",
            $ticket,
            [
                'ticket_code' => $ticket->ticket_code,
                'resolution_notes' => $notes,
            ],
            $user,
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_code} telah ditolak.");
    }

    private function generateUniqueTicketCode(): string
    {
        $prefix = 'TKT-'.now('Asia/Jakarta')->format('Ymd').'-';

        do {
            $code = $prefix.Str::upper(Str::random(4));
        } while (ServiceTicket::query()->where('ticket_code', $code)->exists());

        return $code;
    }
}
