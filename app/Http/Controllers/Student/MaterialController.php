<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Materi untuk siswa terdaftar (FR-16).
 */
class MaterialController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('attend', $schoolClass);

        $materials = $schoolClass->materials()->latest()->get();

        return view('student.materials.index', compact('schoolClass', 'materials'));
    }

    public function download(Material $material): StreamedResponse
    {
        Gate::authorize('attend', $material->schoolClass);

        $disk = Storage::disk(config('aksara.uploads.disk'));
        abort_unless($disk->exists($material->file_path), 404);

        return $disk->download($material->file_path, Str::slug($material->title).'.'.pathinfo($material->file_path, PATHINFO_EXTENSION));
    }
}
