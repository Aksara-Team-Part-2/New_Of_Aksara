<?php

namespace App\Services;

use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use SplTempFileObject;

/**
 * Baca dan buat berkas CSV yang cocok dengan Excel berbahasa Indonesia (pemisah titik koma, UTF-8).
 */
class CsvFile
{
    private const BOM = "\xEF\xBB\xBF";

    /**
     * Isi CSV, berkunci nomor baris seperti yang terlihat di Excel. Baris kosong dilewati.
     * Pemisah titik koma, koma, atau tab dikenali sendiri.
     *
     * @param  array<int, string>  $required
     * @return Collection<int, array<string, string>>
     */
    public function read(UploadedFile $file, array $required, int $maxRows): Collection
    {
        $text = $this->toUtf8((string) $file->get());
        $firstLine = strtok($text, "\r\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn (string $mark) => substr_count($firstLine, $mark))->first();

        $csv = new SplTempFileObject;
        $csv->fwrite($text);
        $csv->rewind();

        $header = array_map(fn (?string $name) => mb_strtolower(trim((string) $name)), $csv->fgetcsv($delimiter, '"', '') ?: []);
        $missing = array_diff($required, $header);

        if ($missing !== []) {
            $this->fail('Kolom '.implode(', ', $missing).' tidak ditemukan. Pakai template yang disediakan dan jangan ubah baris judulnya.');
        }

        /** @var Collection<int, array<string, string>> $rows */
        $rows = collect();

        for ($line = 2; ! $csv->eof(); $line++) {
            $cells = array_map(fn (?string $cell) => $this->unquote(trim((string) $cell)), $csv->fgetcsv($delimiter, '"', '') ?: []);

            if (implode('', $cells) !== '') {
                $rows->put($line, array_combine($header, array_slice(array_pad($cells, count($header), ''), 0, count($header))));
            }
        }

        if ($rows->isEmpty()) {
            $this->fail('Berkas belum berisi data. Isi mulai baris kedua, di bawah judul kolom.');
        }

        if ($rows->count() > $maxRows) {
            $this->fail("Berkas berisi {$rows->count()} baris. Maksimal {$maxRows} baris sekali unggah.");
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $header
     * @param  iterable<int, array<int, string|int|null>>  $rows
     */
    public function download(string $filename, array $header, iterable $rows = []): Response
    {
        $csv = new SplTempFileObject;
        $csv->fwrite(self::BOM);

        foreach ([$header, ...$rows] as $row) {
            $csv->fputcsv(array_map($this->quote(...), $row), ';', '"', '', "\r\n");
        }

        $length = (int) $csv->ftell();
        $csv->rewind();
        $content = (string) $csv->fread($length);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($content),
        ]);
    }

    /** Teks yang diawali =, +, -, atau @ bisa dijalankan Excel sebagai rumus, jadi diberi tanda petik. */
    private function quote(string|int|null $cell): string
    {
        return preg_match('/^[=+\-@]/', (string) $cell) === 1 ? "'{$cell}" : (string) $cell;
    }

    private function unquote(string $cell): string
    {
        return (string) preg_replace("/^'(?=[=+\-@])/", '', $cell);
    }

    /** Excel di Windows sering menyimpan CSV bukan sebagai UTF-8. */
    private function toUtf8(string $text): string
    {
        if (str_starts_with($text, self::BOM)) {
            return substr($text, 3);
        }

        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
