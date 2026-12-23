<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\UpdateClassScheduleRequest;
use App\Models\ClassSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Guru pengampu hanya mengubah tautan pertemuan (FR-11).
 */
class ClassScheduleController extends Controller
{
    public function edit(ClassSchedule $classSchedule): View
    {
        Gate::authorize('teach', $classSchedule->schoolClass);

        return view('teacher.schedules.edit', ['schedule' => $classSchedule]);
    }

    public function update(UpdateClassScheduleRequest $request, ClassSchedule $classSchedule): RedirectResponse
    {
        Gate::authorize('teach', $classSchedule->schoolClass);

        $classSchedule->update($request->validated());

        return redirect()->route('teacher.classes.show', $classSchedule->class_id)
            ->with('success', 'Tautan pertemuan berhasil diperbarui.');
    }
}
