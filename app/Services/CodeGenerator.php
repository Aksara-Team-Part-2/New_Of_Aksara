<?php

namespace App\Services;

use App\Models\Contracts\CodedModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Membuat id bermakna: awalan + 2 digit tahun + nomor urut (D-52).
 */
class CodeGenerator
{
    public function next(Model&CodedModel $model): int
    {
        $head = $model->codePrefix().now()->format('y');      // "1225" atau "325"
        $name = $model->getTable().':'.$head;                 // "materials:1225"
        $digits = $model->codeDigits();

        return DB::transaction(function () use ($name, $head, $digits): int {
            DB::table('code_sequences')->insertOrIgnore([
                'name' => $name, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $next = (int) DB::table('code_sequences')->where('name', $name)
                ->lockForUpdate()->value('last_number') + 1;

            if ($next >= 10 ** $digits) {
                throw new RuntimeException("Nomor urut {$name} sudah habis.");
            }

            DB::table('code_sequences')->where('name', $name)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return (int) ($head.str_pad((string) $next, $digits, '0', STR_PAD_LEFT));
        });
    }
}
