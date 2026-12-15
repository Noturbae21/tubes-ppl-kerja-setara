@extends('hrd.layouts.app')

@section('title', 'Kelola Pelamar Kerja')

@section('content')
@php
    $previousApplication = $applications->getCollection()->firstWhere('id', old('application_id'));
@endphp
<div class="py-6 space-y-6" x-data="{
    // Modal Evaluasi State
    modalOpen: false,
    modalError: '',
    activeApplicantTab: 'evaluation',
    avatarFailed: false,
    decisionOpen: @js($errors->any() && old('_form') === 'status'),
    decisionStatus: @js(old('status', 'pending')),
    decisionApplicationId: @js(old('application_id', '')),
    decisionCandidateName: @js($previousApplication?->user?->name ?? 'Kandidat'),
    decisionForm: {
        interview_at: @js(old('interview_at', '')),
        interview_method: @js(old('interview_method', 'Zoom Meeting')),
        interview_link: @js(old('interview_link', '')),
        interview_assistive_facilities: @js(old('interview_assistive_facilities', '')),
        offer_salary: @js(old('offer_salary', '')),
        offer_benefits: @js(old('offer_benefits', '')),
        offer_start_date: @js(old('offer_start_date', '')),
        offer_facilities: @js(old('offer_facilities', '')),
        offer_notes: @js(old('offer_notes', '')),
        rejection_feedback: @js(old('rejection_feedback', '')),
        rejection_recommendation: @js(old('rejection_recommendation', ''))
    },
    openDecision(id, status, candidateName, details = {}) {
        this.decisionApplicationId = id;
        this.decisionStatus = status;
        this.decisionCandidateName = candidateName;
        this.decisionForm = {
            interview_at: '',
            interview_method: 'Zoom Meeting',
            interview_link: '',
            interview_assistive_facilities: '',
            offer_salary: '',
            offer_benefits: '',
            offer_start_date: '',
            offer_facilities: '',
            offer_notes: '',
            rejection_feedback: '',
            rejection_recommendation: '',
            ...details
        };
        this.decisionOpen = true;
    },
    decisionHeading() {
        return {
            pending: 'Kembalikan ke antrean review',
            reviewed: 'Lolos review administrasi',
            interview: 'Atur jadwal wawancara',
            offered: 'Kirim penawaran kerja',
            accepted: 'Konfirmasi penerimaan kandidat',
            rejected: 'Sampaikan keputusan penolakan'
        }[this.decisionStatus] || 'Perbarui status lamaran';
    },
    evalData: {
        id: '',
        name: '',
        initials: '',
        avatar_url: null,
        headline: '',
        vacancy_title: '',
        status: 'pending',
        match_percentage: 0,
        match_badge: 'Cocok',
        summary_formula: '',
        short_formula: '',
        is_weighted: true,
        accessibility: { weight: 60, matched: 0, total: 0, score: 0, breakdown: [] },
        skills_matching: { weight: 40, matched: 0, total: 0, score: 0, breakdown: [] },
        resume_name: 'Unduh CV.pdf',
        resume_url: '#',
        portfolio_url: '#',
        accessibility_notes: '',
        recruitment_accommodations: [],
        profile: {
            email: '',
            phone: '',
            city: '',
            bio: '',
            skills: [],
            linkedin_url: null
        },
        experience: {
            role: '',
            period: '',
            description: '',
            skills: []
        },
        matching_features: []
    },
    openEvaluationModal(appId) {
        this.modalError = '';
        this.avatarFailed = false;
        fetch('{{ url('hrd/pelamar') }}/' + appId, {
            headers: { Accept: 'application/json' }
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error('Applicant details request failed.');
                }

                return res.json();
            })
            .then(data => {
                this.evalData = data;
                this.activeApplicantTab = 'evaluation';
                this.modalOpen = true;
            })
            .catch(() => {
                this.modalError = 'Profil kandidat tidak dapat dimuat. Silakan coba lagi.';
                this.modalOpen = true;
            });
    }
}">

    <!-- Top Heading -->
    <div>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Kelola Pelamar Kerja</h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Tinjau kandidat, evaluasi skor MatchingEngine, dan perbarui status rekrutmen.</p>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form method="GET" action="{{ route('hrd.pelamar.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">

            <!-- Search Nama Kandidat -->
            <div class="sm:col-span-5 relative">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nama kandidat</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama kandidat..."
                           class="w-full pl-10 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <!-- Posisi Lowongan -->
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Posisi lowongan</label>
                <div class="relative">
                    <select name="vacancy_id"
                            onchange="this.form.submit()"
                            class="w-full appearance-none px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="all">Semua Posisi</option>
                        @foreach($vacancies as $vac)
                            <option value="{{ $vac->id }}" {{ $vacancyId == $vac->id ? 'selected' : '' }}>
                                {{ $vac->title }}
                            </option>
                        @endforeach
                    </select>
                    <svg class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            <!-- Status Rekrutmen -->
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status rekrutmen</label>
                <div class="relative">
                    <select name="status"
                            onchange="this.form.submit()"
                            class="w-full appearance-none px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
                        <option value="all" {{ empty($status) || $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu Review</option>
                        <option value="interview" {{ $status === 'interview' ? 'selected' : '' }}>Wawancara</option>
                        <option value="offered" {{ $status === 'offered' ? 'selected' : '' }}>Tawaran Dikirim</option>
                        <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Diterima</option>
                        <option value="declined_by_candidate" {{ $status === 'declined_by_candidate' ? 'selected' : '' }}>Tawaran Ditolak Kandidat</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <svg class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            <!-- Reset Filter -->
            <div class="sm:col-span-1 pt-4 text-right">
                <a href="{{ route('hrd.pelamar.index') }}" class="text-xs font-bold text-blue-700 hover:underline block truncate">
                    Semua Posisi
                </a>
            </div>
        </form>
    </div>

    <!-- Applicants Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-10 text-center">
                            <input type="checkbox" class="rounded text-blue-700 focus:ring-blue-600 w-4 h-4">
                        </th>
                        <th class="py-3.5 px-4">Nama Kandidat & Role</th>
                        <th class="py-3.5 px-4">Posisi Dilamar</th>
                        <th class="py-3.5 px-4 text-center">Skor Matching</th>
                        <th class="py-3.5 px-4">Tanggal Lamar</th>
                        <th class="py-3.5 px-6">Status & Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($applications as $app)
                        @php
                            $candidate = $app->user;
                            $candidateName = $candidate->name ?? 'Kandidat';
                            $headline = $candidate->headline ?? 'Product Designer';
                            $clean = trim($candidateName);
                            $words = preg_split('/\s+/', $clean);
                            $initials = count($words) >= 2 ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1)) : strtoupper(substr($clean, 0, 2));

                            $statusStyle = match($app->status) {
                                'interview' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'offered' => 'bg-teal-50 text-teal-700 border-teal-200',
                                'accepted' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                'declined_by_candidate' => 'bg-slate-100 text-slate-700 border-slate-300',
                                'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'reviewed' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                            $statusText = match($app->status) {
                                'interview' => 'Wawancara',
                                'offered' => 'Tawaran Dikirim',
                                'accepted' => $app->offer_status === 'accepted' ? 'Kandidat Menerima Tawaran' : 'Diterima HR',
                                'declined_by_candidate' => 'Tawaran Ditolak Kandidat',
                                'rejected' => 'Ditolak',
                                'reviewed' => 'Lolos Review Administrasi',
                                default => 'Menunggu Review',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors" x-data="{ actionOpen: false }">
                            <!-- Checkbox -->
                            <td class="py-4 px-4 text-center">
                                <input type="checkbox" class="rounded text-blue-700 focus:ring-blue-600 w-4 h-4">
                            </td>

                            <!-- Candidate Name & Role -->
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    @if($candidate?->avatar_url)
                                        <img src="{{ $candidate->avatar_url }}"
                                             alt="{{ $candidateName }}"
                                             class="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                            {{ $initials }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <span class="font-bold text-slate-900 block truncate">{{ $candidateName }}</span>
                                        <span class="text-[11px] text-slate-400 block truncate">{{ $headline }}</span>
                                    </div>
                                </div>
                            </td>

                            <!-- Posisi Dilamar -->
                            <td class="py-4 px-4 font-semibold text-slate-800">
                                {{ $app->jobVacancy->title ?? 'UI/UX Designer' }}
                            </td>

                            <!-- Skor Matching + Rincian Transparan -->
                            <td class="py-4 px-4 text-center">
                                @php
                                    $scoreBadgeClass = $app->match_percentage >= 90
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : ($app->match_percentage >= 70
                                            ? 'bg-blue-50 text-blue-700 border-blue-200'
                                            : 'bg-amber-50 text-amber-700 border-amber-200');
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $scoreBadgeClass }}"
                                      title="{{ $app->summary_formula }}">
                                    {{ $app->match_percentage }}% Match
                                </span>
                                <span class="block text-[10px] text-slate-500 mt-1 leading-tight max-w-[200px] mx-auto">
                                    {{ $app->short_formula }}
                                </span>
                            </td>

                            <!-- Tanggal Lamar -->
                            <td class="py-4 px-4 text-slate-600 font-medium">
                                {{ $app->created_at ? $app->created_at->format('j M Y') : '5 Okt 2026' }}
                            </td>

                            <!-- Status & Tindakan -->
                            <td class="py-4 px-6">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusStyle }}">
                                            {{ $statusText }}
                                        </span>
                                        @if($app->status === 'declined_by_candidate' && $app->decline_reason)
                                            <span class="block text-[10px] text-slate-500 mt-1 max-w-[190px] truncate" title="{{ $app->decline_reason }}">
                                                Alasan: {{ $app->decline_reason }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <!-- Tombol Tinjau Pelamar -->
                                        <button type="button"
                                                @click="openEvaluationModal({{ $app->id }})"
                                                class="text-xs font-bold text-slate-700 hover:text-blue-700 transition-colors">
                                            Tinjau Pelamar
                                        </button>

                                        <!-- Dropdown Ubah Status -->
                                        <div class="relative" @click.away="actionOpen = false">
                                            <button type="button"
                                                    @click="actionOpen = !actionOpen"
                                                    class="flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-50 border border-slate-200 px-2 py-1 rounded-lg">
                                                <span>Ubah Status</span>
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>

                                            <!-- Dropdown Menu -->
                                            <div x-show="actionOpen"
                                                 x-cloak
                                                 class="absolute right-0 mt-1 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-40">
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'pending', @js($candidateName))" class="w-full text-left px-3.5 py-2 text-xs font-medium text-amber-700 hover:bg-amber-50 flex items-center gap-2">
                                                    <span>🕒</span><span>Menunggu Review</span>
                                                </button>
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'reviewed', @js($candidateName))" class="w-full text-left px-3.5 py-2 text-xs font-medium text-indigo-700 hover:bg-indigo-50 flex items-center gap-2">
                                                    <span>✓</span><span>Lolos Review Administrasi</span>
                                                </button>
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'interview', @js($candidateName), {
                                                    interview_at: @js($app->interview_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?? ''),
                                                    interview_method: @js($app->interview_method ?? 'Zoom Meeting'),
                                                    interview_link: @js($app->interview_link ?? ''),
                                                    interview_assistive_facilities: @js($app->interview_assistive_facilities ?? '')
                                                })" class="w-full text-left px-3.5 py-2 text-xs font-medium text-blue-700 hover:bg-blue-50 flex items-center gap-2">
                                                    <span>📅</span><span>Jadwalkan Wawancara</span>
                                                </button>
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'offered', @js($candidateName), {
                                                    offer_salary: @js($app->offer_salary ?? ''),
                                                    offer_benefits: @js($app->offer_benefits ?? ''),
                                                    offer_start_date: @js($app->offer_start_date?->format('Y-m-d') ?? ''),
                                                    offer_facilities: @js($app->offer_facilities ?? ''),
                                                    offer_notes: @js($app->offer_notes ?? '')
                                                })" class="w-full text-left px-3.5 py-2 text-xs font-medium text-teal-700 hover:bg-teal-50 flex items-center gap-2">
                                                    <span>📩</span><span>Kirim Tawaran Kerja</span>
                                                </button>
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'accepted', @js($candidateName))" class="w-full text-left px-3.5 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50 flex items-center gap-2">
                                                    <span>✓</span><span>Terima Kandidat</span>
                                                </button>
                                                <button type="button" @click="actionOpen = false; openDecision({{ $app->id }}, 'rejected', @js($candidateName), {
                                                    rejection_feedback: @js($app->rejection_feedback ?? ''),
                                                    rejection_recommendation: @js($app->rejection_recommendation ?? '')
                                                })" class="w-full text-left px-3.5 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 flex items-center gap-2">
                                                    <span>ⓧ</span><span>Tolak Kandidat</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-400">
                                Tidak ada data pelamar yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer Pagination -->
        <div class="p-4 bg-slate-50/60 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 font-medium">
            <div>
                Menampilkan 1–{{ $applications->count() }} dari {{ $applications->total() }} pelamar · {{ $company->company_name }}
            </div>
            <div>
                {{ $applications->links() }}
            </div>
        </div>
    </div>

    <!-- Notice Footer -->
    <div class="flex items-center gap-2 text-xs text-slate-400">
        <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>Skor MatchingEngine dihitung otomatis dari kecocokan fasilitas aksesibilitas (bobot 60%) dan keahlian/skill kandidat (bobot 40%).</span>
    </div>

    <div x-show="decisionOpen"
         x-cloak
         class="fixed inset-0 z-[60] overflow-y-auto bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4"
         @keydown.escape.window="decisionOpen = false">
        <div class="fixed inset-0" @click="decisionOpen = false"></div>
        <section class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-3xl shadow-2xl p-6 sm:p-8"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="decision-modal-title"
                 @click.stop>
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="decision-modal-title" class="text-xl font-black text-slate-900" x-text="decisionHeading()"></h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Kandidat: <span class="font-semibold text-slate-700" x-text="decisionCandidateName"></span>
                    </p>
                </div>
                <button type="button" @click="decisionOpen = false" class="rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-50" aria-label="Tutup formulir">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            @if($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <p class="font-bold">Periksa kembali data yang dimasukkan:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST"
                  :action="'{{ url('hrd/pelamar') }}/' + decisionApplicationId + '/status'"
                  class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="_form" value="status">
                <input type="hidden" name="application_id" x-model="decisionApplicationId">
                <input type="hidden" name="status" x-model="decisionStatus">

                <div x-show="decisionStatus === 'interview'" class="space-y-4">
                    <p class="rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-900">
                        Isi waktu dan tautan meeting yang benar. Informasi ini akan dikirim ke kandidat dan tampil di riwayat lamarannya.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="block text-sm font-semibold text-slate-700">
                            Tanggal & waktu wawancara (WIB)
                            <input type="datetime-local" name="interview_at" x-model="decisionForm.interview_at" required :disabled="decisionStatus !== 'interview'" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">
                            Platform / metode online
                            <input type="text" name="interview_method" x-model="decisionForm.interview_method" required :disabled="decisionStatus !== 'interview'" maxlength="255" placeholder="Contoh: Zoom Meeting" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </label>
                    </div>
                    <label class="block text-sm font-semibold text-slate-700">
                        Tautan meeting
                        <input type="url" name="interview_link" x-model="decisionForm.interview_link" required :disabled="decisionStatus !== 'interview'" maxlength="255" placeholder="https://zoom.us/j/..." class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Fasilitas asistif / akomodasi yang disiapkan
                        <textarea name="interview_assistive_facilities" x-model="decisionForm.interview_assistive_facilities" :disabled="decisionStatus !== 'interview'" maxlength="2000" rows="2" placeholder="Contoh: subtitle otomatis atau penerjemah BISINDO" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                    </label>
                </div>

                <div x-show="decisionStatus === 'offered'" class="space-y-4">
                    <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        Lengkapi isi penawaran sebelum mengirimkannya. Kandidat dapat melihat detail dan merespons tawaran ini dari akunnya.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="block text-sm font-semibold text-slate-700">
                            Gaji / kompensasi
                            <input type="text" name="offer_salary" x-model="decisionForm.offer_salary" required :disabled="decisionStatus !== 'offered'" maxlength="255" placeholder="Contoh: Rp 8.000.000 bruto / bulan" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">
                            Tanggal mulai kerja
                            <input type="date" name="offer_start_date" x-model="decisionForm.offer_start_date" required :disabled="decisionStatus !== 'offered'" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </label>
                    </div>
                    <label class="block text-sm font-semibold text-slate-700">
                        Tunjangan / benefit
                        <textarea name="offer_benefits" x-model="decisionForm.offer_benefits" :disabled="decisionStatus !== 'offered'" maxlength="3000" rows="2" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Fasilitas dan akomodasi kerja
                        <textarea name="offer_facilities" x-model="decisionForm.offer_facilities" :disabled="decisionStatus !== 'offered'" maxlength="3000" rows="2" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Catatan tambahan
                        <textarea name="offer_notes" x-model="decisionForm.offer_notes" :disabled="decisionStatus !== 'offered'" maxlength="3000" rows="2" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                    </label>
                </div>

                <div x-show="decisionStatus === 'rejected'" class="space-y-4">
                    <p class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        Sampaikan keputusan secara jelas dan profesional. Catatan ini akan terlihat oleh kandidat.
                    </p>
                    <label class="block text-sm font-semibold text-slate-700">
                        Alasan / umpan balik penolakan
                        <textarea name="rejection_feedback" x-model="decisionForm.rejection_feedback" required :disabled="decisionStatus !== 'rejected'" maxlength="3000" rows="4" placeholder="Jelaskan keputusan dengan sopan dan spesifik." class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-100"></textarea>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Saran pengembangan (opsional)
                        <textarea name="rejection_recommendation" x-model="decisionForm.rejection_recommendation" :disabled="decisionStatus !== 'rejected'" maxlength="3000" rows="3" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-100"></textarea>
                    </label>
                </div>

                <div x-show="decisionStatus === 'accepted'" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                    Kandidat akan ditandai diterima dan menerima notifikasi hasil seleksi. Pastikan keputusan ini sudah dikonfirmasi.
                </div>
                <div x-show="decisionStatus === 'pending' || decisionStatus === 'reviewed'" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                    Status kandidat akan diperbarui dan notifikasi perubahan akan dikirim kepada kandidat.
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="decisionOpen = false" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="rounded-xl bg-[#193a7c] px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900">
                        <span x-text="decisionStatus === 'interview' ? 'Simpan & Kirim Jadwal' : (decisionStatus === 'offered' ? 'Kirim Penawaran' : (decisionStatus === 'rejected' ? 'Kirim Keputusan' : 'Konfirmasi & Simpan'))"></span>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════════
        MODAL EVALUASI KANDIDAT & MATCHINGENGINE (Screenshot 4 - Detail)
    ══════════════════════════════════════════════════════════════════════════ -->
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="modalOpen = false"
             class="bg-white rounded-3xl max-w-4xl w-full max-h-[90vh] overflow-y-auto p-6 sm:p-7 shadow-2xl border border-slate-100 relative">

            <!-- Close [x] -->
            <button @click="modalOpen = false" class="absolute top-6 right-6 text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <!-- Header Modal -->
            <div>
                <h3 class="text-lg font-black text-slate-900 tracking-tight">Profil Kandidat & Evaluasi</h3>
                <p class="text-xs text-slate-500 mt-0.5">Lihat profil, berkas lamaran, dan kecocokan kandidat.</p>
            </div>

            <div x-show="modalError"
                 x-cloak
                 class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-800"
                 role="alert"
                 x-text="modalError"></div>

            <!-- Candidate Identity Card with CV & Portfolio -->
            <div x-show="!modalError" class="mt-4 p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <template x-if="evalData.avatar_url && !avatarFailed">
                        <img :src="evalData.avatar_url"
                             :alt="evalData.name"
                             x-on:error="avatarFailed = true"
                             class="w-11 h-11 rounded-full object-cover border border-slate-200 flex-shrink-0">
                    </template>
                    <template x-if="!evalData.avatar_url || avatarFailed">
                        <div class="w-11 h-11 rounded-full bg-blue-100 text-blue-800 font-black text-sm flex items-center justify-center flex-shrink-0"
                             x-text="evalData.initials">
                        </div>
                    </template>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900" x-text="evalData.name"></h4>
                        <p class="text-xs text-slate-500" x-text="evalData.headline"></p>
                        <span class="text-[11px] text-blue-700 font-semibold block mt-0.5">
                            Posisi dilamar: <span x-text="evalData.vacancy_title"></span>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a x-show="evalData.portfolio_url && evalData.portfolio_url !== '#'"
                       :href="evalData.portfolio_url"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition-colors">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        <span>Lihat Portofolio</span>
                    </a>
                </div>
            </div>

            <div x-show="!modalError" class="mt-5">
                <div class="flex gap-2 border-b border-slate-200" role="tablist" aria-label="Detail kandidat">
                    <button type="button"
                            role="tab"
                            :aria-selected="activeApplicantTab === 'profile'"
                            @click="activeApplicantTab = 'profile'"
                            :class="activeApplicantTab === 'profile' ? 'border-blue-700 text-blue-800' : 'border-transparent text-slate-500 hover:text-slate-800'"
                            class="border-b-2 px-4 py-2.5 text-xs font-bold transition-colors">
                        Profil Kandidat
                    </button>
                    <button type="button"
                            role="tab"
                            :aria-selected="activeApplicantTab === 'evaluation'"
                            @click="activeApplicantTab = 'evaluation'"
                            :class="activeApplicantTab === 'evaluation' ? 'border-blue-700 text-blue-800' : 'border-transparent text-slate-500 hover:text-slate-800'"
                            class="border-b-2 px-4 py-2.5 text-xs font-bold transition-colors">
                        Evaluasi & Matching
                    </button>
                </div>

                <section x-show="activeApplicantTab === 'profile'" role="tabpanel" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4">
                    <div class="space-y-4">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Informasi Profil</h4>
                            <dl class="mt-3 space-y-3 text-xs">
                                <div>
                                    <dt class="font-semibold text-slate-500">Email</dt>
                                    <dd class="mt-0.5 break-all text-slate-800" x-text="evalData.profile?.email || 'Belum diisi'"></dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Telepon</dt>
                                    <dd class="mt-0.5 text-slate-800" x-text="evalData.profile?.phone || 'Belum diisi'"></dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-500">Domisili</dt>
                                    <dd class="mt-0.5 text-slate-800" x-text="evalData.profile?.city || 'Belum diisi'"></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Keahlian</h4>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <template x-for="skill in evalData.profile?.skills ?? []" :key="skill">
                                    <span class="rounded-lg border border-blue-100 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-800" x-text="skill"></span>
                                </template>
                                <template x-if="(evalData.profile?.skills ?? []).length === 0">
                                    <span class="text-xs italic text-slate-400">Kandidat belum menambahkan keahlian.</span>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Tentang Kandidat</h4>
                            <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-600"
                               x-text="evalData.profile?.bio || 'Kandidat belum menambahkan bio profil.'"></p>
                            <template x-if="evalData.profile?.linkedin_url">
                                <a :href="evalData.profile.linkedin_url"
                                   target="_blank"
                                   rel="noopener"
                                   class="mt-3 inline-flex text-xs font-semibold text-blue-700 hover:underline">
                                    Buka LinkedIn
                                </a>
                            </template>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Berkas yang Dikirim</h4>
                            <p class="mt-2 break-all text-xs text-slate-600" x-text="evalData.resume_name"></p>
                            <div x-show="evalData.resume_url !== '#'" class="mt-3 flex flex-wrap gap-2">
                                <a :href="evalData.resume_url"
                                   target="_blank"
                                   rel="noopener"
                                   class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Pratinjau Berkas
                                </a>
                                <a :href="evalData.resume_url"
                                   download
                                   class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Unduh Berkas
                                </a>
                            </div>
                            <p x-show="evalData.resume_url === '#'" class="mt-2 text-xs text-slate-500">
                                Berkas lamaran tidak tersedia.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Catatan Aksesibilitas untuk Lamaran Ini</h4>
                            <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-600" x-text="evalData.accessibility_notes || 'Tidak ada catatan khusus.'"></p>
                        </div>

                        <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4 shadow-sm">
                            <h4 class="text-xs font-bold text-slate-800">Akomodasi Proses Rekrutmen yang Diminta</h4>
                            <ul x-show="evalData.recruitment_accommodations?.length" class="mt-2 space-y-1.5">
                                <template x-for="accommodation in evalData.recruitment_accommodations ?? []" :key="accommodation">
                                    <li class="text-xs leading-relaxed text-slate-700" x-text="accommodation"></li>
                                </template>
                            </ul>
                            <p x-show="!evalData.recruitment_accommodations?.length" class="mt-2 text-xs text-slate-500">
                                Kandidat tidak mencantumkan akomodasi khusus untuk proses rekrutmen.
                            </p>
                        </div>
                    </div>
                </section>

                <section x-show="activeApplicantTab === 'evaluation'" role="tabpanel" class="pt-4">
                    <!-- MatchingEngine details -->
                <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold text-slate-800">MatchingEngine</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100" x-text="evalData.match_badge"></span>
                        </div>

                        <!-- Circular Gauge -->
                        <div class="flex flex-col items-center justify-center py-2">
                            <div class="w-24 h-24 rounded-full border-4 flex flex-col items-center justify-center text-center shadow-inner"
                                 :class="evalData.match_percentage >= 90 ? 'border-emerald-500' : (evalData.match_percentage >= 70 ? 'border-blue-600' : 'border-amber-500')">
                                <span class="text-xl font-black text-slate-900 leading-tight" x-text="evalData.match_percentage + '%'"></span>
                                <span class="text-[9px] font-bold uppercase"
                                      :class="evalData.match_percentage >= 90 ? 'text-emerald-600' : (evalData.match_percentage >= 70 ? 'text-blue-600' : 'text-amber-600')">Match</span>
                            </div>
                            <div class="mt-3 w-full p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-700 font-medium text-center leading-snug">
                                <span class="font-bold text-slate-900" x-text="evalData.match_percentage + '% Match'"></span>
                                <span> — Rincian: </span>
                                <span x-text="evalData.summary_formula"></span>
                            </div>
                        </div>

                        <!-- Breakdown 1: Fasilitas Aksesibilitas (Bobot 60%) -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-800">
                                <span x-text="'Fasilitas Aksesibilitas (Bobot ' + (evalData.accessibility?.weight ?? 60) + '%)'"></span>
                                <span class="text-blue-700" x-text="(evalData.accessibility?.matched ?? 0) + '/' + (evalData.accessibility?.total ?? 0) + ' (' + (evalData.accessibility?.score ?? 0) + '%)'"></span>
                            </div>
                            <div class="space-y-1">
                                <template x-for="feat in evalData.accessibility?.breakdown ?? []" :key="feat.feature">
                                    <div class="flex items-center justify-between gap-2 text-[11px] px-2 py-1 rounded-lg"
                                         :class="feat.is_available ? 'bg-emerald-50/70 text-slate-800' : 'bg-amber-50/70 text-slate-700'">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span x-show="feat.is_available" class="text-emerald-600 font-bold">✓</span>
                                            <span x-show="!feat.is_available" class="text-amber-600 font-bold">!</span>
                                            <span class="font-medium truncate" x-text="feat.feature"></span>
                                        </div>
                                        <span class="text-[10px] font-semibold flex-shrink-0"
                                              :class="feat.is_available ? 'text-emerald-700' : 'text-amber-700'"
                                              x-text="feat.status"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Breakdown 2: Kecocokan Skill (Bobot 40%) -->
                        <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5" x-show="evalData.is_weighted">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-800">
                                <span>Kecocokan Skill Tag (Bobot 40%)</span>
                                <span class="text-blue-700" x-text="(evalData.skills_matching?.matched ?? 0) + '/' + (evalData.skills_matching?.total ?? 0) + ' (' + (evalData.skills_matching?.score ?? 0) + '%)'"></span>
                            </div>
                            <div class="space-y-1">
                                <template x-for="sk in evalData.skills_matching?.breakdown ?? []" :key="sk.skill">
                                    <div class="flex items-center justify-between gap-2 text-[11px] px-2 py-1 rounded-lg"
                                         :class="sk.is_matched ? 'bg-emerald-50/70 text-slate-800' : 'bg-rose-50/60 text-slate-700'">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span x-show="sk.is_matched" class="text-emerald-600 font-bold">✓</span>
                                            <span x-show="!sk.is_matched" class="text-rose-500 font-bold">✕</span>
                                            <span class="font-medium truncate" x-text="sk.skill"></span>
                                        </div>
                                        <span class="text-[10px] font-semibold flex-shrink-0"
                                              :class="sk.is_matched ? 'text-emerald-700' : 'text-rose-700'"
                                              x-text="sk.status"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <span class="text-[10px] text-slate-400 block">
                        Rincian dihitung real-time berdasarkan kebutuhan aksesibilitas & skill profil kandidat terhadap lowongan.
                    </span>
                </div>
                </section>
            </div>

            <div x-show="!modalError" class="mt-6 pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-500">Pilih tindakan untuk melanjutkan proses kandidat.</p>
                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <button type="button"
                            @click="modalOpen = false"
                            class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Tutup
                    </button>
                    <button type="button"
                            @click="modalOpen = false; openDecision(evalData.id, 'reviewed', evalData.name)"
                            class="px-5 py-2 bg-[#193a7c] hover:bg-[#132e63] text-white rounded-xl text-xs font-bold shadow-sm">
                        Tandai Lolos Review
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

