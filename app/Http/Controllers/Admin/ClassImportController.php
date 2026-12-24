<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportCsvRequest;
use App\Models\User;
use App\Services\ClassImporter;
use App\Services\CsvFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Template dan unggah kelas lewat CSV (FR-08).
 */
class ClassImportController extends Controller
{
    public function template(CsvFile $csv): Response
    {
        $email = User::query()->where('role', User::ROLE_TEACHER)->orderBy('name')->value('email') ?? 'contoh.guru@sekolah.sch.id';

        return $csv->download('template-kelas.csv', ClassImporter::COLUMNS, [
            ['Contoh X IPA 1 - Fisika', $email],
            ['Contoh X IPA 2 - Fisika', $email],
        ]);
    }

    public function store(ImportCsvRequest $request, CsvFile $csv, ClassImporter $importer): RedirectResponse
    {
        $result = $request->import(
            fn ($file) => $importer->import($csv->read($file, ClassImporter::COLUMNS, ClassImporter::MAX_ROWS)),
        );

        return back()->with('success', "{$result['created']} kelas dibuat, {$result['updated']} kelas diperbarui.");
    }
}
