<x-layouts::app :title="$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $schoolClass->name }}</flux:heading>
                <flux:text>Guru: {{ $schoolClass->teacher->name }}</flux:text>
            </div>
            
        </div>

        <x-flash />

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('student.classes.materials.index', $schoolClass)">Materi</flux:button>
            <flux:button :href="route('student.classes.assignments.index', $schoolClass)">Tugas</flux:button>
            <flux:button :href="route('student.classes.quizzes.index', $schoolClass)">Kuis</flux:button>
            @can('viewLeaderboard', $schoolClass)
                <flux:button :href="route('classes.leaderboard', $schoolClass)">Leaderboard</flux:button>
            @endcan
        </div>

        <x-schedule-list :schedules="$schoolClass->schedules" />
    </div>
</x-layouts::app>
