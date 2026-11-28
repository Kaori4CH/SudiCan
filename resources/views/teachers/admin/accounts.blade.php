@extends('layouts.app-admin')

@section('title', $title)

@section('content')

    <a href="{{ route('teachers.index') }}" class="mb-5 inline-flex items-center gap-2 rounded-lg border border-[#DDE7DD] bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
        <img src="{{ asset('images/kembali.png') }}" alt="" class="h-4 w-4">
        Kembali
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Akun</h1>
            <p class="mt-1 text-sm text-slate-500">Pengaturan akun pengguna sistem SudiCan dan pengelolaan pengurus kelas</p>
        </div>
    </div>

    @if (session('success'))
        <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4EFE4] bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pengguna</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">{{ $stats['total_users'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Semua akun terdaftar</p>
        </div>

        <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Pengurus Kelas</p>
            <p class="mt-2 text-2xl font-bold text-emerald-800">{{ $stats['total_class_managers'] }}</p>
            <p class="mt-1 text-xs text-emerald-600">Siswa yang telah memilih kelas</p>
        </div>

        <div class="rounded-xl border border-amber-100 bg-amber-50/50 p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Belum Pilih Kelas</p>
            <p class="mt-2 text-2xl font-bold text-amber-800">{{ $stats['total_unassigned_students'] }}</p>
            <p class="mt-1 text-xs text-amber-600">Siswa baru / belum konfirmasi</p>
        </div>

        <div class="rounded-xl border border-blue-100 bg-blue-50/50 p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Guru &amp; Admin</p>
            <p class="mt-2 text-2xl font-bold text-blue-800">{{ $stats['total_teachers'] }}</p>
            <p class="mt-1 text-xs text-blue-600">Staf pengajar &amp; administrator</p>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-[#E4EFE4] bg-white p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-[#F2F6F1]">
            <form action="{{ route('teachers.accounts') }}" method="GET" class="flex flex-wrap items-center gap-3 flex-1">
                @if ($currentRole)
                    <input type="hidden" name="role" value="{{ $currentRole }}">
                @endif
                <div class="relative flex-1 min-w-[240px] max-w-md">
                    <input type="text"
                           name="search"
                           value="{{ $currentSearch }}"
                           placeholder="Cari nama, email, NIS, atau kelas..."
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-700 placeholder-slate-400 focus:border-emerald-600 focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-600">
                </div>

                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 transition cursor-pointer">
                    Cari
                </button>

                @if ($currentSearch || $currentRole)
                    <a href="{{ route('teachers.accounts') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-50 transition">
                        Reset Filter
                    </a>
                @endif
            </form>

            <div class="flex items-center gap-1.5 overflow-x-auto text-xs">
                <a href="{{ route('teachers.accounts', array_merge(request()->query(), ['role' => null])) }}"
                   class="rounded-lg px-3 py-1.5 font-medium transition {{ empty($currentRole) ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua
                </a>
                <a href="{{ route('teachers.accounts', array_merge(request()->query(), ['role' => 'pengurus'])) }}"
                   class="rounded-lg px-3 py-1.5 font-medium transition {{ $currentRole === 'pengurus' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Pengurus Kelas
                </a>
                <a href="{{ route('teachers.accounts', array_merge(request()->query(), ['role' => 'unassigned'])) }}"
                   class="rounded-lg px-3 py-1.5 font-medium transition {{ $currentRole === 'unassigned' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Belum Pilih Kelas
                </a>
                <a href="{{ route('teachers.accounts', array_merge(request()->query(), ['role' => 'teacher'])) }}"
                   class="rounded-lg px-3 py-1.5 font-medium transition {{ $currentRole === 'teacher' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Guru / Admin
                </a>
            </div>
        </div>

        <div class="overflow-x-auto mt-4">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#E4EFE4] bg-slate-50 text-[11px] uppercase tracking-wide text-slate-400">
                        <th class="px-4 py-3 font-semibold">Pengguna</th>
                        <th class="px-4 py-3 font-semibold">Peran</th>
                        <th class="px-4 py-3 font-semibold">Kelas &amp; NIS</th>
                        <th class="px-4 py-3 font-semibold">Status Pengurus</th>
                        <th class="px-4 py-3 font-semibold">Terdaftar</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-b border-[#F2F6F1] last:border-0 hover:bg-[#F9FCF9] transition">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="h-9 w-9 rounded-full flex items-center justify-center font-bold text-xs {{ $user->canAccessTeacherArea() ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800 leading-tight">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-slate-700 font-medium">
                                @if ($user->canAccessTeacherArea())
                                    Guru / Admin
                                @elseif ($user->has_selected_class)
                                    Pengurus Kelas
                                @else
                                    Siswa
                                @endif
                            </td>

                            <td class="px-4 py-3.5">
                                @if ($user->isStudent())
                                    @php
                                        $className = $user->classroom?->name ?? $user->student?->class;
                                        $nis = $user->student?->nis;
                                    @endphp
                                    @if ($className)
                                        <p class="font-medium text-slate-800">{{ $className }}</p>
                                        <p class="text-xs text-slate-400">NIS: {{ $nis ?? '-' }}</p>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Belum terdaftar di kelas</span>
                                    @endif
                                @else
                                    <p class="text-xs text-slate-500 font-medium">Staf Pengajar</p>
                                    <p class="text-[11px] text-slate-400">{{ $user->teacher?->nip ? 'NIP: ' . $user->teacher->nip : '-' }}</p>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-slate-700 font-medium">
                                @if ($user->isStudent())
                                    @if ($user->has_selected_class)
                                        Aktif Terpilih
                                    @else
                                        Belum Memilih
                                    @endif
                                @else
                                    Hak Akses Penuh
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-xs text-slate-500">
                                <p>{{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $user->created_at ? $user->created_at->format('H:i') : '' }}</p>
                            </td>

                            <td class="px-4 py-3.5 text-right">
                                @if ($user->isStudent())
                                    <form action="{{ route('teachers.accounts.destroy', $user->id) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pengurus kelas {{ addslashes($user->name) }} ({{ addslashes($user->classroom?->name ?? $user->student?->class ?? 'Siswa') }})? Kelas ini akan bebas dan dapat dipilih kembali oleh siswa lain.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 transition cursor-pointer">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Hapus
                                        </button>
                                    </form>
                                @elseif ($user->id === auth()->id())
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-500">
                                        Akun Anda
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                                <p class="text-sm font-medium">Tidak ada data pengguna ditemukan.</p>
                                @if ($currentSearch || $currentRole)
                                    <p class="mt-1 text-xs">Coba ubah kata kunci pencarian atau bersihkan filter.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="mt-6 border-t border-[#F2F6F1] pt-4">
                {{ $users->links() }}
            </div>
        @endif
    </div>

@endsection
