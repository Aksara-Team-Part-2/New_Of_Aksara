<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportAccountRequest;
use App\Models\SchoolClass;
use App\Services\AccountImporter;
use App\Services\CsvFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

/**
 * Template dan unggah akun lewat CSV (FR-06).
 */
class AccountImportController extends Controller
{
    /** Template berisi dua baris contoh yang tinggal diganti. */
    public function template(CsvFile $csv): Response
    {
        $class = SchoolClass::query()->orderBy('name')->value('name') ?? '';

        return $csv->download('template-akun.csv', AccountImporter::COLUMNS, [
            ['Contoh Guru', 'contoh.guru@sekolah.sch.id', 'guru', 'GantiSandi123', ''],
            ['Contoh Siswa', 'contoh.siswa@sekolah.sch.id', 'siswa', 'GantiSandi123', $class],
        ]);
    }

    public function store(ImportAccountRequest $request, CsvFile $csv, AccountImporter $importer): RedirectResponse
    {
        set_time_limit(180);   // kata sandi tiap akun di-hash satu per satu

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $result = $importer->import($csv->read($file, AccountImporter::REQUIRED, AccountImporter::MAX_ROWS));

        return back()->with('success', "{$result['created']} akun dibuat, {$result['updated']} akun diperbarui.");
    }
}
