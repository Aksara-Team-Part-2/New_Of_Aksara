<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportCsvRequest;
use App\Models\Assignment;
use App\Models\User;
use App\Services\CsvFile;
use App\Services\GradeImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Template dan unggah nilai tugas lewat CSV (FR-23).
 */
class GradeImportController extends Controller
{
    /** Tanpa ?assignment, isinya semua kiriman yang belum dinilai. */
    public function template(Request $request, CsvFile $csv, GradeImporter $importer): Response
    {
        /** @var User $teacher */
        $teacher = $request->user();
        $assignment = $request->filled('assignment') ? Assignment::query()->findOrFail($request->integer('assignment')) : null;

        if ($assignment !== null) {
            Gate::authorize('teach', $assignment->schoolClass);
        }

        return $csv->download(
            'nilai-'.($assignment === null ? 'belum-dinilai' : Str::slug($assignment->title)).'.csv',
            GradeImporter::COLUMNS,
            $importer->templateRows($teacher, $assignment?->id),
        );
    }

    public function store(ImportCsvRequest $request, CsvFile $csv, GradeImporter $importer): RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();
        $result = $request->import(
            fn ($file) => $importer->import($teacher, $csv->read($file, GradeImporter::REQUIRED, GradeImporter::MAX_ROWS)),
        );

        $skipped = $result['skipped'] > 0 ? " {$result['skipped']} baris tanpa nilai dilewati." : '';

        return back()->with('success', "{$result['saved']} nilai disimpan.{$skipped}");
    }
}
