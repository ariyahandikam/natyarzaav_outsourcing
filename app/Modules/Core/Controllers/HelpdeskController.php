<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\DriverTicket;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use App\Support\ExcelExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class HelpdeskController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = $this->filteredQuery($request)
            ->with(['user.category', 'assignee'])
            ->withCount('replies')
            ->orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'resolved' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $allTickets = DriverTicket::query()->select(['id', 'status', 'priority', 'category'])->get();

        $topCategoryKey = $allTickets->groupBy('category')->sortByDesc->count()->keys()->first();
        $stats = [
            'total' => $allTickets->count(),
            'open' => $allTickets->where('status', 'open')->count(),
            'in_progress' => $allTickets->where('status', 'in_progress')->count(),
            'resolved' => $allTickets->where('status', 'resolved')->count(),
            'urgent_open' => $allTickets->whereIn('status', ['open', 'in_progress'])->where('priority', 'urgent')->count(),
            'top_category' => $topCategoryKey ? (DriverTicket::CATEGORY_LABELS[$topCategoryKey] ?? $topCategoryKey) : '—',
        ];

        return view('core.helpdesk.index', compact('tickets', 'stats'));
    }

    public function exportCsv(Request $request): Response
    {
        $tickets = $this->filteredQuery($request)
            ->with(['user', 'assignee'])
            ->orderByDesc('created_at')
            ->get();

        $filename = 'rekap-helpdesk-driver-'.now()->format('Ymd-His').'.xlsx';

        $headers = [
            'No. Tiket',
            'Tanggal Lapor',
            'Nama Driver',
            'No. Identitas',
            'Sumber Laporan',
            'Kategori',
            'Prioritas',
            'Status',
            'Judul Permasalahan',
            'Lokasi',
            'Armada / Nopol',
            'Petugas Penangan',
            'Tanggal Selesai',
            'Catatan Penyelesaian',
        ];

        $data = [];
        foreach ($tickets as $t) {
            $data[] = [
                $t->ticket_number,
                $t->created_at?->format('Y-m-d H:i') ?? '',
                $t->user?->name ?? '-',
                $t->user?->identity_number ?? '-',
                $t->submitted_via === 'driver' ? 'Driver (HP)' : 'Admin Kantor',
                $t->categoryLabel(),
                $t->priorityLabel(),
                $t->statusLabel(),
                $t->subject,
                $t->location ?? '-',
                $t->vehicle_plate ?? '-',
                $t->assignee?->name ?? '-',
                $t->resolved_at?->format('Y-m-d H:i') ?? '-',
                $t->resolution_note ?? '-',
            ];
        }

        return ExcelExporter::download(
            filename: $filename,
            sheetName: 'Helpdesk Driver',
            title: 'Rekap Pelaporan Permasalahan (Helpdesk Driver)',
            headers: $headers,
            rows: $data
        );
    }

    public function create(Request $request): View
    {
        $employees = User::operationalEmployees()
            ->with(['category', 'profile'])
            ->orderBy('name')
            ->get();

        $selectedUserId = (int) $request->input('user_id', 0);

        return view('core.helpdesk.create', compact('employees', 'selectedUserId'));
    }

    public function store(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'category' => ['required', Rule::in(array_keys(DriverTicket::CATEGORY_LABELS))],
            'priority' => ['required', Rule::in(array_keys(DriverTicket::PRIORITY_LABELS))],
            'status' => ['required', Rule::in(array_keys(DriverTicket::STATUS_LABELS))],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:40'],
            'resolution_note' => ['nullable', 'string', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $driver = User::findOrFail($validated['user_id']);

        $attPath = null;
        $attMime = null;
        $attName = null;
        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'helpdesk/tickets', true);
            $attPath = $stored['path'];
            $attMime = $stored['mime_type'];
            $attName = $stored['original_name'];
        }

        $ticket = DriverTicket::create([
            'ticket_number' => DriverTicket::generateTicketNumber(),
            'user_id' => $driver->id,
            'submitted_by' => $request->user()->id,
            'submitted_via' => 'admin',
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'location' => ($validated['location'] ?? null) ?: null,
            'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: null,
            'attachment_path' => $attPath,
            'attachment_mime' => $attMime,
            'attachment_name' => $attName,
            'assigned_to' => $request->user()->id,
            'resolution_note' => ($validated['resolution_note'] ?? null) ?: null,
            'resolved_at' => in_array($validated['status'], ['resolved', 'rejected'], true) ? now() : null,
        ]);

        AuditLogger::log('core', 'helpdesk.created', $ticket, null, [
            'ticket_number' => $ticket->ticket_number,
            'driver' => $driver->name,
            'category' => $ticket->category,
        ]);

        return redirect()
            ->route('helpdesk.show', $ticket)
            ->with('success', "Laporan Helpdesk {$ticket->ticket_number} berhasil dicatat.");
    }

    public function show(DriverTicket $ticket): View
    {
        $ticket->load([
            'user.category',
            'user.profile',
            'submitter',
            'assignee',
            'replies.author',
        ]);

        return view('core.helpdesk.show', compact('ticket'));
    }

    public function updateStatus(Request $request, DriverTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(DriverTicket::CATEGORY_LABELS))],
            'priority' => ['required', Rule::in(array_keys(DriverTicket::PRIORITY_LABELS))],
            'status' => ['required', Rule::in(array_keys(DriverTicket::STATUS_LABELS))],
            'resolution_note' => ['nullable', 'string', 'max:3000'],
        ]);

        $oldStatus = $ticket->status;
        $isDone = in_array($validated['status'], ['resolved', 'rejected'], true);
        $resolvedAt = $ticket->resolved_at;
        if ($isDone && $resolvedAt === null) {
            $resolvedAt = now();
        } elseif (! $isDone) {
            $resolvedAt = null;
        }

        $ticket->update([
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'resolution_note' => ($validated['resolution_note'] ?? null) ?: null,
            'assigned_to' => $request->user()->id,
            'resolved_at' => $resolvedAt,
        ]);

        AuditLogger::log('core', 'helpdesk.status_updated', $ticket, ['status' => $oldStatus], [
            'status' => $ticket->status,
            'priority' => $ticket->priority,
        ]);

        if ($oldStatus !== $ticket->status) {
            NotificationService::sendToUser(
                $ticket->user_id,
                'helpdesk',
                "Status Helpdesk: {$ticket->statusLabel()}",
                "Laporan \"{$ticket->subject}\" ({$ticket->ticket_number}) diperbarui ke status {$ticket->statusLabel()}.",
                route('helpdesk.mine.show', $ticket),
                'bi-headset',
                $ticket->status === 'resolved' ? 'success' : 'info'
            );
        }

        return redirect()
            ->route('helpdesk.show', $ticket)
            ->with('success', 'Status dan tindak lanjut laporan berhasil diperbarui.');
    }

    public function replyAdmin(Request $request, DriverTicket $ticket, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'new_status' => ['nullable', Rule::in(array_keys(DriverTicket::STATUS_LABELS))],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $attPath = null;
        $attMime = null;
        $attName = null;
        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'helpdesk/replies', true);
            $attPath = $stored['path'];
            $attMime = $stored['mime_type'];
            $attName = $stored['original_name'];
        }

        $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'is_staff' => true,
            'message' => $validated['message'],
            'attachment_path' => $attPath,
            'attachment_mime' => $attMime,
            'attachment_name' => $attName,
        ]);

        $nextStatus = ($validated['new_status'] ?? null) ?: ($ticket->status === 'open' ? 'in_progress' : $ticket->status);
        $isDone = in_array($nextStatus, ['resolved', 'rejected'], true);

        $ticket->update([
            'status' => $nextStatus,
            'assigned_to' => $request->user()->id,
            'resolved_at' => $isDone ? ($ticket->resolved_at ?? now()) : null,
            'resolution_note' => $isDone && ! $ticket->resolution_note ? $validated['message'] : $ticket->resolution_note,
        ]);

        AuditLogger::log('core', 'helpdesk.replied', $ticket, null, [
            'status' => $ticket->status,
        ]);

        NotificationService::sendToUser(
            $ticket->user_id,
            'helpdesk',
            'Balasan Baru dari Admin Helpdesk',
            mb_substr("{$ticket->subject}: {$validated['message']}", 0, 180),
            route('helpdesk.mine.show', $ticket),
            'bi-chat-left-text-fill',
            'info'
        );

        return redirect()
            ->to(route('helpdesk.show', $ticket).'#bagian-tanggapan')
            ->with('success', 'Tanggapan resmi berhasil dikirim ke driver.');
    }

    public function streamAttachment(
        Request $request,
        PrivateFileService $files,
        DriverTicket $ticket,
        string $type,
        ?int $replyId = null
    ): Response {
        $viewer = $request->user();
        abort_unless(
            $viewer->can('helpdesk.view') || $viewer->id === $ticket->user_id,
            403
        );

        if ($type === 'ticket') {
            abort_if(! $ticket->attachment_path, 404);

            return $files->streamInline(
                $ticket->attachment_path,
                $ticket->attachment_mime ?: 'image/jpeg',
                $ticket->attachment_name ?: 'lampiran-helpdesk.jpg',
                true
            );
        }

        if ($type === 'reply') {
            $reply = $ticket->replies()->findOrFail($replyId);
            abort_if(! $reply->attachment_path, 404);

            return $files->streamInline(
                $reply->attachment_path,
                $reply->attachment_mime ?: 'image/jpeg',
                $reply->attachment_name ?: 'lampiran-tanggapan.jpg',
                true
            );
        }

        abort(404);
    }

    // ==================== DRIVER SELF-SERVICE ====================

    public function mine(Request $request): View
    {
        $user = $request->user();
        $tickets = DriverTicket::query()
            ->where('user_id', $user->id)
            ->withCount('replies')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total' => $tickets->count(),
            'active' => $tickets->whereIn('status', ['open', 'in_progress'])->count(),
            'resolved' => $tickets->where('status', 'resolved')->count(),
        ];

        return view('core.helpdesk.mine', compact('user', 'tickets', 'summary'));
    }

    public function createSelf(Request $request): View
    {
        $user = $request->user()->load('profile');

        return view('core.helpdesk.create-self', compact('user'));
    }

    public function storeSelf(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(DriverTicket::CATEGORY_LABELS))],
            'priority' => ['required', Rule::in(array_keys(DriverTicket::PRIORITY_LABELS))],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:40'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user = $request->user();

        $attPath = null;
        $attMime = null;
        $attName = null;
        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'helpdesk/tickets', true);
            $attPath = $stored['path'];
            $attMime = $stored['mime_type'];
            $attName = $stored['original_name'];
        }

        $ticket = DriverTicket::create([
            'ticket_number' => DriverTicket::generateTicketNumber(),
            'user_id' => $user->id,
            'submitted_by' => $user->id,
            'submitted_via' => 'driver',
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'status' => 'open',
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'location' => ($validated['location'] ?? null) ?: null,
            'vehicle_plate' => ($validated['vehicle_plate'] ?? null) ?: null,
            'attachment_path' => $attPath,
            'attachment_mime' => $attMime,
            'attachment_name' => $attName,
        ]);

        AuditLogger::log('core', 'helpdesk.driver_submitted', $ticket, null, [
            'ticket_number' => $ticket->ticket_number,
            'category' => $ticket->category,
            'priority' => $ticket->priority,
        ]);

        return redirect()
            ->route('helpdesk.mine.show', $ticket)
            ->with('success', "Laporan kendala ({$ticket->ticket_number}) berhasil dikirim. Admin akan segera merespons.");
    }

    public function showMine(Request $request, DriverTicket $ticket): View
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        $ticket->load(['assignee', 'replies.author']);

        return view('core.helpdesk.show-mine', compact('ticket'));
    }

    public function replyDriver(Request $request, DriverTicket $ticket, PrivateFileService $files): RedirectResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        if (! $ticket->isOpenForReply()) {
            return redirect()
                ->route('helpdesk.mine.show', $ticket)
                ->with('error', 'Tiket ini sudah ditutup. Silakan buat laporan baru jika masih ada kendala.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $attPath = null;
        $attMime = null;
        $attName = null;
        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'helpdesk/replies', true);
            $attPath = $stored['path'];
            $attMime = $stored['mime_type'];
            $attName = $stored['original_name'];
        }

        $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'is_staff' => false,
            'message' => $validated['message'],
            'attachment_path' => $attPath,
            'attachment_mime' => $attMime,
            'attachment_name' => $attName,
        ]);

        AuditLogger::log('core', 'helpdesk.driver_replied', $ticket);

        return redirect()
            ->to(route('helpdesk.mine.show', $ticket).'#bagian-tanggapan')
            ->with('success', 'Pesan tambahan berhasil dikirim.');
    }

    private function filteredQuery(Request $request)
    {
        $query = DriverTicket::query();

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('vehicle_plate', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('identity_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($driverId = (int) $request->input('user_id', 0)) {
            $query->where('user_id', $driverId);
        }

        return $query;
    }
}
