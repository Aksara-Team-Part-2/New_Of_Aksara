<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
        <script>
            // Sebelum halaman digambar, supaya sidebar yang disimpan tertutup tidak melompat.
            try {
                document.documentElement.toggleAttribute('data-sidebar-tutup', localStorage.getItem('flux-sidebar-collapsed-desktop') === 'true');
            } catch (error) {}
        </script>
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800" data-peran="{{ auth()->user()->role }}">
        <flux:sidebar sticky collapsible class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <x-sidebar-toggle />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <div class="menu-grup">
                    <p class="menu-judul">Menu</p>
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('*.dashboard')" wire:navigate>
                        Dashboard
                    </flux:sidebar.item>

                    @if (auth()->user()->isAdmin())
                        <flux:sidebar.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')">
                            Akun
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="academic-cap" :href="route('admin.classes.index')" :current="request()->routeIs('admin.classes.*')">
                            Kelas
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="calendar" :href="route('admin.schedules.index')" :current="request()->routeIs('admin.schedules.*')">
                            Jadwal
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="trophy" :href="route('admin.badges.index')" :current="request()->routeIs('admin.badges.*')">
                            Master badge
                        </flux:sidebar.item>
                    @endif

                    @if (auth()->user()->isTeacher())
                        <flux:sidebar.item icon="academic-cap" :href="route('teacher.classes.index')" :current="request()->routeIs('teacher.classes.index')">
                            Kelas saya
                        </flux:sidebar.item>
                    @endif

                    @if (auth()->user()->isStudent())
                        <flux:sidebar.item icon="academic-cap" :href="route('student.classes.index')" :current="request()->routeIs('student.classes.index')">
                            Kelas saya
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="document-chart-bar" :href="route('student.grades.report')" :current="request()->routeIs('student.grades.*')">
                            Rapor nilai
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="star" :href="route('student.achievements.index')" :current="request()->routeIs('student.achievements.*')">
                            Pencapaian
                        </flux:sidebar.item>
                    @endif
                </div>

                {{-- Pintasan per kelas. --}}
                @if (auth()->user()->isTeacher() || auth()->user()->isStudent())
                    @foreach ((auth()->user()->isTeacher() ? auth()->user()->teaches : auth()->user()->enrollments) as $kelas)
                        <div class="menu-grup">
                            <p class="menu-judul">{{ $kelas->name }}</p>
                            <flux:sidebar.item icon="book-open" :tooltip="'Halaman kelas '.$kelas->name"
                                :href="route(auth()->user()->isTeacher() ? 'teacher.classes.show' : 'student.classes.show', $kelas)"
                                :current="request()->routeIs('*.classes.show') && $kelas->is(request()->route('schoolClass'))">
                                Halaman kelas
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="clipboard-document-check" :tooltip="'Kuis '.$kelas->name"
                                :href="route(auth()->user()->isTeacher() ? 'teacher.classes.quizzes.index' : 'student.classes.quizzes.index', $kelas)"
                                :current="request()->routeIs('*.classes.quizzes.index') && $kelas->is(request()->route('schoolClass'))">
                                Kuis
                            </flux:sidebar.item>
                            @can('viewLeaderboard', $kelas)
                                <flux:sidebar.item icon="chart-bar" :tooltip="'Leaderboard '.$kelas->name" :href="route('classes.leaderboard', $kelas)"
                                    :current="request()->routeIs('classes.leaderboard') && $kelas->is(request()->route('schoolClass'))">
                                    Leaderboard
                                </flux:sidebar.item>
                            @endcan
                        </div>
                    @endforeach
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" aria-label="Buka menu" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            Pengaturan
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            Keluar
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
