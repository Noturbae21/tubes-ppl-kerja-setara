@extends('layouts.kandidat')

@section('title', 'Lowongan Disimpan — KerjaSetara')
@section('meta_description', 'Lihat dan kelola lowongan kerja yang Anda simpan di KerjaSetara.')

@section('content')
    <section class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="mb-8">
                <a href="{{ route('kandidat.home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-800 hover:text-blue-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 rounded">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Cari lowongan
                </a>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900">Lowongan Disimpan</h1>
                <p class="mt-2 text-slate-600">Daftar lowongan yang Anda tandai untuk dilihat kembali.</p>
            </div>

            @if ($savedJobs->isNotEmpty())
                <p class="mb-5 text-sm text-slate-600">
                    Menampilkan <strong class="text-slate-900">{{ $savedJobs->total() }}</strong> lowongan tersimpan.
                </p>

                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($savedJobs as $savedJob)
                        @php
                            $vacancy = $savedJob->jobVacancy;
                            $isScheduled = $vacancy->is_active && $vacancy->starts_at && $vacancy->starts_at->isFuture();
                            $isExpired = $vacancy->deadline && $vacancy->deadline->isPast();
                            $statusLabel = ! $vacancy->is_active
                                ? 'Ditutup'
                                : ($isExpired ? 'Kedaluwarsa' : ($isScheduled ? 'Terjadwal' : 'Aktif'));
                            $statusStyle = $statusLabel === 'Aktif'
                                ? 'bg-emerald-50 text-emerald-800'
                                : ($statusLabel === 'Terjadwal' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600');
                        @endphp
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex min-w-0 items-start gap-3">
                                    <x-company-logo :company="$vacancy->company" size="sm" class="rounded-xl border border-slate-100" />
                                    <div>
                                        <p class="text-sm font-semibold text-blue-800">{{ $vacancy->company->company_name ?? 'Mitra KerjaSetara' }}</p>
                                        <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $vacancy->title }}</h2>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyle }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2 text-sm text-slate-600">
                                <span class="rounded-lg bg-slate-100 px-3 py-1">{{ $vacancy->location }}</span>
                                <span class="rounded-lg bg-blue-50 px-3 py-1 text-blue-800">{{ $vacancy->job_type_label }}</span>
                            </div>

                            <p class="mt-4 text-xs text-slate-500">
                                Disimpan {{ $savedJob->created_at->translatedFormat('d M Y') }}
                            </p>
                            @if ($isScheduled)
                                <p class="mt-2 text-xs font-medium text-amber-700">
                                    Lamaran dibuka {{ $vacancy->starts_at->format('d M Y H:i') }}
                                </p>
                            @elseif ($vacancy->deadline)
                                <p class="mt-2 text-xs text-slate-500">
                                    Batas lamaran {{ $vacancy->deadline->format('d M Y H:i') }}
                                </p>
                            @endif

                            <div class="mt-auto flex items-center gap-3 pt-6">
                                <a href="{{ route('kandidat.lowongan.show', $vacancy->id) }}"
                                   class="inline-flex flex-1 items-center justify-center rounded-xl bg-[#193a7c] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#132c5e] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                    Lihat detail
                                </a>
                                <form action="{{ route('kandidat.lowongan.bookmark', $vacancy->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition-colors hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                                            aria-label="Hapus {{ $vacancy->title }} dari lowongan disimpan">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $savedJobs->links() }}
                </div>
            @else
                <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-800">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                        </svg>
                    </div>
                    <h2 class="mt-5 text-xl font-bold text-slate-900">Belum ada lowongan tersimpan</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">Simpan lowongan yang menarik agar mudah ditemukan dan ditinjau kembali di sini.</p>
                    <a href="{{ route('kandidat.home') }}"
                       class="mt-6 inline-flex items-center justify-center rounded-xl bg-[#193a7c] px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#132c5e] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Jelajahi lowongan
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
