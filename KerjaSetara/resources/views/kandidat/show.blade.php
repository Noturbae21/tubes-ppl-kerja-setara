@extends('layouts.kandidat')

@section('title', $vacancy->title . ' — ' . ($vacancy->company->company_name ?? 'KerjaSetara'))
@section('meta_description', 'Detail lowongan kerja inklusif ' . $vacancy->title . ' di ' . ($vacancy->company->company_name ?? 'KerjaSetara') . ' dengan fasilitas aksesibilitas ramah disabilitas.')

@section('content')
<div class="bg-slate-50 min-h-screen py-8"
     x-data="{ 
         applyModalOpen: false, 
         selectedResume: @js($selectedDocumentPath)
     }">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- ─── Back Link Breadcrumb ──────────────────────────────────────── -->
        <nav class="mb-6" aria-label="Breadcrumb">
            <a href="{{ route('kandidat.home') }}"
               class="inline-flex items-center gap-2 text-sm font-bold text-blue-900 hover:text-blue-700 bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-2xs transition-colors focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Cari Kerja</span>
            </a>
        </nav>

        <!-- ─── Header Lowongan Card ───────────────────────────────────────── -->
        <header class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm mb-8"
                aria-label="Informasi Utama Posisi">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">

                <!-- Left Info: Logo, Title, Badges -->
                <div class="flex items-start gap-4 sm:gap-5">
                    <!-- Company Logo/Avatar -->
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-blue-900 to-indigo-800 text-white font-black text-xl sm:text-2xl flex items-center justify-center shadow-md flex-shrink-0">
                        {{ strtoupper(substr($vacancy->company->company_name ?? 'KS', 3, 2)) }}
                    </div>

                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="text-sm font-extrabold text-blue-900">
                                {{ $vacancy->company->company_name ?? 'Perusahaan Mitra' }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                Mitra Terverifikasi Inklusif
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight mb-3">
                            {{ $vacancy->title }}
                        </h1>

                        <!-- Meta Pills -->
                        <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-xs sm:text-sm font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-800 px-3 py-1 rounded-xl">
                                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                </svg>
                                {{ $vacancy->location }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-900 px-3 py-1 rounded-xl">
                                <svg class="w-4 h-4 text-blue-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                {{ $vacancy->job_type_label }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-900 px-3 py-1 rounded-xl">
                                ♿ {{ $vacancy->category_label }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 px-3 py-1 rounded-xl font-bold">
                                💰 {{ $vacancy->formatted_salary }} / bln
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Right Action Buttons -->
                <div class="flex items-center gap-3 lg:flex-col lg:items-end flex-shrink-0">
                    <div class="flex items-center gap-2 w-full lg:w-auto">
                        <!-- Bookmark Toggle Button Form -->
                        @auth
                            <form action="{{ route('kandidat.lowongan.bookmark', $vacancy->id) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="p-3.5 rounded-2xl border transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none {{ $isSaved ? 'bg-rose-50 text-rose-600 border-rose-200 hover:bg-rose-100' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50 hover:text-slate-700' }}"
                                        title="{{ $isSaved ? 'Hapus bookmark lowongan' : 'Simpan lowongan ke bookmark' }}"
                                        aria-label="{{ $isSaved ? 'Hapus bookmark' : 'Simpan lowongan' }}">
                                    <svg class="w-5 h-5 {{ $isSaved ? 'fill-current' : 'stroke-current fill-none' }}" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                                    </svg>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}"
                               class="p-3.5 rounded-2xl border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                               title="Masuk untuk menyimpan lowongan"
                               aria-label="Masuk untuk menyimpan lowongan">
                                <svg class="w-5 h-5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                                </svg>
                            </a>
                        @endauth

                        <!-- Primary CTA "Lamar Pekerjaan Sekarang" Button -->
                        @auth
                            @if(! $isVacancyAvailable)
                                <div class="flex-1 lg:flex-initial rounded-2xl border border-slate-200 bg-slate-100 px-5 py-3.5 text-center text-sm font-bold text-slate-600">
                                    @if($vacancy->starts_at && $vacancy->starts_at->isFuture())
                                        Lamaran dibuka {{ $vacancy->starts_at->format('j M Y H:i') }}
                                    @else
                                        Masa penerimaan lamaran telah berakhir
                                    @endif
                                </div>
                            @elseif($hasApplied)
                                <div class="flex-1 lg:flex-initial px-5 py-3.5 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-300 font-bold text-sm flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Lamaran Sudah Terkirim</span>
                                </div>
                            @else
                                <button type="button"
                                        @click="applyModalOpen = true"
                                        class="flex-1 lg:flex-initial px-7 py-3.5 bg-blue-900 hover:bg-blue-800 active:bg-blue-950 text-white font-extrabold text-sm rounded-2xl shadow-lg transition-all flex items-center justify-center gap-2.5 focus-visible:ring-3 focus-visible:ring-blue-500 focus-visible:outline-none">
                                    <span>Lamar Pekerjaan Sekarang</span>
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            @endif
                        @else
                            @if($isVacancyAvailable)
                                <a href="{{ route('login') }}"
                                   class="flex-1 lg:flex-initial px-7 py-3.5 bg-blue-900 hover:bg-blue-800 active:bg-blue-950 text-white font-extrabold text-sm rounded-2xl shadow-lg transition-all flex items-center justify-center gap-2.5 focus-visible:ring-3 focus-visible:ring-blue-500 focus-visible:outline-none">
                                    <span>Masuk untuk Melamar</span>
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </a>
                            @else
                                <div class="flex-1 lg:flex-initial rounded-2xl border border-slate-200 bg-slate-100 px-5 py-3.5 text-center text-sm font-bold text-slate-600">
                                    Lowongan belum tersedia
                                </div>
                            @endif
                        @endauth
                    </div>

                    <span class="text-xs text-slate-400 font-medium hidden lg:block">
                        {{ $vacancy->deadline ? 'Ditutup: '.$vacancy->deadline->isoFormat('D MMMM Y, HH:mm') : 'Tidak ada batas akhir' }}
                    </span>
                </div>

            </div>
        </header>

        <!-- ─── Two-Column Content Layout ──────────────────────────────────── -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            <!-- ─── Kolom Kiri: Detail Informasi Pekerjaan (col-span-8) ──────── -->
            <div class="lg:col-span-8 space-y-8">

                <!-- 1. Deskripsi Pekerjaan -->
                <section class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm"
                         aria-labelledby="desc-heading">
                    <h2 id="desc-heading" class="text-xl font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="text-blue-900">📄</span> Deskripsi Pekerjaan
                    </h2>
                    <div class="text-slate-700 text-sm sm:text-base leading-relaxed space-y-3 font-normal">
                        <p>{{ $vacancy->description }}</p>
                        <p>
                            Posisi ini dirancang dalam ekosistem kerja inklusif yang menghargai keberagaman. Seluruh proses penugasan didukung sarana akomodasi yang memadai, fleksibilitas jam kerja terukur, serta pendampingan mentor untuk memastikan kenyamanan dan produktivitas Anda.
                        </p>
                    </div>
                </section>

                <!-- 2. Tanggung Jawab Utama -->
                <section class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm"
                         aria-labelledby="resp-heading">
                    <h2 id="resp-heading" class="text-xl font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="text-blue-900">🎯</span> Tanggung Jawab Utama
                    </h2>
                    <ul class="space-y-3" role="list">
                        @foreach($vacancy->responsibilities_list as $duty)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-slate-700">
                                <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center flex-shrink-0 text-xs font-bold mt-0.5">
                                    ✓
                                </span>
                                <span class="leading-relaxed">{{ $duty }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <!-- 3. Kualifikasi & Persyaratan -->
                <section class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm"
                         aria-labelledby="qual-heading">
                    <h2 id="qual-heading" class="text-xl font-bold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <span class="text-blue-900">📋</span> Kualifikasi & Persyaratan
                    </h2>
                    <ul class="space-y-3" role="list">
                        @foreach($vacancy->qualifications_list as $requirement)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-slate-700">
                                <span class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-800 flex items-center justify-center flex-shrink-0 text-xs font-bold mt-0.5">
                                    •
                                </span>
                                <span class="leading-relaxed">{{ $requirement }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <!-- 4. Fasilitas Aksesibilitas di Lokasi Kerja -->
                <section class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm"
                         aria-labelledby="facilities-heading">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6 pb-3 border-b border-slate-100">
                        <h2 id="facilities-heading" class="text-xl font-bold text-slate-900 flex items-center gap-2">
                            <span class="text-blue-900">🏢</span> Fasilitas Aksesibilitas di Lokasi Kerja
                        </h2>
                        <span class="text-xs font-bold text-blue-900 bg-blue-50 px-3 py-1 rounded-full border border-blue-200 self-start sm:self-auto">
                            Terverifikasi Tim KerjaSetara
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($vacancy->facility_details as $fKey => $fDetail)
                            <div class="p-4 rounded-2xl border border-slate-200/80 bg-slate-50/60 hover:bg-white hover:border-blue-300 hover:shadow-md transition-all flex items-start gap-3.5">
                                <!-- Big Accessible Icon -->
                                <div class="w-11 h-11 rounded-xl bg-blue-900 text-white flex items-center justify-center text-lg flex-shrink-0 shadow-xs">
                                    @if(($fDetail['icon'] ?? '') === 'wheelchair')
                                        <span aria-hidden="true">♿</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'elevator')
                                        <span aria-hidden="true">🛗</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'toilet')
                                        <span aria-hidden="true">🚻</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'parking')
                                        <span aria-hidden="true">🅿️</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'hands')
                                        <span aria-hidden="true">🧏</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'braille')
                                        <span aria-hidden="true">⠃</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'screen-reader')
                                        <span aria-hidden="true">🔊</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'keyboard')
                                        <span aria-hidden="true">⌨️</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'sun')
                                        <span aria-hidden="true">🧠</span>
                                    @elseif(($fDetail['icon'] ?? '') === 'home')
                                        <span aria-hidden="true">🏠</span>
                                    @else
                                        <span aria-hidden="true">✨</span>
                                    @endif
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-sm font-bold text-slate-900 mb-1">
                                        {{ $fDetail['label'] }}
                                    </h3>
                                    <p class="text-xs text-slate-600 leading-relaxed font-normal">
                                        {{ $fDetail['desc'] }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- 5. Profil Singkat Perusahaan Mitra -->
                <section class="bg-gradient-to-br from-slate-900 to-blue-950 rounded-3xl p-6 sm:p-8 text-white shadow-lg"
                         aria-labelledby="company-heading">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-12 h-12 rounded-xl bg-blue-700 text-white font-extrabold flex items-center justify-center text-base">
                            {{ strtoupper(substr($vacancy->company->company_name ?? 'KS', 3, 2)) }}
                        </div>
                        <div>
                            <h2 id="company-heading" class="text-lg font-bold">
                                {{ $vacancy->company->company_name ?? 'Perusahaan Mitra' }}
                            </h2>
                            <p class="text-xs text-blue-200">
                                {{ $vacancy->company->industry ?? 'Perusahaan Teknologi & Jasa' }} • {{ $vacancy->company->location }}
                            </p>
                        </div>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-4">
                        {{ $vacancy->company->description ?? 'Perusahaan berkomitmen pada penerapan inklusivitas tempat kerja dan memberikan peluang setara bagi penyandang disabilitas.' }}
                    </p>
                    @if($vacancy->company->website)
                        <a href="{{ $vacancy->company->website }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-300 hover:text-white underline underline-offset-2">
                            <span>Kunjungi Website Perusahaan</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    @endif
                    <div class="mt-5 border-t border-white/10 pt-4">
                        <h3 class="text-xs font-bold text-white">Dukungan Proses Rekrutmen</h3>
                        @if(count($availableRecruitmentAccommodations) > 0)
                            <ul class="mt-2 space-y-1.5 text-xs text-blue-100">
                                @foreach($availableRecruitmentAccommodations as $accommodation)
                                    <li class="flex items-start gap-2">
                                        <span class="font-bold text-emerald-300" aria-hidden="true">✓</span>
                                        <span>{{ $accommodation }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-xs text-blue-200">Perusahaan belum mencantumkan dukungan khusus untuk proses seleksi.</p>
                        @endif
                    </div>
                </section>

            </div>

            <!-- ─── Kolom Kanan: Matching Engine Box (col-span-4) ───────────── -->
            <div class="lg:col-span-4">
                <div class="sticky top-20 space-y-6">

                    <!-- MATCHING ENGINE BOX CARD -->
                    <div class="bg-white rounded-3xl p-6 border-2 border-blue-900/10 shadow-xl relative overflow-hidden"
                         aria-labelledby="matching-heading">
                        
                        <!-- Top Header -->
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <h2 id="matching-heading" class="text-sm font-bold text-slate-800">
                                    Kecocokan Aksesibilitas Anda
                                </h2>
                                <span class="text-slate-400 text-xs cursor-help" title="Dihitung oleh MatchingEngine berdasarkan seluruh preferensi aksesibilitas di profil Anda dan fasilitas terdaftar lowongan ini">ⓘ</span>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                MatchingEngine
                            </span>
                        </div>

                        @if(auth()->check() && empty($hasAccessibilityPreferences))
                            <div class="mb-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                                <p class="font-semibold leading-snug">
                                    Anda belum melengkapi preferensi aksesibilitas di profil Anda.
                                </p>
                                <p class="text-[11px] text-amber-800 leading-relaxed">
                                    Lengkapi daftar kebutuhan aksesibilitas agar MatchingEngine dapat mencocokkan semua kebutuhan Anda dengan fasilitas lowongan ini secara akurat.
                                </p>
                                <a href="{{ route('kandidat.profil', ['tab' => 'accessibility']) }}"
                                   class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-900 hover:underline">
                                    Lengkapi Profil Aksesibilitas →
                                </a>
                            </div>
                        @endif

                        <!-- Circular Percentage Indicator (Gauge Donut) -->
                        <div class="text-center py-2 flex flex-col items-center">
                            @php
                                $pct = $matchPercentage ?? ($matching['percentage'] ?? 85);
                                $breakdownList = $breakdown ?? ($matching['breakdown'] ?? []);
                                $statusText = $matchStatus ?? ($matching['badge'] ?? 'Cocok');
                                $statusColor = $badgeColor ?? ($matching['badge_color'] ?? 'text-emerald-700 bg-emerald-50 border-emerald-200');
                                $donutRingColor = $ringColor ?? ($matching['ring_color'] ?? '#10B981');
                                $radius = 50;
                                $circumference = 2 * pi() * $radius;
                                $dashOffset = $circumference - ($pct / 100) * $circumference;
                            @endphp

                            <div class="relative w-32 h-32 flex items-center justify-center mb-2">
                                <svg class="w-32 h-32 transform -rotate-90" viewBox="0 0 120 120">
                                    <!-- Background Track -->
                                    <circle cx="60" cy="60" r="{{ $radius }}"
                                            stroke="#E2E8F0"
                                            stroke-width="10"
                                            fill="transparent" />
                                    <!-- Animated Progress Ring -->
                                    <circle cx="60" cy="60" r="{{ $radius }}"
                                            stroke="{{ $donutRingColor }}"
                                            stroke-width="10"
                                            stroke-dasharray="{{ $circumference }}"
                                            stroke-dashoffset="{{ $dashOffset }}"
                                            stroke-linecap="round"
                                            fill="transparent"
                                            class="transition-all duration-1000 ease-out" />
                                </svg>
                                
                                <!-- Center Text (Dynamic Matching Percentage) -->
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-3xl font-black text-slate-900 leading-none">
                                        {{ $matchPercentage }}%
                                    </span>
                                </div>
                            </div>

                            <!-- Match Status Badge -->
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold border {{ $statusColor }} mb-2">
                                <span>{{ $statusText }}</span>
                            </div>

                            <!-- Transparent Formula Summary -->
                            <div class="w-full mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-700 leading-snug text-left">
                                <span class="font-bold text-slate-900 block mb-0.5">Rincian Perhitungan:</span>
                                <span>{{ $summaryFormula ?? ($matching['summary_formula'] ?? '') }}</span>
                            </div>
                        </div>

                        <!-- Rincian Pencocokan System (Fasilitas Aksesibilitas - Bobot 60%) -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-slate-700">
                                    Rincian Pencocokan System:
                                </span>
                                @if(isset($accessibilitySummary))
                                    <span class="text-[10px] font-bold text-blue-800 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
                                        Bobot {{ $accessibilitySummary['weight'] }}% · {{ $accessibilitySummary['matched'] }}/{{ $accessibilitySummary['total'] }} ({{ $accessibilitySummary['score'] }}%)
                                    </span>
                                @endif
                            </div>
                            <ul class="space-y-1.5">
                                @foreach($breakdownList as $item)
                                    <li class="flex items-center justify-between text-xs py-1 px-2.5 rounded-xl {{ $item['is_available'] ? 'bg-emerald-50/60 text-slate-800' : 'bg-amber-50/60 text-slate-700' }}">
                                        <div class="flex items-center gap-2">
                                            @if($item['is_available'])
                                                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                </svg>
                                            @else
                                                <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                                </svg>
                                            @endif
                                            <span class="font-medium text-xs">{{ $item['feature'] }}</span>
                                        </div>
                                        <span class="text-[11px] font-semibold {{ $item['is_available'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                            ({{ $item['status'] }})
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Rincian Kecocokan Skill / Keahlian (Bobot 40%) -->
                        @if(! empty($isWeighted) && ! empty($skillBreakdown))
                            <div class="mt-3 pt-3 border-t border-slate-100 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-700">
                                        Kecocokan Keahlian / Skill Tag:
                                    </span>
                                    <span class="text-[10px] font-bold text-blue-800 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
                                        Bobot {{ $skillSummary['weight'] }}% · {{ $skillSummary['matched'] }}/{{ $skillSummary['total'] }} ({{ $skillSummary['score'] }}%)
                                    </span>
                                </div>
                                <ul class="space-y-1.5">
                                    @foreach($skillBreakdown as $sk)
                                        <li class="flex items-center justify-between text-xs py-1 px-2.5 rounded-xl {{ $sk['is_matched'] ? 'bg-emerald-50/60 text-slate-800' : 'bg-rose-50/60 text-slate-700' }}">
                                            <div class="flex items-center gap-2">
                                                @if($sk['is_matched'])
                                                    <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4 text-rose-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                                    </svg>
                                                @endif
                                                <span class="font-medium text-xs">{{ $sk['skill'] }}</span>
                                            </div>
                                            <span class="text-[11px] font-semibold {{ $sk['is_matched'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                                ({{ $sk['status'] }})
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Calibration Footer Note -->
                        <div class="mt-4 p-3 bg-blue-50/60 rounded-2xl border border-blue-100/80 text-[11px] text-blue-900 leading-relaxed flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Dikalibrasi berdasarkan Preferensi Aksesibilitas di Profil Anda.</span>
                        </div>

                        <!-- CTA button inside Matching Card -->
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            @auth
                                @if(! $isVacancyAvailable)
                                    <p class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-center text-xs font-semibold text-slate-600">
                                        @if($vacancy->starts_at && $vacancy->starts_at->isFuture())
                                            Lamaran dibuka {{ $vacancy->starts_at->format('j M Y H:i') }}
                                        @else
                                            Masa penerimaan lamaran telah berakhir
                                        @endif
                                    </p>
                                @elseif($hasApplied)
                                    <div class="w-full py-3 bg-emerald-50 text-emerald-800 font-bold text-xs rounded-xl border border-emerald-200 text-center">
                                        Lamaran Sudah Terkirim
                                    </div>
                                @else
                                    <button type="button"
                                            @click="applyModalOpen = true"
                                            class="w-full py-3.5 bg-blue-900 hover:bg-blue-800 text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none">
                                        <span>Lamar Pekerjaan Ini</span>
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </button>
                                @endif
                            @else
                                @if($isVacancyAvailable)
                                    <a href="{{ route('login') }}"
                                       class="w-full py-3.5 bg-blue-900 hover:bg-blue-800 text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none text-center">
                                        <span>Masuk untuk Melamar</span>
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </a>
                                @else
                                    <p class="rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 text-center text-xs font-semibold text-slate-600">
                                        Lowongan belum tersedia
                                    </p>
                                @endif
                            @endauth
                        </div>

                    </div>

                    <!-- Equality Guarantee Badge Box -->
                    <div class="bg-blue-50/70 rounded-2xl p-4 border border-blue-200/80 text-xs text-blue-950 flex items-start gap-3">
                        <span class="text-xl flex-shrink-0" aria-hidden="true">🛡️</span>
                        <div>
                            <h3 class="font-bold mb-0.5">Jaminan Kesetaraan KerjaSetara</h3>
                            <p class="text-slate-600 leading-relaxed font-normal">
                                Data kebutuhan aksesibilitas Anda dilindungi dan hanya digunakan secara proporsional untuk penyediaan akomodasi wajar selama seleksi.
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>

    <!-- ─── 3. MODAL / POP-UP LAMAR PEKERJAAN ──────────────────────────────── -->
    <div x-show="applyModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-title"
         @keydown.escape.window="applyModalOpen = false">
        
        <!-- Backdrop Blur -->
        <div x-show="applyModalOpen"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             @click="applyModalOpen = false"></div>

        <!-- Modal Dialog Content Box -->
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div x-show="applyModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-3xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full max-w-xl border border-slate-200"
                 @click.outside="applyModalOpen = false">

                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-blue-900 to-indigo-900 px-6 py-5 text-white flex items-start justify-between">
                    <div>
                        <span class="inline-block text-[11px] font-bold text-blue-200 uppercase tracking-wider mb-1">
                            Formulir Lamaran Inklusif
                        </span>
                        <h2 id="modal-title" class="text-xl font-black text-white leading-tight">
                            Lamar Posisi {{ $vacancy->title }}
                        </h2>
                        <p class="text-xs text-blue-150 mt-0.5 text-blue-100">
                            {{ $vacancy->company->company_name ?? 'Perusahaan Mitra' }} • {{ $vacancy->location }}
                        </p>
                    </div>

                    <!-- Close Button -->
                    <button type="button"
                            @click="applyModalOpen = false"
                            class="rounded-xl p-1.5 text-white/80 hover:text-white hover:bg-white/10 transition-colors focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                            aria-label="Tutup jendela lamaran">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Form Body -->
                <form action="{{ route('kandidat.lowongan.apply', $vacancy->id) }}" method="POST" class="p-6 space-y-5">
                    @csrf

                    <!-- 1. Pilihan dokumen yang benar-benar tersimpan di profil -->
                    @if (count($candidateDocuments) > 0)
                        <div>
                            <label for="resume-select" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Pilih CV / Portofolio <span class="text-red-600">*</span>
                            </label>
                            <select name="resume_document_path"
                                    id="resume-select"
                                    required
                                    x-model="selectedResume"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-800 bg-slate-50 focus:bg-white focus:border-blue-700 focus:ring-2 focus:ring-blue-600 focus:outline-none transition-all">
                                @foreach($candidateDocuments as $document)
                                    <option value="{{ $document['path'] }}" @selected($selectedDocumentPath === $document['path'])>
                                        {{ $document['type'] === 'cv' ? 'CV' : 'Portofolio' }} — {{ $document['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-[11px] text-slate-500 mt-1 block">
                                HRD akan menerima dokumen yang Anda pilih di sini.
                            </span>
                        </div>
                    @else
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            <p class="font-semibold">Belum ada dokumen CV atau portofolio di profil Anda.</p>
                            <a href="{{ route('kandidat.profil', ['tab' => 'cv']) }}" class="mt-2 inline-flex font-bold underline">
                                Tambahkan dokumen di profil sebelum melamar
                            </a>
                        </div>
                    @endif

                    <!-- 2. Input Link Portofolio (Opsional) -->
                    <div>
                        <label for="portfolio-input" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tautan Portofolio / LinkedIn / GitHub <span class="text-slate-400 font-normal lowercase">(opsional)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                </svg>
                            </div>
                            <input type="url"
                                   name="portfolio_url"
                                   id="portfolio-input"
                                   value="{{ old('portfolio_url', auth()->user()?->portfolio_url) }}"
                                   placeholder="https://linkedin.com/in/... atau https://github.com/..."
                                   class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 bg-slate-50 focus:bg-white focus:border-blue-700 focus:ring-2 focus:ring-blue-600 focus:outline-none transition-all">
                        </div>
                    </div>

                    <!-- 3. Teks Area Catatan / Pesan Aksesibilitas Khusus -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="accessibility-notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Catatan Kebutuhan Aksesibilitas Khusus <span class="text-slate-400 font-normal lowercase">(opsional)</span>
                            </label>
                            <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md">
                                Ramah Akomodasi
                            </span>
                        </div>
                        <textarea name="accessibility_notes"
                                  id="accessibility-notes"
                                  rows="3"
                                  placeholder="Contoh: Saya memerlukan juru bahasa isyarat (BISINDO) saat sesi wawancara, tes teknis dengan software pembaca layar (NVDA), atau penyesuaian jadwal ramah sensori."
                                  class="w-full p-3 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 bg-slate-50 focus:bg-white focus:border-blue-700 focus:ring-2 focus:ring-blue-600 focus:outline-none transition-all"></textarea>
                        <span class="text-[11px] text-slate-500 mt-1 block leading-normal">
                            Tim rekrutmen akan menyiapkan akomodasi yang Anda cantumkan sebelum sesi seleksi berlangsung.
                        </span>
                    </div>

                    <!-- 4. Kotak Centang Persetujuan Data -->
                    <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox"
                                   name="consent_agreement"
                                   id="consent-check"
                                   value="1"
                                   required
                                   class="w-4 h-4 mt-0.5 rounded text-blue-900 border-slate-300 focus:ring-blue-600 focus:outline-none cursor-pointer">
                            <span class="text-xs text-slate-700 leading-relaxed font-medium">
                                Saya menyetujui bahwa data profil dan rincian kebutuhan aksesibilitas saya akan dibagikan kepada tim HRD perekrut demi penyesuaian proses seleksi yang setara, adil, dan inklusif. <span class="text-red-600 font-bold">*</span>
                            </span>
                        </label>
                    </div>

                    <!-- Modal Actions Buttons -->
                    <div class="pt-2 flex items-center justify-end gap-3 border-t border-slate-100">
                        <button type="button"
                                @click="applyModalOpen = false"
                                class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 font-semibold text-sm transition-colors focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:outline-none">
                            Batal
                        </button>
                        @if (count($candidateDocuments) > 0)
                            <button type="submit"
                                    class="px-6 py-2.5 bg-blue-900 hover:bg-blue-800 text-white font-extrabold text-sm rounded-xl shadow-md transition-all flex items-center gap-2 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                                <span>Kirim Lamaran</span>
                            </button>
                        @else
                            <a href="{{ route('kandidat.profil', ['tab' => 'cv']) }}"
                               class="px-6 py-2.5 bg-blue-900 hover:bg-blue-800 text-white font-extrabold text-sm rounded-xl shadow-md transition-all">
                                Kelola Dokumen Profil
                            </a>
                        @endif
                    </div>

                </form>

            </div>
        </div>

    </div>

</div>
@endsection
