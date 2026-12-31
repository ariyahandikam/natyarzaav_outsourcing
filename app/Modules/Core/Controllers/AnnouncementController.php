<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Announcement;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $category = (string) $request->input('category', 'all');
        $search = trim((string) $request->input('q'));

        $announcements = Announcement::query()
            ->with('creator')
            ->when(in_array($status, ['draft', 'published'], true), fn ($q) => $q->where('status', $status))
            ->when($status === 'expired', fn ($q) => $q->whereNotNull('expires_at')->whereDate('expires_at', '<', now()->toDateString()))
            ->when(array_key_exists($category, Announcement::CATEGORY_LABELS), fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->orWhere('event_location', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Announcement::count(),
            'published' => Announcement::activeForDrivers()->count(),
            'pinned' => Announcement::activeForDrivers()->where('is_pinned', true)->count(),
            'draft' => Announcement::where('status', 'draft')->count(),
        ];

        return view('core.announcements.index', compact('announcements', 'status', 'category', 'search', 'stats'));
    }

    public function create(): View
    {
        $announcement = new Announcement([
            'category' => 'pengumuman',
            'status' => 'published',
            'is_pinned' => false,
        ]);

        return view('core.announcements.form', compact('announcement'));
    }

    public function store(Request $request, PrivateFileService $files): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);
        $user = $request->user();

        $data = [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'body' => $validated['body'],
            'event_date' => $validated['event_date'] ?? null,
            'event_time' => $validated['event_time'] ?? null,
            'event_location' => $validated['event_location'] ?? null,
            'external_url' => $validated['external_url'] ?? null,
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published'
                ? ($validated['published_at'] ?? now())
                : ($validated['published_at'] ?? null),
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ];

        if ($request->hasFile('image')) {
            $stored = $files->storeUploadedFile($request->file('image'), 'announcements/images', true);
            $data['image_path'] = $stored['path'];
            $data['image_mime'] = $stored['mime_type'];
        }

        if ($request->hasFile('attachment')) {
            $stored = $files->storeUploadedFile($request->file('attachment'), 'announcements/attachments', true);
            $data['attachment_path'] = $stored['path'];
            $data['attachment_mime'] = $stored['mime_type'];
            $data['attachment_name'] = $stored['original_name'];
        }

        $announcement = Announcement::create($data);

        AuditLogger::log('core', 'announcement.created', $announcement, null, [
            'title' => $announcement->title,
            'category' => $announcement->category,
            'status' => $announcement->status,
            'is_pinned' => $announcement->is_pinned,
        ]);

        if ($announcement->status === 'published') {
            NotificationService::sendToAllActiveDrivers(
                'announcement',
                $announcement->categoryLabel() . ': ' . $announcement->title,
                $announcement->excerpt(140),
                route('announcements.show', $announcement),
                $announcement->categoryIcon(),
                $announcement->category === 'penting' ? 'danger' : 'primary'
            );
        }

        return redirect()
            ->route('announcements.admin.index')
            ->with('success', "Berita & Acara \"{$announcement->title}\" berhasil disimpan.");
    }

    public function edit(Announcement $announcement): View
    {
        return view('core.announcements.form', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement, PrivateFileService $files): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);
        $user = $request->user();

        $old = $announcement->only(['title', 'category', 'status', 'is_pinned']);

        $data = [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'body' => $validated['body'],
            'event_date' => $validated['event_date'] ?? null,
            'event_time' => $validated['event_time'] ?? null,
            'event_location' => $validated['event_location'] ?? null,
            'external_url' => $validated['external_url'] ?? null,
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published'
                ? ($validated['published_at'] ?? $announcement->published_at ?? now())
                : ($validated['published_at'] ?? $announcement->published_at),
            'expires_at' => $validated['expires_at'] ?? null,
            'updated_by' => $user->id,
        ];

        if ($request->boolean('remove_image') && $announcement->image_path) {
            Storage::disk('local')->delete($announcement->image_path);
            $data['image_path'] = null;
            $data['image_mime'] = null;
        }
        if ($request->hasFile('image')) {
            if ($announcement->image_path) {
                Storage::disk('local')->delete($announcement->image_path);
            }
            $stored = $files->storeUploadedFile($request->file('image'), 'announcements/images', true);
            $data['image_path'] = $stored['path'];
            $data['image_mime'] = $stored['mime_type'];
        }

        if ($request->boolean('remove_attachment') && $announcement->attachment_path) {
            Storage::disk('local')->delete($announcement->attachment_path);
            $data['attachment_path'] = null;
            $data['attachment_mime'] = null;
            $data['attachment_name'] = null;
        }
        if ($request->hasFile('attachment')) {
            if ($announcement->attachment_path) {
                Storage::disk('local')->delete($announcement->attachment_path);
            }
            $stored = $files->storeUploadedFile($request->file('attachment'), 'announcements/attachments', true);
            $data['attachment_path'] = $stored['path'];
            $data['attachment_mime'] = $stored['mime_type'];
            $data['attachment_name'] = $stored['original_name'];
        }

        $wasDraft = $announcement->status !== 'published';
        $announcement->update($data);

        if ($wasDraft && $announcement->status === 'published') {
            NotificationService::sendToAllActiveDrivers(
                'announcement',
                $announcement->categoryLabel() . ': ' . $announcement->title,
                $announcement->excerpt(140),
                route('announcements.show', $announcement),
                $announcement->categoryIcon(),
                $announcement->category === 'penting' ? 'danger' : 'primary'
            );
        }

        AuditLogger::log('core', 'announcement.updated', $announcement, $old, $announcement->only(['title', 'category', 'status', 'is_pinned']));

        return redirect()
            ->route('announcements.admin.index')
            ->with('success', "Berita & Acara \"{$announcement->title}\" berhasil diperbarui.");
    }

    public function togglePin(Announcement $announcement): RedirectResponse
    {
        $announcement->update([
            'is_pinned' => ! $announcement->is_pinned,
            'updated_by' => auth()->id(),
        ]);

        AuditLogger::log('core', 'announcement.pin_toggled', $announcement, null, [
            'is_pinned' => $announcement->is_pinned,
        ]);

        return back()->with('success', $announcement->is_pinned ? 'Berita berhasil disematkan di paling atas.' : 'Sematkan berita berhasil dilepas.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;

        if ($announcement->image_path) {
            Storage::disk('local')->delete($announcement->image_path);
        }
        if ($announcement->attachment_path) {
            Storage::disk('local')->delete($announcement->attachment_path);
        }

        AuditLogger::log('core', 'announcement.deleted', null, ['id' => $announcement->id, 'title' => $title], null);
        $announcement->delete();

        return redirect()
            ->route('announcements.admin.index')
            ->with('success', "Berita & Acara \"{$title}\" berhasil dihapus.");
    }

    /**
     * Halaman feed lengkap Berita & Acara (termasuk Bimtek mendatang/berlangsung) untuk driver.
     */
    public function feed(Request $request): View
    {
        $category = (string) $request->input('category', 'all');
        $allowed = array_merge(['all', 'bimtek'], array_keys(Announcement::CATEGORY_LABELS));
        if (! in_array($category, $allowed, true)) {
            $category = 'all';
        }

        $feedItems = Announcement::combinedFeed(null, $category);

        return view('core.announcements.feed', compact('feedItems', 'category'));
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $user = $request->user();
        $isStaff = $user->hasRole('Super Admin') || $user->can('announcements.view');

        if (! $isStaff && ! $announcement->isVisibleToDrivers()) {
            abort(404);
        }

        $announcement->load('creator');

        return view('core.announcements.show', compact('announcement', 'isStaff'));
    }

    public function streamImage(Request $request, Announcement $announcement, PrivateFileService $files): Response
    {
        $user = $request->user();
        $isStaff = $user->hasRole('Super Admin') || $user->can('announcements.view');

        if (! $isStaff && ! $announcement->isVisibleToDrivers()) {
            abort(404);
        }
        if (! $announcement->image_path) {
            abort(404);
        }

        return $files->streamInline($announcement->image_path, $announcement->image_mime ?: 'image/jpeg', 'poster-'.$announcement->id.'.jpg', true, 'local');
    }

    public function streamAttachment(Request $request, Announcement $announcement, PrivateFileService $files): Response
    {
        $user = $request->user();
        $isStaff = $user->hasRole('Super Admin') || $user->can('announcements.view');

        if (! $isStaff && ! $announcement->isVisibleToDrivers()) {
            abort(404);
        }
        if (! $announcement->attachment_path) {
            abort(404);
        }

        return $files->streamInline(
            $announcement->attachment_path,
            $announcement->attachment_mime ?: 'application/octet-stream',
            $announcement->attachment_name ?: 'lampiran-'.$announcement->id,
            true,
            'local'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAnnouncement(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'category' => ['required', Rule::in(array_keys(Announcement::CATEGORY_LABELS))],
            'body' => ['required', 'string', 'min:5', 'max:10000'],
            'event_date' => ['nullable', 'date'],
            'event_time' => ['nullable', 'string', 'max:30'],
            'event_location' => ['nullable', 'string', 'max:180'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'status' => ['required', Rule::in(array_keys(Announcement::STATUS_LABELS))],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);
    }
}
