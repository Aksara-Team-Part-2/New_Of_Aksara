<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBadgeRequest;
use App\Http\Requests\Admin\UpdateBadgeRequest;
use App\Models\Badge;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Master badge oleh admin, termasuk unggah dan ganti ikon (FR-37, FR-38, FR-39, D-48).
 */
class BadgeController extends Controller
{
    public function index(): View
    {
        return view('admin.badges.index', [
            'badges' => Badge::query()->withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.badges.create');
    }

    public function store(StoreBadgeRequest $request): RedirectResponse
    {
        /** @var UploadedFile $icon */
        $icon = $request->file('icon');

        Badge::create([
            ...$this->badgeData($request),
            'icon_path' => $icon->store('badges', $this->diskName()),
        ]);

        return redirect()->route('admin.badges.index')->with('success', 'Badge berhasil dibuat.');
    }

    public function edit(Badge $badge): View
    {
        return view('admin.badges.edit', compact('badge'));
    }

    /** Ikon lama dihapus setelah ikon baru tersimpan (D-48). */
    public function update(UpdateBadgeRequest $request, Badge $badge): RedirectResponse
    {
        $oldIcon = null;
        $data = $this->badgeData($request);
        $icon = $request->file('icon');

        if ($icon instanceof UploadedFile) {
            $oldIcon = $badge->icon_path;
            $data['icon_path'] = $icon->store('badges', $this->diskName());
        }

        $badge->update($data);

        if ($oldIcon !== null) {
            $this->disk()->delete($oldIcon);
        }

        return redirect()->route('admin.badges.index')->with('success', 'Badge berhasil diperbarui.');
    }

    /** Perolehan badge siswa ikut terhapus lewat cascade, lalu berkas ikonnya dihapus (FR-39, D-17). */
    public function destroy(Badge $badge): RedirectResponse
    {
        $badge->delete();
        $this->disk()->delete($badge->icon_path);

        return redirect()->route('admin.badges.index')->with('success', 'Badge berhasil dihapus.');
    }

    /**
     * Nilai syarat hanya disimpan untuk pemicu yang membutuhkannya (FR-38).
     *
     * @return array<string, mixed>
     */
    private function badgeData(StoreBadgeRequest $request): array
    {
        $data = $request->safe()->except('icon');

        if (! in_array($data['trigger_type'], StoreBadgeRequest::TRIGGERS_WITH_VALUE, true)) {
            $data['requirement_value'] = null;
        }

        return $data;
    }

    private function diskName(): string
    {
        return (string) config('aksara.uploads.badge_icon.disk');
    }

    private function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }
}
