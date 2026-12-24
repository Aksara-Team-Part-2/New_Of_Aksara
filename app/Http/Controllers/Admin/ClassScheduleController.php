<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassScheduleRequest;
use App\Http\Requests\Admin\UpdateClassScheduleRequest;
use App\Models\ClassSchedule;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Kelola jadwal kelas (FR-10).
 */
class ClassScheduleController extends Controller
{
    public function index(): View
    {
        return view('admin.schedules.index', [
            'schedules' => ClassSchedule::query()->with('schoolClass')->orderBy('class_id')->orderBy('start_time')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', ['classes' => SchoolClass::query()->orderBy('name')->get()]);
    }

    public function store(StoreClassScheduleRequest $request): RedirectResponse
    {
        ClassSchedule::create($request->validated());

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dibuat.');
    }

    public function edit(ClassSchedule $classSchedule): View
    {
        return view('admin.schedules.edit', [
            'schedule' => $classSchedule,
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateClassScheduleRequest $request, ClassSchedule $classSchedule): RedirectResponse
    {
        $classSchedule->update($request->validated());

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(ClassSchedule $classSchedule): RedirectResponse
    {
        $classSchedule->delete();

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal berhasil dihapus.');
    }
}
