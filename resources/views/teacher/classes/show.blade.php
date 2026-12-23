<x-layouts::app :title="$schoolClass->name">
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $schoolClass->name }}</flux:heading>
            </div>
            
        </div>

        <x-flash />

        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('teacher.classes.students', $schoolClass)">Siswa</flux:button>
            <flux:button :href="route('teacher.classes.materials.index', $schoolClass)">Materi</flux:button>
            <flux:button :href="route('teacher.classes.assignments.index', $schoolClass)">Tugas</flux:button>
            <flux:button :href="route('teacher.classes.quizzes.index', $schoolClass)">Kuis</flux:button>
            <flux:button :href="route('teacher.classes.recap', $schoolClass)">Rekap nilai</flux:button>
            <flux:button :href="route('teacher.classes.needs-attention', $schoolClass)">Perlu perhatian</flux:button>
            <flux:button :href="route('classes.leaderboard', $schoolClass)">Leaderboard</flux:button>
        </div>

        <x-schedule-list :schedules="$schoolClass->schedules" editable />
    </div>
</x-layouts::app>
