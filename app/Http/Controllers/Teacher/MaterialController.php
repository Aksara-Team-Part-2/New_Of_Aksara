<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreMaterialRequest;
use App\Http\Requests\Teacher\UpdateMaterialRequest;
use App\Models\Material;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Materi kelas, hanya dikelola guru pengampu (FR-13, FR-14, FR-15, D-22).
 */
class MaterialController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        $materials = $schoolClass->materials()->latest()->get();

        return view('teacher.materials.index', compact('schoolClass', 'materials'));
    }

    public function create(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.materials.create', compact('schoolClass'));
    }

    public function store(StoreMaterialRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('teach', $schoolClass);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $schoolClass->materials()->create([
            ...$request->safe()->except('file'),
            'file_path' => $file->store("classes/{$schoolClass->id}/materials", config('aksara.uploads.disk')),
        ]);

        return redirect()->route('teacher.classes.materials.index', $schoolClass)
            ->with('success', 'Materi berhasil diunggah.');
    }

    /** Guru melihat materi dengan mengunduh berkasnya. */
    public function show(Material $material): StreamedResponse
    {
        Gate::authorize('teach', $material->schoolClass);

        $disk = Storage::disk(config('aksara.uploads.disk'));
        abort_unless($disk->exists($material->file_path), 404);

        return $disk->download($material->file_path, Str::slug($material->title).'.'.pathinfo($material->file_path, PATHINFO_EXTENSION));
    }

    public function edit(Material $material): View
    {
        Gate::authorize('teach', $material->schoolClass);

        return view('teacher.materials.edit', compact('material'));
    }

    public function update(UpdateMaterialRequest $request, Material $material): RedirectResponse
    {
        Gate::authorize('teach', $material->schoolClass);

        $material->update($request->validated());

        return redirect()->route('teacher.classes.materials.index', $material->class_id)
            ->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(Material $material): RedirectResponse
    {
        Gate::authorize('teach', $material->schoolClass);

        $material->delete();
        Storage::disk(config('aksara.uploads.disk'))->delete($material->file_path);

        return redirect()->route('teacher.classes.materials.index', $material->class_id)
            ->with('success', 'Materi berhasil dihapus.');
    }
}
