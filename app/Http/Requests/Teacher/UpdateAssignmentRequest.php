<?php

namespace App\Http\Requests\Teacher;

use App\Models\Assignment;

/**
 * Aturan ubah sama dengan aturan tambah, kecuali deadline yang tidak diubah boleh tetap sudah lewat,
 * supaya judul atau instruksi tugas lama masih bisa diperbaiki.
 */
class UpdateAssignmentRequest extends StoreAssignmentRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $assignment = $this->route('assignment');

        if ($assignment instanceof Assignment && $this->input('deadline') === $assignment->deadline->format('Y-m-d\TH:i')) {
            $rules['deadline'] = ['required', 'date'];
        }

        return $rules;
    }
}
