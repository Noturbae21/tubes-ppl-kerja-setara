@extends('layouts.kandidat')

@section('title', 'Riwayat Lamaran Saya - KerjaSetara')
@section('meta_description', 'Pantau status lamaran pekerjaan dan tahapan seleksi rekrutmen inklusif Anda di KerjaSetara.')

@section('content')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        #sk-printable-area, #sk-printable-area * {
            visibility: visible;
        }
        #sk-printable-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
            border: none !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="bg-[#f8fafc] min-h-screen py-8 sm:py-10 text-slate-900"
     x-data="{
        activeTab: '{{ $activeStatus ?? 'all' }}',
        activeModal: null,
        offerStep: 'detail',
        declineReason: 'Menerima tawaran di perusahaan lain',
        customReason: '',
        selectedApp: null,

        openModal(type, appData) {
            this.activeModal = type;
            this.offerStep = 'detail';
            this.declineReason = 'Menerima tawaran di perusahaan lain';
            this.customReason = '';
            this.selectedApp = appData;
            document.body.classList.add('overflow-hidden');
        },
        closeModal() {
            this.activeModal = null;
            this.offerStep = 'detail';
            this.selectedApp = null;
            document.body.classList.remove('overflow-hidden');
        }
     }"
     @keydown.escape.window="closeModal()">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header: Judul & Subteks Deskripsi -->
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Riwayat Lamaran Saya
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Pantau status lamaran pekerjaan dan tahapan seleksi rekrutmen Anda di sini.
            </p>
        </div>

        <!-- Tab Filter Status Lamaran -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-1.5 inline-flex flex-wrap items-center gap-1 shadow-xs mb-6 w-full sm:w-auto"
             role="tablist"
             aria-label="Filter Status Lamaran Pekerjaan">
            
            <!-- Tab: Semua Lamaran -->
            <button type="button"
                    @click="activeTab = 'all'"
                    :class="activeTab === 'all' 
                        ? 'bg-[#193a7c] text-white shadow-xs font-semibold' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-medium'"
                    class="px-4 py-2 rounded-xl text-sm transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    role="tab"
                    :aria-selected="(activeTab === 'all').toString()">
                Semua Lamaran ({{ $statusCounts['all'] ?? 4 }})
            </button>

            <!-- Tab: Menunggu Review -->
            <button type="button"
                    @click="activeTab = 'pending'"
                    :class="activeTab === 'pending' 
                        ? 'bg-[#193a7c] text-white shadow-xs font-semibold' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-medium'"
                    class="px-4 py-2 rounded-xl text-sm transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    role="tab"
                    :aria-selected="(activeTab === 'pending').toString()">
                Menunggu Review ({{ $statusCounts['pending'] ?? 1 }})
            </button>

            <!-- Tab: Wawancara -->
            <button type="button"
                    @click="activeTab = 'interview'"
                    :class="activeTab === 'interview' 
                        ? 'bg-[#193a7c] text-white shadow-xs font-semibold' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-medium'"
                    class="px-4 py-2 rounded-xl text-sm transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    role="tab"
                    :aria-selected="(activeTab === 'interview').toString()">
                Wawancara ({{ $statusCounts['interview'] ?? 1 }})
            </button>

            <!-- Tab: Diterima -->
            <button type="button"
                    @click="activeTab = 'accepted'"
                    :class="activeTab === 'accepted' 
                        ? 'bg-[#193a7c] text-white shadow-xs font-semibold' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-medium'"
                    class="px-4 py-2 rounded-xl text-sm transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    role="tab"
                    :aria-selected="(activeTab === 'accepted').toString()">
                Diterima ({{ $statusCounts['accepted'] ?? 1 }})
            </button>

            <!-- Tab: Ditolak -->
            <button type="button"
                    @click="activeTab = 'rejected'"
                    :class="activeTab === 'rejected' 
                        ? 'bg-[#193a7c] text-white shadow-xs font-semibold' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-medium'"
                    class="px-4 py-2 rounded-xl text-sm transition-all focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none"
                    role="tab"
                    :aria-selected="(activeTab === 'rejected').toString()">
                Ditolak ({{ $statusCounts['rejected'] ?? 1 }})
            </button>
        </div>

        <!-- Daftar Kartu Riwayat Lamaran -->
        @if($applications->count() > 0)
            <div class="space-y-3.5" role="list" aria-label="Daftar Riwayat Lamaran Pekerjaan">
                @foreach($applications as $app)
                    @php
                        $job = $app->jobVacancy;
                        $company = $job?->company;
                        $initials = $app->company_initials;
                        $bgClass = $app->initials_bg_class;
                        $filterCategory = $app->filter_category;
                    @endphp

                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xs hover:border-slate-300 transition-all duration-200"
                         x-show="activeTab === 'all' || activeTab === '{{ $filterCategory }}'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         role="listitem">
                        
                        <!-- Kolom 1: Logo Perusahaan (Inisial) & Nama Posisi & Perusahaan -->
                        <div class="flex items-center gap-4 min-w-[280px] lg:min-w-[340px]">
                            <!-- Circle Avatar Inisial Perusahaan -->
                            <div class="w-12 h-12 rounded-full {{ $bgClass }} text-white font-bold text-base flex items-center justify-center flex-shrink-0 shadow-xs tracking-tight"
                                 aria-hidden="true">
                                {{ $initials }}
                            </div>

                            <div class="flex flex-col">
                                <h2 class="text-base font-bold text-slate-900 leading-snug">
                                    <a href="{{ route('kandidat.lowongan.show', $job->id ?? 1) }}" 
                                       class="hover:text-blue-900 hover:underline transition-colors focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none rounded">
                                        {{ $job->title ?? 'Posisi Pekerjaan' }}
                                    </a>
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    {{ $company->company_name ?? 'Perusahaan Mitra' }} - {{ $job->location ?? 'Indonesia' }}
                                </p>
                            </div>
                        </div>

                        <!-- Kolom 2: Tanggal Lamar -->
                        <div class="text-xs sm:text-sm text-slate-500 min-w-[150px]">
                            <span>{{ $app->formatted_applied_date }}</span>
                        </div>

                        <!-- Kolom 3: Status Lamaran -->
                        <div class="min-w-[170px]">
                            @if($app->status === 'interview')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#fef3c7] text-[#92400e]">
                                    Tahap Wawancara
                                </span>
                            @elseif(in_array($app->status, ['pending', 'shortlisted']))
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#fef9c3] text-[#854d0e] border border-amber-200/60">
                                    Menunggu Review HR
                                </span>
                            @elseif($app->status === 'reviewed')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                    Lolos Review Administrasi
                                </span>
                            @elseif($app->status === 'offered')
                                <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#ecfdf5] text-[#065f46] border border-emerald-200/60">
                                    <span>Tawaran Kerja Diterima</span>
                                    <span aria-hidden="true">🎉</span>
                                </span>
                            @elseif($app->status === 'accepted')
                                <span class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 text-white shadow-2xs">
                                    <span>{{ $app->offer_status === 'accepted' ? 'Tawaran Disetujui' : 'Diterima Perusahaan' }}</span>
                                    <span aria-hidden="true">🎉</span>
                                </span>
                            @elseif($app->status === 'declined_by_candidate')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-300">
                                    Tawaran Ditolak
                                </span>
                            @elseif($app->status === 'rejected')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-[#fef2f2] text-[#991b1b] border border-rose-200/60">
                                    Tidak Dilanjutkan
                                </span>
                            @elseif($app->status === 'cancelled')
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    Dibatalkan
                                </span>
                            @else
                                <span class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ $app->status_badge_class }}">
                                    {{ $app->status_label }}
                                </span>
                            @endif
                        </div>

                        <!-- Kolom 4: Aksi Berdasarkan Status -->
                        <div class="flex items-center justify-end min-w-[180px]">
                            @if($app->status === 'interview')
                                <!-- Tombol: Lihat Detail Jadwal -->
                                <button type="button"
                                        @click="openModal('interview', {{ json_encode([
                                            'id' => $app->id,
                                            'title' => $job->title ?? 'UI/UX Designer',
                                            'company' => $company->company_name ?? 'PT Teknologi Inovatif',
                                            'interview_date' => $app->formatted_interview_date,
                                            'interview_method' => $app->interview_method ?? 'Metode belum diinformasikan.',
                                            'interview_link' => $app->interview_link,
                                            'assistive_facilities' => $app->interview_assistive_facilities ?? 'Belum ada fasilitas asistif yang dicatat.'
                                        ]) }})"
                                        class="w-full sm:w-auto bg-[#193a7c] hover:bg-blue-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-xs transition-colors focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none text-center">
                                    Lihat Detail Jadwal
                                </button>

                            @elseif(in_array($app->status, ['pending', 'reviewed', 'shortlisted']))
                                <!-- Tombol: Batalkan Lamaran -->
                                <button type="button"
                                        @click="openModal('cancel', {{ json_encode([
                                            'id' => $app->id,
                                            'title' => $job->title ?? 'Frontend Developer',
                                            'company' => $company->company_name ?? 'Nusa Digital',
                                            'applied_date' => $app->formatted_applied_date
                                        ]) }})"
                                        class="w-full sm:w-auto border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:outline-none text-center">
                                    Batalkan Lamaran
                                </button>

                            @elseif($app->status === 'offered')
                                <!-- Tombol: Lihat Penawaran (Hijau) -->
                                <button type="button"
                                        @click="openModal('offer', {{ json_encode([
                                            'id' => $app->id,
                                            'title' => $job->title ?? 'Customer Support',
                                            'job_type' => ucfirst($job->job_type ?? 'Full-Time'),
                                            'location' => $job->location ?? 'Jakarta',
                                            'company' => $company->company_name ?? 'PT Solusi Bersama',
                                            'salary' => $app->offer_salary ?? 'Belum dicantumkan.',
                                            'benefits' => $app->offer_benefits ?? 'Belum dicantumkan.',
                                            'start_date' => $app->formatted_offer_start_date,
                                            'facilities' => $app->offer_facilities ?? 'Belum dicantumkan.',
                                            'notes' => $app->offer_notes,
                                            'offer_status' => $app->offer_status ?? 'offered'
                                        ]) }})"
                                        class="w-full sm:w-auto bg-[#059669] hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-xs transition-colors focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:outline-none text-center cursor-pointer">
                                    Lihat Penawaran
                                </button>

                            @elseif($app->status === 'accepted')
                                @if($app->offer_status === 'accepted')
                                    <!-- Tombol: Lihat Surat Keputusan (SK) -->
                                    <button type="button"
                                            @click="openModal('sk', {{ json_encode([
                                            'id' => $app->id,
                                            'sk_number' => $app->sk_number,
                                            'candidate_name' => $user->full_name ?? $user->name,
                                            'title' => $job->title ?? 'Customer Support',
                                            'job_type' => ucfirst($job->job_type ?? 'Full-Time'),
                                            'location' => $job->location ?? 'Jakarta',
                                            'company' => $company->company_name ?? 'PT Solusi Bersama',
                                            'salary' => $app->offer_salary ?? 'Belum dicantumkan.',
                                            'benefits' => $app->offer_benefits ?? 'Belum dicantumkan.',
                                            'start_date' => $app->formatted_offer_start_date,
                                            'facilities' => $app->offer_facilities ?? 'Belum dicantumkan.',
                                            'notes' => $app->offer_notes,
                                            'responded_at' => ($app->responded_at ?? $app->updated_at ?? now())->format('d M Y, H:i') . ' WIB'
                                            ]) }})"
                                            class="w-full sm:w-auto bg-[#059669] hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-xs transition-colors focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:outline-none text-center cursor-pointer">
                                        Lihat Surat Keputusan (SK)
                                    </button>
                                @else
                                    <span class="text-xs font-semibold text-emerald-700">Hasil seleksi dari perusahaan</span>
                                @endif

                            @elseif($app->status === 'declined_by_candidate')
                                <!-- Tombol: Lihat Ringkasan (Read-Only) -->
                                <button type="button"
                                        @click="openModal('decline_summary', {{ json_encode([
                                            'id' => $app->id,
                                            'title' => $job->title ?? 'Customer Support',
                                            'job_type' => ucfirst($job->job_type ?? 'Full-Time'),
                                            'location' => $job->location ?? 'Jakarta',
                                            'company' => $company->company_name ?? 'PT Solusi Bersama',
                                            'salary' => $app->offer_salary ?? 'Belum dicantumkan.',
                                            'benefits' => $app->offer_benefits ?? 'Belum dicantumkan.',
                                            'start_date' => $app->formatted_offer_start_date,
                                            'decline_reason' => $app->decline_reason ?? 'Menolak penawaran kerja.',
                                            'responded_at' => ($app->responded_at ?? $app->updated_at ?? now())->format('d M Y, H:i') . ' WIB'
                                        ]) }})"
                                        class="w-full sm:w-auto border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:outline-none text-center cursor-pointer">
                                    Lihat Ringkasan
                                </button>

                            @elseif($app->status === 'rejected')
                                <!-- Tombol: Lihat Catatan Evaluasi -->
                                <button type="button"
                                        @click="openModal('feedback', {{ json_encode([
                                            'id' => $app->id,
                                            'title' => $job->title ?? 'Data Analyst',
                                            'company' => $company->company_name ?? 'Arunika Finance',
                                            'date' => $app->formatted_rejection_date,
                                            'feedback' => $app->rejection_feedback ?? 'Perusahaan belum memberikan catatan tambahan.',
                                            'recommendation' => $app->rejection_recommendation ?? 'Tidak ada saran pengembangan tambahan.'
                                        ]) }})"
                                        class="w-full sm:w-auto border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:outline-none text-center">
                                    Lihat Catatan
                                </button>

                            @else
                                <span class="text-xs text-slate-400 italic">Tidak ada aksi aktif</span>
                            @endif
                        </div>

                    </div>
                @endforeach
            </div>

            <!-- Bagian Pagination di Bawah -->
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                <!-- Counter Data -->
                <div class="text-xs sm:text-sm text-slate-500">
                    Menampilkan 1–{{ $applications->count() }} dari {{ $applications->total() }} lamaran
                </div>

                <!-- Navigasi Halaman -->
                <nav class="inline-flex items-center gap-1.5" aria-label="Navigasi Halaman Lamaran">
                    <!-- Tombol Sebelumnya (<) -->
                    <a href="{{ $applications->previousPageUrl() ?: '#' }}"
                       class="w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 flex items-center justify-center hover:bg-slate-50 transition-colors {{ $applications->onFirstPage() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}"
                       aria-label="Halaman Sebelumnya"
                       aria-disabled="{{ $applications->onFirstPage() ? 'true' : 'false' }}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>

                    <!-- Tombol Nomor Halaman 1 (Aktif) -->
                    <span class="w-9 h-9 rounded-lg bg-[#193a7c] text-white font-bold text-sm flex items-center justify-center shadow-xs"
                          aria-current="page">
                        {{ $applications->currentPage() }}
                    </span>

                    <!-- Tombol Berikutnya (>) -->
                    <a href="{{ $applications->nextPageUrl() ?: '#' }}"
                       class="w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 flex items-center justify-center hover:bg-slate-50 transition-colors {{ !$applications->hasMorePages() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}"
                       aria-label="Halaman Berikutnya"
                       aria-disabled="{{ !$applications->hasMorePages() ? 'true' : 'false' }}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </nav>
            </div>

        @else
            <!-- State Kosong jika belum ada lamaran -->
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200 shadow-xs">
                <div class="w-16 h-16 bg-blue-50 text-blue-900 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h2 class="text-lg font-bold text-slate-900 mb-1">Belum Ada Riwayat Lamaran</h2>
                <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                    Anda belum mengirimkan lamaran ke lowongan inklusif manapun. Temukan posisi impian yang sesuai akomodasi Anda sekarang.
                </p>
                <a href="{{ route('kandidat.home') }}" class="btn-primary text-sm py-2.5 px-6 inline-flex items-center gap-2">
                    Jelajahi Lowongan Inklusif
                </a>
            </div>
        @endif

    </div>


    <!-- ========================================================================= -->
    <!-- KOMPONEN MODAL / POPUP INTERAKTIF (WCAG 2.1 Level AA)                    -->
    <!-- ========================================================================= -->

    <!-- 1. MODAL DETAIL JADWAL WAWANCARA -->
    <div x-show="activeModal === 'interview'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-interview-title"
         role="dialog"
         aria-modal="true">
        
        <!-- Backdrop Dim with Blur -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             x-show="activeModal === 'interview'"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-end="opacity-0"
             @click="closeModal()"></div>

        <!-- Dialog Box -->
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 sm:p-7 text-left shadow-2xl transition-all sm:my-8 w-full max-w-lg border border-slate-100"
                 x-show="activeModal === 'interview'"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                
                <!-- Close Button (X) -->
                <button type="button"
                        @click="closeModal()"
                        class="absolute top-5 right-5 p-1 rounded-lg border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none transition-colors"
                        aria-label="Tutup jendela detail jadwal wawancara">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Modal Header -->
                <div class="pr-8">
                    <h3 id="modal-interview-title" class="text-lg font-bold text-slate-900 tracking-tight">
                        Detail Jadwal Wawancara
                    </h3>
                    <p class="text-sm font-semibold text-slate-800 mt-2">
                        <span x-text="selectedApp?.title"></span> di <span x-text="selectedApp?.company"></span>
                    </p>
                </div>

                <!-- Info Rows -->
                <div class="mt-5 space-y-4">
                    <!-- Row: Tanggal & Waktu -->
                    <div class="flex items-start gap-3.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 font-medium block">Tanggal & waktu</span>
                            <span class="text-sm font-bold text-slate-900" x-text="selectedApp?.interview_date"></span>
                        </div>
                    </div>

                    <!-- Row: Lokasi / Metode Wawancara -->
                    <div class="flex items-start gap-3.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 font-medium block">Lokasi / metode wawancara</span>
                            <span class="text-sm text-slate-800 leading-snug" x-text="selectedApp?.interview_method"></span>
                        </div>
                    </div>

                    <!-- Box Fasilitas Asistif Inklusif -->
                    <div class="bg-blue-50/80 rounded-xl p-3.5 border border-blue-100 flex items-start gap-3 mt-4">
                        <div class="text-blue-700 flex-shrink-0 mt-0.5" aria-hidden="true">
                            <!-- Accessibility Icon -->
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <p class="text-xs sm:text-sm text-blue-900 font-medium leading-relaxed">
                            <span class="font-bold">Fasilitas asistif yang disiapkan perusahaan:</span>
                            <span x-text="selectedApp?.assistive_facilities"></span>
                        </p>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button"
                            @click="closeModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-slate-300 focus-visible:outline-none transition-colors">
                        Tutup
                    </button>
                    <a x-show="selectedApp?.interview_link"
                       :href="selectedApp?.interview_link"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="px-5 py-2.5 rounded-xl bg-[#193a7c] text-white text-sm font-semibold hover:bg-blue-800 shadow-xs focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none transition-colors inline-flex items-center gap-2">
                        <span>Buka Link Meeting Zoom</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                    <span x-show="!selectedApp?.interview_link" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-sm font-semibold" aria-live="polite">
                        Tautan meeting belum tersedia
                    </span>
                </div>

            </div>
        </div>
    </div>


    <!-- 2. MODAL DETAIL TAWARAN KERJA DITERIMA (Sesuai Desain Figma) -->
    <div x-show="activeModal === 'offer'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-offer-title"
         role="dialog"
         aria-modal="true">
        
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             x-show="activeModal === 'offer'"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-end="opacity-0"
             @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 w-full max-w-xl border border-slate-100"
                 x-show="activeModal === 'offer'"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                
                <!-- Close Button (X) -->
                <button type="button"
                        @click="closeModal()"
                        class="absolute top-6 right-6 p-1.5 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none transition-colors"
                        aria-label="Tutup jendela penawaran kerja">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Header -->
                <div class="pr-8">
                    <h3 id="modal-offer-title" class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                        <span>🎉</span>
                        <span>Tawaran Kerja Diterima - <span x-text="selectedApp?.company"></span></span>
                    </h3>
                    <div class="mt-4">
                        <h4 class="text-base font-bold text-slate-900" x-text="(selectedApp?.title || 'Customer Support') + ' (' + (selectedApp?.job_type || 'Full-Time') + ')'"></h4>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <span x-text="selectedApp?.company"></span> · <span x-text="selectedApp?.location || 'Jakarta'"></span>
                        </p>
                    </div>
                </div>

                <!-- Offering Details Card Box -->
                <div class="mt-4 rounded-2xl border border-slate-200/90 p-4 sm:p-5 space-y-4 bg-white">
                    <!-- Gaji & Tunjangan -->
                    <div class="flex items-start gap-3.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 font-medium block">Gaji & tunjangan</span>
                            <span class="text-xs sm:text-sm font-semibold text-slate-900 leading-relaxed block mt-0.5">
                                <span x-text="selectedApp?.salary"></span><template x-if="selectedApp?.benefits"><span>, <span x-text="selectedApp?.benefits"></span></span></template>
                            </span>
                        </div>
                    </div>

                    <!-- Tanggal Mulai Bekerja -->
                    <div class="flex items-start gap-3.5 pt-2 border-t border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 mt-0.5" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 font-medium block">Tanggal mulai bekerja</span>
                            <span class="text-xs sm:text-sm font-semibold text-slate-900 block mt-0.5" x-text="selectedApp?.start_date"></span>
                        </div>
                    </div>
                </div>

                <!-- Fasilitas Ramah Disabilitas Terkonfirmasi Box (Hijau) -->
                <div class="bg-emerald-50/80 rounded-2xl p-4 border border-emerald-200/80 flex items-start gap-3 mt-4">
                    <div class="text-emerald-700 flex-shrink-0 mt-0.5" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-emerald-950 block">Fasilitas ramah disabilitas terkonfirmasi</span>
                        <p class="text-xs text-emerald-900 mt-1 leading-relaxed" x-text="selectedApp?.facilities"></p>
                    </div>
                </div>
                <div x-show="selectedApp?.notes" class="mt-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <span class="text-xs font-bold text-slate-800 block">Catatan tambahan perusahaan</span>
                    <p class="text-xs text-slate-700 mt-1 leading-relaxed" x-text="selectedApp?.notes"></p>
                </div>

                <!-- Step 1: Footer Tombol Utama -->
                <div x-show="offerStep === 'detail'" class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button"
                            @click="offerStep = 'decline_form'"
                            class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:outline-none cursor-pointer">
                        Tolak Tawaran
                    </button>

                    <button type="button"
                            @click="offerStep = 'confirm_accept'"
                            class="px-6 py-2.5 rounded-xl bg-[#059669] hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs flex items-center justify-center gap-2 focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:outline-none transition-colors cursor-pointer">
                        <span>Terima Penawaran Kerja</span>
                    </button>
                </div>

                <!-- Step 2A: Konfirmasi Singkat Terima Penawaran -->
                <div x-show="offerStep === 'confirm_accept'" x-cloak class="mt-6 pt-5 border-t border-slate-100">
                    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 mb-4">
                        <h4 class="text-sm font-bold text-emerald-950">Konfirmasi Persetujuan Penawaran Kerja</h4>
                        <p class="text-xs text-emerald-900 mt-1 leading-relaxed">
                            Dengan menyetujui penawaran ini, status lamaran Anda akan resmi disahkan, tim HRD <strong x-text="selectedApp?.company"></strong> akan diberitahu untuk persiapan onboarding, dan Surat Keputusan (SK) Anda akan diterbitkan.
                        </p>
                    </div>
                    <form method="POST" :action="'/kandidat/lamaran/' + selectedApp?.id + '/accept'" class="flex items-center justify-end gap-3">
                        @csrf
                        <button type="button"
                                @click="offerStep = 'detail'"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition-colors cursor-pointer">
                            Kembali
                        </button>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-[#059669] hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                            Ya, Saya Terima Penawaran
                        </button>
                    </form>
                </div>

                <!-- Step 2B: Form Alasan Tolak Tawaran -->
                <div x-show="offerStep === 'decline_form'" x-cloak class="mt-6 pt-5 border-t border-slate-100">
                    <form method="POST" :action="'/kandidat/lamaran/' + selectedApp?.id + '/decline'" class="space-y-4">
                        @csrf
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">Pilih Alasan Penolakan Tawaran</h4>
                            <p class="text-xs text-slate-500 mt-0.5">Alasan Anda akan dikirimkan secara profesional kepada tim HRD.</p>
                        </div>

                        <div class="space-y-2 text-xs sm:text-sm text-slate-700">
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="decline_reason" value="Menerima tawaran di perusahaan lain" x-model="declineReason" class="text-rose-600 focus:ring-rose-500">
                                <span>Menerima tawaran di perusahaan lain</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="decline_reason" value="Pertimbangan lokasi / jadwal kerja" x-model="declineReason" class="text-rose-600 focus:ring-rose-500">
                                <span>Pertimbangan lokasi / jadwal kerja</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="decline_reason" value="Kompensasi belum sesuai" x-model="declineReason" class="text-rose-600 focus:ring-rose-500">
                                <span>Kompensasi belum sesuai</span>
                            </label>
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="decline_reason" value="Lainnya" x-model="declineReason" class="text-rose-600 focus:ring-rose-500">
                                <span>Alasan lainnya</span>
                            </label>
                        </div>

                        <div x-show="declineReason === 'Lainnya'" x-cloak>
                            <label for="custom_reason" class="block text-xs font-semibold text-slate-700 mb-1">Tuliskan alasan Anda:</label>
                            <textarea id="custom_reason" name="custom_reason" x-model="customReason" rows="2"
                                      placeholder="Tuliskan alasan penolakan Anda secara singkat..."
                                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button"
                                    @click="offerStep = 'detail'"
                                    class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition-colors cursor-pointer">
                                Kembali
                            </button>
                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                                Konfirmasi Tolak Tawaran
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>


    <!-- 2B. MODAL SURAT KEPUTUSAN PENERIMAAN KERJA (SK) -->
    <div x-show="activeModal === 'sk'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-sk-title"
         role="dialog"
         aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity no-print"
             x-show="activeModal === 'sk'"
             @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div id="sk-printable-area"
                 class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 w-full max-w-2xl border border-slate-200"
                 x-show="activeModal === 'sk'">

                <button type="button"
                        @click="closeModal()"
                        class="no-print absolute top-6 right-6 p-1.5 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 transition-colors"
                        aria-label="Tutup Surat Keputusan">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Kop Dokumen Resmi -->
                <div class="border-b-2 border-[#193a7c] pb-4 pr-8">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-widest text-emerald-700">Dokumen Resmi KerjaSetara</span>
                            <h3 id="modal-sk-title" class="text-xl font-extrabold text-slate-900 tracking-tight mt-0.5">
                                SURAT KEPUTUSAN PENERIMAAN KERJA (SK)
                            </h3>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <span>✓</span> RESMI DISAHKAN
                        </span>
                    </div>
                    <p class="text-xs font-mono text-slate-500 mt-2">
                        Nomor SK: <strong class="text-slate-800" x-text="selectedApp?.sk_number"></strong>
                    </p>
                </div>

                <!-- Isi Dokumen SK -->
                <div class="mt-5 space-y-4 text-xs sm:text-sm text-slate-700">
                    <p class="leading-relaxed">
                        Berdasarkan hasil proses seleksi rekrutmen inklusif dan persetujuan penawaran kerja, dengan ini menerangkan bahwa:
                    </p>

                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Nama Lengkap</span>
                            <span class="col-span-2 font-bold text-slate-900" x-text="selectedApp?.candidate_name"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Perusahaan</span>
                            <span class="col-span-2 font-bold text-slate-900" x-text="selectedApp?.company"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Posisi Jabatan</span>
                            <span class="col-span-2 font-bold text-slate-900" x-text="(selectedApp?.title || '') + ' (' + (selectedApp?.job_type || 'Full-Time') + ')'"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Lokasi Penempatan</span>
                            <span class="col-span-2 font-semibold text-slate-800" x-text="selectedApp?.location"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Gaji & Tunjangan</span>
                            <span class="col-span-2 font-semibold text-slate-800">
                                <span x-text="selectedApp?.salary"></span><template x-if="selectedApp?.benefits"><span>, <span x-text="selectedApp?.benefits"></span></span></template>
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <span class="text-slate-500 font-medium">Tanggal Mulai Kerja</span>
                            <span class="col-span-2 font-bold text-emerald-800" x-text="selectedApp?.start_date"></span>
                        </div>
                    </div>

                    <div class="bg-emerald-50/80 rounded-2xl p-4 border border-emerald-200">
                        <span class="text-xs font-bold text-emerald-950 block">Fasilitas Ramah Disabilitas yang Dikonfirmasi</span>
                        <p class="text-xs text-emerald-900 mt-1 leading-relaxed" x-text="selectedApp?.facilities"></p>
                    </div>
                    <div x-show="selectedApp?.notes" class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <span class="text-xs font-bold text-slate-800 block">Catatan tambahan perusahaan</span>
                        <p class="text-xs text-slate-700 mt-1 leading-relaxed" x-text="selectedApp?.notes"></p>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-500 pt-2">
                        <span>Disetujui kandidat pada: <strong class="text-slate-800" x-text="selectedApp?.responded_at"></strong></span>
                        <span class="font-semibold text-emerald-700">Status: Siap Onboarding</span>
                    </div>
                </div>

                <!-- Footer SK -->
                <div class="no-print mt-6 pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button"
                            @click="closeModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-semibold transition-colors cursor-pointer">
                        Tutup
                    </button>
                    <button type="button"
                            @click="window.print()"
                            class="px-6 py-2.5 rounded-xl bg-[#193a7c] hover:bg-blue-900 text-white text-sm font-semibold shadow-xs inline-flex items-center gap-2 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak / Unduh PDF</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 2C. MODAL RINGKASAN PENOLAKAN TAWARAN (READ-ONLY) -->
    <div x-show="activeModal === 'decline_summary'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-decline-summary-title"
         role="dialog"
         aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             x-show="activeModal === 'decline_summary'"
             @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 w-full max-w-lg border border-slate-100"
                 x-show="activeModal === 'decline_summary'">

                <button type="button"
                        @click="closeModal()"
                        class="absolute top-6 right-6 p-1.5 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 transition-colors"
                        aria-label="Tutup ringkasan penawaran">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="pr-8">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-300 mb-2">
                        Tawaran Ditolak (Read-Only)
                    </span>
                    <h3 id="modal-decline-summary-title" class="text-xl font-bold text-slate-900 tracking-tight">
                        Ringkasan Penawaran Kerja
                    </h3>
                    <p class="text-sm font-semibold text-slate-700 mt-1">
                        <span x-text="selectedApp?.title"></span> · <span x-text="selectedApp?.company"></span>
                    </p>
                </div>

                <div class="mt-4 rounded-2xl border border-slate-200 p-4 space-y-3 text-xs sm:text-sm bg-slate-50/70">
                    <div>
                        <span class="text-xs text-slate-500 block">Gaji & Tunjangan yang Ditawarkan</span>
                        <span class="font-semibold text-slate-900">
                            <span x-text="selectedApp?.salary"></span><template x-if="selectedApp?.benefits"><span>, <span x-text="selectedApp?.benefits"></span></span></template>
                        </span>
                    </div>
                    <div class="pt-2 border-t border-slate-200/70">
                        <span class="text-xs text-slate-500 block">Tanggal Mulai yang Direncanakan</span>
                        <span class="font-semibold text-slate-900" x-text="selectedApp?.start_date"></span>
                    </div>
                </div>

                <div class="mt-4 rounded-2xl bg-rose-50/70 border border-rose-200 p-4">
                    <span class="text-xs font-bold text-rose-900 block">Alasan Penolakan Anda</span>
                    <p class="text-xs sm:text-sm text-rose-800 mt-1 leading-relaxed" x-text="selectedApp?.decline_reason"></p>
                    <p class="text-[11px] text-rose-600 mt-2">Direspons pada: <span x-text="selectedApp?.responded_at"></span></p>
                </div>

                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-end">
                    <button type="button"
                            @click="closeModal()"
                            class="px-6 py-2.5 rounded-xl bg-[#193a7c] hover:bg-blue-900 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. MODAL KONFIRMASI BATALKAN LAMARAN (Sesuai Desain Figma) -->
    <div x-show="activeModal === 'cancel'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-cancel-title"
         role="dialog"
         aria-modal="true">
        
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             x-show="activeModal === 'cancel'"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-end="opacity-0"
             @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 w-full max-w-md border border-slate-100"
                 x-show="activeModal === 'cancel'"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                
                <!-- Close Button (X) -->
                <button type="button"
                        @click="closeModal()"
                        class="absolute top-6 right-6 p-1.5 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:outline-none transition-colors"
                        aria-label="Tutup jendela batalkan lamaran">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Header -->
                <h3 id="modal-cancel-title" class="text-xl font-bold text-slate-900 tracking-tight">
                    Batalkan Lamaran Ini?
                </h3>

                <!-- Icon Peringatan (Orange soft circle) -->
                <div class="my-5 w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>

                <!-- Deskripsi Peringatan sesuai Figma -->
                <p class="text-sm text-slate-600 leading-relaxed">
                    Apakah Anda yakin ingin membatalkan lamaran untuk posisi '<span class="font-semibold text-slate-900" x-text="selectedApp?.title || 'Frontend Developer'"></span>' di <span class="font-semibold text-slate-900" x-text="selectedApp?.company || 'Nusa Digital'"></span>? Tindakan ini tidak dapat dibatalkan.
                </p>

                <!-- Form Action Submit -->
                <form method="POST" :action="'/kandidat/lamaran/' + selectedApp?.id + '/batal'" class="mt-8">
                    @csrf
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button"
                                @click="closeModal()"
                                class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-slate-300 focus-visible:outline-none transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#EF4444] hover:bg-red-600 text-white text-sm font-semibold shadow-xs flex items-center gap-2 focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:outline-none transition-colors cursor-pointer">
                            <span>Ya, Batalkan Lamaran</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>


    <!-- 4. MODAL CATATAN EVALUASI REKRUTMEN (Sesuai Desain Figma) -->
    <div x-show="activeModal === 'feedback'"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-feedback-title"
         role="dialog"
         aria-modal="true">
        
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
             x-show="activeModal === 'feedback'"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-end="opacity-0"
             @click="closeModal()"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-8 text-left shadow-2xl transition-all sm:my-8 w-full max-w-lg border border-slate-100"
                 x-show="activeModal === 'feedback'"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                
                <!-- Close Button (X) -->
                <button type="button"
                        @click="closeModal()"
                        class="absolute top-6 right-6 p-1.5 rounded-xl border border-slate-200 text-slate-400 hover:text-slate-600 hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none transition-colors"
                        aria-label="Tutup jendela catatan evaluasi">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Header -->
                <div class="pr-8">
                    <h3 id="modal-feedback-title" class="text-xl font-bold text-slate-900 tracking-tight">
                        Catatan Evaluasi Rekrutmen
                    </h3>
                    <p class="text-sm font-semibold text-slate-800 mt-2">
                        <span x-text="selectedApp?.title || 'Data Analyst'"></span> di <span x-text="selectedApp?.company || 'Arunika Finance'"></span>
                    </p>
                </div>

                <!-- Feedback Content Box -->
                <div class="mt-4 rounded-2xl border border-slate-200/90 p-4 sm:p-5 bg-white">
                    <div class="flex items-center gap-2 text-blue-900 font-bold text-xs">
                        <svg class="w-4 h-4 text-blue-900" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        <span>Umpan balik rekrutmen</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed mt-2.5"
                       x-text="selectedApp?.feedback || 'Terima kasih atas antusiasme Anda. Saat ini kami telah memilih kandidat lain yang pengalamannya lebih spesifik dengan kebutuhan data warehouse kami. Tetap semangat!'">
                        Terima kasih atas antusiasme Anda. Saat ini kami telah memilih kandidat lain yang pengalamannya lebih spesifik dengan kebutuhan data warehouse kami. Tetap semangat!
                    </p>
                </div>

                <!-- Footer Actions -->
                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-end">
                    <button type="button"
                            @click="closeModal()"
                            class="px-6 py-2.5 rounded-xl bg-[#193a7c] hover:bg-blue-900 text-white text-sm font-semibold shadow-xs focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:outline-none transition-colors cursor-pointer">
                        Tutup Catatan
                    </button>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection
