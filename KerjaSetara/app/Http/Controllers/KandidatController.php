<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanyProfile;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Notification;
use App\Models\SavedJob;
use App\Models\User;
use App\Models\UserAccessibilityPreference;
use App\Services\CandidateDocumentService;
use App\Services\MatchingService;
use Database\Seeders\JobApplicationSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KandidatController extends Controller
{
    /**
     * Display Candidate Homepage (/kandidat/home)
     */
    public function index(Request $request)
    {
        $search = $request->query('q') ?? $request->query('search');
        $location = $request->query('location');
        $category = $request->query('category');
        $jobType = $request->query('job_type');
        $tag = $request->query('tag');
        $sort = $request->query('sort', 'match');

        $query = JobVacancy::with(['company', 'facilities'])->active();

        // Keyword search
        if (! empty($search)) {
            $query->search($search);
        }

        // Location filter
        if (! empty($location) && $location !== 'all') {
            $query->where('location', 'LIKE', "%{$location}%");
        }

        // Accessibility Category filter
        if (! empty($category) && $category !== 'all') {
            $query->byCategory($category);
        }

        // Specific accessibility facility tag
        if (! empty($tag) && $tag !== 'all') {
            $query->byAccessibility($tag);
        }

        // Job type filter
        if (! empty($jobType) && $jobType !== 'all') {
            $query->where('job_type', $jobType);
        }

        // Authenticated user (null for guest)
        $user = Auth::user();
        $user?->loadMissing('accessibilityPreference');
        $matchingService = app(MatchingService::class);

        // Retrieve filtered vacancies
        $allVacancies = $query->get();

        // Calculate transparent MatchingEngine score & breakdown for each vacancy
        $allVacancies->each(function (JobVacancy $job) use ($user, $category, $matchingService) {
            $matchingData = $matchingService->calculateMatchPercentage(
                $user,
                $job,
                $category && $category !== 'all' ? $category : null
            );
            $job->match_score = $matchingData['percentage'];
            $job->matching_data = $matchingData;
        });

        // Sort vacancies: default 'match' (highest score first)
        if ($sort === 'latest' || $sort === 'terbaru') {
            $sorted = $allVacancies->sortByDesc('created_at')->values();
        } elseif ($sort === 'salary' || $sort === 'gaji') {
            $sorted = $allVacancies->sortByDesc('salary_max')->values();
        } else {
            // Default: sort by match_score descending, then latest
            $sorted = $allVacancies->sort(function ($a, $b) {
                if ($a->match_score === $b->match_score) {
                    return $b->id <=> $a->id;
                }

                return $b->match_score <=> $a->match_score;
            })->values();
        }

        // Paginate results (9 cards per page for balanced 3-column grid)
        $perPage = 9;
        $currentPage = Paginator::resolveCurrentPage() ?: 1;
        $currentItems = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $vacancies = new LengthAwarePaginator(
            $currentItems,
            $sorted->count(),
            $perPage,
            $currentPage,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        // Verified inclusive partner companies for gallery
        $partnerCompanies = CompanyProfile::where('is_inclusive_certified', true)
            ->withCount('activeVacancies')
            ->take(8)
            ->get();

        // Locations list for filter dropdown
        $availableLocations = [
            'Jakarta Selatan',
            'Jakarta Pusat',
            'Jakarta Barat',
            'Tangerang',
            'Remote',
        ];

        // Accessibility quick filter presets
        $filterPresets = [
            [
                'id' => 'all',
                'label' => 'Semua Lowongan',
                'icon' => 'sparkles',
                'category' => null,
            ],
            [
                'id' => 'kursi_roda',
                'label' => 'Akses Kursi Roda',
                'icon' => 'wheelchair',
                'category' => 'fisik',
                'tag' => 'ramp',
            ],
            [
                'id' => 'tunarungu',
                'label' => 'Ramah Tunarungu',
                'icon' => 'hands',
                'category' => 'komunikasi',
                'tag' => 'sign_language',
            ],
            [
                'id' => 'pembaca_layar',
                'label' => 'Dukungan Pembaca Layar',
                'icon' => 'screen-reader',
                'category' => 'digital',
                'tag' => 'screen_reader',
            ],
            [
                'id' => 'neurodiverse',
                'label' => 'Kebutuhan Neurodiverse',
                'icon' => 'sun',
                'category' => 'neurodiverse',
                'tag' => 'ruang_tenang',
            ],
        ];

        // Saved jobs ID array for current authenticated user
        $savedJobIds = Auth::check()
            ? Auth::user()->savedJobs()->pluck('job_vacancy_id')->toArray()
            : [];

        // Application IDs array for current authenticated user
        $appliedJobIds = Auth::check()
            ? Auth::user()->applications()->pluck('job_vacancy_id')->toArray()
            : [];

        // Dynamic counts for quick filter badges
        $categoryCounts = [
            'all' => JobVacancy::active()->count(),
            'fisik' => JobVacancy::active()->byCategory('fisik')->count(),
            'komunikasi' => JobVacancy::active()->byCategory('komunikasi')->count(),
            'digital' => JobVacancy::active()->byCategory('digital')->count(),
            'neurodiverse' => JobVacancy::active()->byCategory('neurodiverse')->count(),
        ];

        return view('kandidat.home', compact(
            'vacancies',
            'partnerCompanies',
            'availableLocations',
            'filterPresets',
            'search',
            'location',
            'category',
            'tag',
            'jobType',
            'savedJobIds',
            'appliedJobIds',
            'categoryCounts',
            'sort'
        ));
    }

    /**
     * Display vacancies saved by the authenticated candidate.
     */
    public function savedJobs(): View
    {
        $savedJobs = Auth::user()
            ->savedJobs()
            ->with(['jobVacancy.company'])
            ->latest()
            ->paginate(9);

        return view('kandidat.saved-jobs', compact('savedJobs'));
    }

    /**
     * Display Job Vacancy Detail (/kandidat/lowongan/{id})
     */
    public function show(
        $id,
        Request $request,
        MatchingService $matchingService,
        CandidateDocumentService $documentService
    ) {
        return app(JobController::class)->show($id, $request, $matchingService, $documentService);
    }

    /**
     * Handle Job Application Submission (POST /kandidat/lowongan/{id}/lamar)
     */
    public function apply(Request $request, $id, CandidateDocumentService $documentService)
    {
        $vacancy = JobVacancy::with('company.user')->findOrFail($id);

        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk ke akun kandidat Anda terlebih dahulu untuk mengirim lamaran.');
        }

        $user = Auth::user();

        if (! JobVacancy::active()->whereKey($vacancy->id)->exists()) {
            return redirect()->back()
                ->with('error', 'Lowongan ini belum aktif atau masa penerimaannya telah berakhir.');
        }

        // Check if already applied
        if ($user->hasAppliedTo($vacancy->id)) {
            return redirect()->back()
                ->with('error', 'Anda telah mengirimkan lamaran untuk lowongan ini sebelumnya.');
        }

        $candidateDocuments = $documentService->documentsFor($user);
        $validated = $request->validate([
            'resume_document_path' => ['required', 'string', Rule::in(array_column($candidateDocuments, 'path'))],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'accessibility_notes' => ['nullable', 'string', 'max:1500'],
            'consent_agreement' => ['required', 'accepted'],
        ], [
            'resume_document_path.required' => 'Pilih dokumen CV atau portofolio yang ingin Anda kirim.',
            'resume_document_path.in' => 'Dokumen yang dipilih tidak tersedia di profil Anda.',
            'portfolio_url.url' => 'Format tautan portofolio harus berupa URL yang valid (misal: https://...).',
            'consent_agreement.accepted' => 'Anda harus menyetujui pernyataan persetujuan pembagian data aksesibilitas.',
        ]);

        $application = DB::transaction(function () use ($user, $vacancy, $validated, $documentService): JobApplication {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $currentDocuments = $documentService->documentsFor($lockedUser);
            $selectedDocument = collect($currentDocuments)->firstWhere('path', $validated['resume_document_path']);

            if ($selectedDocument === null) {
                throw ValidationException::withMessages([
                    'resume_document_path' => 'Dokumen yang dipilih tidak lagi tersedia di profil Anda.',
                ]);
            }

            return JobApplication::create([
                'user_id' => $lockedUser->id,
                'job_vacancy_id' => $vacancy->id,
                'resume_name' => $selectedDocument['name'],
                'resume_document_path' => $selectedDocument['path'],
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'accessibility_notes' => $validated['accessibility_notes'] ?? null,
                'consent_agreement' => true,
                'status' => 'pending',
            ]);
        });

        // Notify HRD owner about the new candidate application
        $hrdOwner = $vacancy->company?->user;
        if ($hrdOwner) {
            Notification::create([
                'user_id' => $hrdOwner->id,
                'type' => 'application_submitted',
                'title' => "Pelamar Baru: {$user->name}",
                'message' => "{$user->name} melamar untuk posisi {$vacancy->title}.",
                'link' => route('hrd.pelamar.index', ['vacancy_id' => $vacancy->id]),
                'data' => [
                    'application_id' => $application->id,
                    'job_vacancy_id' => $vacancy->id,
                    'candidate_id' => $user->id,
                ],
                'is_read' => false,
            ]);
        }

        ActivityLog::log(
            'create',
            "Melamar posisi {$vacancy->title} di ".($vacancy->company->company_name ?? 'perusahaan mitra').'.',
            [
                'level' => 'info',
                'result' => 'Berhasil',
                'target_type' => 'job_application',
                'target_id' => $application->id,
                'user' => $user,
            ]
        );

        return redirect()->back()
            ->with('success', '🎉 Lamaran Anda berhasil terkirim! Tim rekrutmen '.($vacancy->company->company_name ?? 'perusahaan').' akan meninjau profil dan kebutuhan aksesibilitas Anda.');
    }

    /**
     * Handle Bookmark / Save Toggle (POST /kandidat/lowongan/{id}/bookmark)
     */
    public function toggleBookmark(Request $request, $id)
    {
        $vacancy = JobVacancy::findOrFail($id);

        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'unauthenticated', 'message' => 'Silakan masuk untuk menyimpan lowongan.'], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan masuk untuk menyimpan lowongan.');
        }

        $user = Auth::user();
        $saved = SavedJob::where('user_id', $user->id)
            ->where('job_vacancy_id', $vacancy->id)
            ->first();

        if ($saved) {
            $saved->delete();
            $isSaved = false;
            $message = 'Lowongan berhasil dihapus dari daftar simpan.';
        } else {
            SavedJob::create([
                'user_id' => $user->id,
                'job_vacancy_id' => $vacancy->id,
            ]);
            $isSaved = true;
            $message = 'Lowongan berhasil disimpan ke daftar bookmark Anda.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'is_saved' => $isSaved,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Display Candidate Applications History (/kandidat/lamaran)
     */
    public function applications(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk melihat riwayat lamaran Anda.');
        }

        $user = Auth::user();

        // Pastikan lamaran sampel tersedia jika kandidat belum memiliki data
        $this->ensureSampleApplicationsExist($user);

        // Hitung total status untuk tab filter
        $allApps = $user->applications()->get();
        $statusCounts = [
            'all' => $allApps->count(),
            'pending' => $allApps->filter(fn ($a) => in_array($a->status, ['pending', 'reviewed', 'shortlisted']))->count(),
            'interview' => $allApps->where('status', 'interview')->count(),
            'accepted' => $allApps->filter(fn ($a) => in_array($a->status, ['offered', 'accepted']))->count(),
            'rejected' => $allApps->filter(fn ($a) => in_array($a->status, ['rejected', 'cancelled', 'declined_by_candidate']))->count(),
        ];

        // Filter query
        $activeStatus = $request->query('status', 'all');
        $query = $user->applications()->with(['jobVacancy.company']);

        if ($activeStatus === 'pending') {
            $query->whereIn('status', ['pending', 'reviewed', 'shortlisted']);
        } elseif ($activeStatus === 'interview') {
            $query->where('status', 'interview');
        } elseif ($activeStatus === 'accepted') {
            $query->whereIn('status', ['offered', 'accepted']);
        } elseif ($activeStatus === 'rejected') {
            $query->whereIn('status', ['rejected', 'cancelled', 'declined_by_candidate']);
        }

        // Urutkan sesuai tahapan seleksi seperti pada mockup
        $applications = $query->orderByRaw("
            CASE 
                WHEN status = 'interview' THEN 1
                WHEN status = 'pending' THEN 2
                WHEN status = 'reviewed' THEN 3
                WHEN status = 'offered' THEN 4
                WHEN status = 'accepted' THEN 5
                WHEN status = 'declined_by_candidate' THEN 6
                WHEN status = 'rejected' THEN 7
                ELSE 8
            END ASC
        ")->latest()->paginate(10)->withQueryString();

        return view('kandidat.riwayat', compact('applications', 'statusCounts', 'activeStatus', 'user'));
    }

    /**
     * Membatalkan lamaran pekerjaan (POST /kandidat/lamaran/{id}/batal)
     */
    public function cancelApplication(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $application = JobApplication::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $positionTitle = $application->jobVacancy->title ?? 'Pekerjaan';
        $companyName = $application->jobVacancy->company->company_name ?? 'Perusahaan';

        $application->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $request->input('reason', 'Dibatalkan oleh kandidat.'),
        ]);

        return redirect()->route('kandidat.lamaran')
            ->with('success', "Lamaran untuk posisi {$positionTitle} di {$companyName} berhasil dibatalkan.");
    }

    /**
     * Menerima penawaran kerja (POST /kandidat/lamaran/{id}/accept)
     */
    public function acceptOffer(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $application = JobApplication::with(['jobVacancy.company'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $positionTitle = $application->jobVacancy->title ?? 'Pekerjaan';
        $companyName = $application->jobVacancy->company->company_name ?? 'Perusahaan';

        $application->update([
            'offer_status' => 'accepted',
            'status' => 'accepted',
            'responded_at' => now(),
        ]);

        // Notify HRD owner if available
        $hrdUserId = $application->jobVacancy?->company?->user_id;
        if ($hrdUserId) {
            Notification::create([
                'user_id' => $hrdUserId,
                'type' => 'offer_accepted',
                'title' => 'Kandidat Menerima Tawaran Kerja',
                'message' => (Auth::user()->full_name ?? Auth::user()->name)." telah menyetujui penawaran kerja untuk posisi {$positionTitle}. Siap untuk proses onboarding.",
                'link' => route('hrd.pelamar.index'),
                'data' => [
                    'application_id' => $application->id,
                    'status' => 'accepted',
                ],
                'is_read' => false,
            ]);
        }

        return redirect()->route('kandidat.lamaran')
            ->with('success', "Selamat! Anda telah resmi menyetujui penawaran kerja {$positionTitle} di {$companyName}. Surat Keputusan (SK) Anda kini tersedia.");
    }

    /**
     * Menolak penawaran kerja (POST /kandidat/lamaran/{id}/decline)
     */
    public function rejectOffer(Request $request, $id)
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $validated = $request->validate([
            'decline_reason' => ['nullable', 'string', 'max:1000'],
            'custom_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $application = JobApplication::with(['jobVacancy.company'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $reason = trim((string) ($validated['decline_reason'] ?? ''));
        if ($reason === 'Lainnya' && ! empty($validated['custom_reason'])) {
            $reason = trim((string) $validated['custom_reason']);
        }
        if ($reason === '') {
            $reason = 'Kandidat memilih untuk menolak penawaran kerja.';
        }

        $positionTitle = $application->jobVacancy->title ?? 'Pekerjaan';
        $companyName = $application->jobVacancy->company->company_name ?? 'Perusahaan';

        $application->update([
            'status' => 'declined_by_candidate',
            'offer_status' => 'declined',
            'decline_reason' => $reason,
            'responded_at' => now(),
        ]);

        // Notify HRD owner if available
        $hrdUserId = $application->jobVacancy?->company?->user_id;
        if ($hrdUserId) {
            Notification::create([
                'user_id' => $hrdUserId,
                'type' => 'offer_declined',
                'title' => 'Tawaran Ditolak Kandidat',
                'message' => (Auth::user()->full_name ?? Auth::user()->name)." menolak penawaran kerja untuk posisi {$positionTitle}. Alasan: {$reason}",
                'link' => route('hrd.pelamar.index'),
                'data' => [
                    'application_id' => $application->id,
                    'status' => 'declined_by_candidate',
                    'decline_reason' => $reason,
                ],
                'is_read' => false,
            ]);
        }

        return redirect()->route('kandidat.lamaran')
            ->with('success', "Konfirmasi penolakan tawaran untuk posisi {$positionTitle} di {$companyName} telah dikirimkan ke tim HRD.");
    }

    /**
     * Halaman Profil & Preferensi Aksesibilitas Kandidat (GET /kandidat/profil)
     */
    public function profil(Request $request, CandidateDocumentService $documentService)
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses profil.');
        }

        $user->loadMissing('accessibilityPreference');
        $resumePath = $user->resume_file;
        $hasResume = is_string($resumePath)
            && str_starts_with($resumePath, 'resumes/')
            && Storage::disk('public')->exists($resumePath);

        $hasApplicationsWithoutDocumentSnapshot = $user->applications()
            ->whereNull('resume_document_path')
            ->exists();
        $documents = collect($documentService->documentsFor($user))
            ->map(function (array $document) use ($user, $hasApplicationsWithoutDocumentSnapshot): array {
                $document['is_used'] = JobApplication::where('user_id', $user->id)
                    ->where('resume_document_path', $document['path'])
                    ->exists()
                    || (
                        $document['path'] === $user->resume_file
                        && $hasApplicationsWithoutDocumentSnapshot
                    );

                return $document;
            });

        $availableRecruitmentAccommodations = UserAccessibilityPreference::recruitmentAccommodationOptions();

        return view('kandidat.profil', compact(
            'user',
            'hasResume',
            'documents',
            'availableRecruitmentAccommodations'
        ));
    }

    public function previewCv(): StreamedResponse
    {
        $resumePath = $this->getCandidateResumePath();

        return Storage::disk('public')->response($resumePath, basename($resumePath), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadCv(): StreamedResponse
    {
        $resumePath = $this->getCandidateResumePath();

        return Storage::disk('public')->download($resumePath, basename($resumePath), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Simpan perubahan profil & preferensi kandidat (POST /kandidat/profil)
     */
    public function updateProfil(Request $request, CandidateDocumentService $documentService)
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk memperbarui profil.');
        }

        $section = $request->input('_section', 'personal');

        // TAB 2: PREFERENSI AKSESIBILITAS
        if ($section === 'preferensi' || $section === 'accessibility') {
            $validated = $request->validate([
                'accessibility_preferences' => 'nullable|array',
                'accessibility_preferences.*' => 'string',
                'recruitment_accommodations' => ['nullable', 'array'],
                'recruitment_accommodations.*' => [
                    'string',
                    Rule::in(array_keys(UserAccessibilityPreference::recruitmentAccommodationOptions())),
                ],
                'accessibility_notes' => 'nullable|string|max:1000',
            ]);

            $prefs = $validated['accessibility_preferences'] ?? [];
            $prefModel = $user->accessibilityPreference ?? new UserAccessibilityPreference(['user_id' => $user->id]);

            // Map standard keys to boolean flags
            $prefModel->wheelchair_access = in_array('kursi_roda', $prefs) || in_array('wheelchair_access', $prefs) || in_array('ramp', $prefs);
            $prefModel->sign_language = in_array('bisindo', $prefs) || in_array('sign_language', $prefs);
            $prefModel->screen_reader = in_array('screen_reader', $prefs);
            $prefModel->quiet_room = in_array('quiet_room', $prefs) || in_array('ruang_tenang', $prefs);
            $prefModel->accessible_restroom = in_array('toilet_disabilitas', $prefs) || in_array('accessible_restroom', $prefs);
            $prefModel->flexible_hours = in_array('jam_fleksibel', $prefs) || in_array('flexible_hours', $prefs);
            $prefModel->adjustable_desk = in_array('meja_adjustable', $prefs) || in_array('adjustable_desk', $prefs);
            $prefModel->accessible_parking = in_array('parkir_disabilitas', $prefs) || in_array('accessible_parking', $prefs);
            $prefModel->braille = in_array('braille', $prefs, true);
            $prefModel->high_contrast = in_array('high_contrast', $prefs, true);
            $prefModel->additional_preferences = $prefs;
            $prefModel->recruitment_accommodations = $validated['recruitment_accommodations'] ?? [];
            $prefModel->notes = $validated['accessibility_notes'] ?? null;
            $prefModel->save();

            return redirect()->route('kandidat.profil', ['tab' => 'accessibility'])
                ->with('success', 'Preferensi aksesibilitas berhasil diperbarui!');
        }

        // TAB 3: CV & PORTOFOLIO
        if ($section === 'cv') {
            $existingDocuments = $documentService->documentsFor($user);
            $existingPaths = array_column($existingDocuments, 'path');
            $validated = $request->validate([
                'portfolio_url' => ['nullable', 'url', 'max:255'],
                'linkedin_url' => ['nullable', 'url', 'max:255'],
                'cv_file' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120'],
                'documents' => ['nullable', 'array', 'max:3'],
                'documents.*.type' => ['required', 'in:cv,portfolio'],
                'documents.*.file' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120'],
                'remove_documents' => ['nullable', 'array', 'max:3'],
                'remove_documents.*' => ['required', 'string', Rule::in($existingPaths)],
            ], [
                'portfolio_url.url' => 'Tautan portofolio harus berupa URL yang valid.',
                'linkedin_url.url' => 'Tautan LinkedIn harus berupa URL yang valid.',
                'cv_file.mimes' => 'CV harus berupa dokumen PDF.',
                'cv_file.extensions' => 'Ekstensi berkas CV harus .pdf.',
                'cv_file.max' => 'Ukuran CV maksimal 5 MB.',
                'documents.*.type.required' => 'Pilih jenis setiap dokumen.',
                'documents.*.file.required' => 'Pilih file untuk setiap dokumen baru.',
                'documents.*.file.mimes' => 'Dokumen harus berupa PDF.',
                'documents.*.file.extensions' => 'Ekstensi dokumen harus .pdf.',
                'documents.*.file.max' => 'Ukuran setiap dokumen maksimal 5 MB.',
            ]);

            $removePaths = array_values(array_unique($validated['remove_documents'] ?? []));
            $uploadedDocuments = $validated['documents'] ?? [];
            if ($request->hasFile('cv_file')) {
                $uploadedDocuments[] = [
                    'type' => 'cv',
                    'file' => $request->file('cv_file'),
                ];
            }

            DB::transaction(function () use ($user, $validated, $removePaths, $uploadedDocuments, $documentService): void {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $lockedDocuments = $documentService->documentsFor($lockedUser);
                $lockedPaths = array_column($lockedDocuments, 'path');

                if (array_diff($removePaths, $lockedPaths) !== []) {
                    throw ValidationException::withMessages([
                        'remove_documents' => 'Dokumen yang akan dihapus sudah berubah. Muat ulang halaman dan coba lagi.',
                    ]);
                }

                $remainingDocuments = array_values(array_filter(
                    $lockedDocuments,
                    fn (array $document): bool => ! in_array($document['path'], $removePaths, true)
                ));

                if (count($remainingDocuments) + count($uploadedDocuments) > 3) {
                    throw ValidationException::withMessages([
                        'documents' => 'Maksimal 3 dokumen CV dan portofolio. Hapus dokumen lama sebelum menambah file.',
                    ]);
                }

                $usedPaths = JobApplication::where('user_id', $lockedUser->id)
                    ->whereIn('resume_document_path', $removePaths)
                    ->pluck('resume_document_path')
                    ->all();
                $legacyResumeIsUsed = is_string($lockedUser->resume_file)
                    && in_array($lockedUser->resume_file, $removePaths, true)
                    && $lockedUser->applications()->whereNull('resume_document_path')->exists();

                if ($usedPaths !== [] || $legacyResumeIsUsed) {
                    throw ValidationException::withMessages([
                        'remove_documents' => 'Dokumen yang sudah digunakan pada lamaran tidak dapat dihapus.',
                    ]);
                }

                $newDocuments = [];
                foreach ($uploadedDocuments as $uploadedDocument) {
                    $newDocuments[] = $documentService->storeUploadedDocument(
                        $uploadedDocument['file'],
                        $uploadedDocument['type']
                    );
                }

                $updatedDocuments = array_merge($newDocuments, $remainingDocuments);
                $lockedUser->update([
                    'portfolio_url' => $validated['portfolio_url'] ?? null,
                    'linkedin_url' => $validated['linkedin_url'] ?? null,
                ]);
                $documentService->synchronize($lockedUser, $updatedDocuments);
            });

            foreach ($removePaths as $removePath) {
                if (Storage::disk('public')->exists($removePath) && ! Storage::disk('public')->delete($removePath)) {
                    Log::warning('Unable to remove a candidate document.', [
                        'user_id' => $user->id,
                        'document_path' => $removePath,
                    ]);
                }
            }

            return redirect()->route('kandidat.profil', ['tab' => 'cv'])
                ->with('success', 'Dokumen CV/portofolio dan tautan profil berhasil disimpan!');
        }

        // TAB 5: PENGATURAN KEAMANAN & PASSWORD
        if ($section === 'security') {
            $request->validate([
                'new_password' => 'required|string|min:8|confirmed',
            ], [
                'new_password.required' => 'Kata sandi baru wajib diisi.',
                'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
                'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);

            $user->update([
                'password' => bcrypt($request->input('new_password')),
            ]);

            return redirect()->route('kandidat.profil', ['tab' => 'security'])
                ->with('success', 'Kata sandi akun Anda berhasil diperbarui!');
        }

        // TAB 1A: FOTO PROFIL SAJA (STANDALONE UPLOAD)
        if ($section === 'avatar') {
            $request->validate([
                'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ], [
                'avatar.required' => 'Silakan pilih berkas foto profil terlebih dahulu.',
                'avatar.image' => 'Berkas foto profil harus berupa gambar.',
                'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
                'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
            ]);

            $this->storeUserAvatar($user, $request->file('avatar'));

            return redirect()->route('kandidat.profil', ['tab' => 'personal'])
                ->with('success', 'Foto profil berhasil diperbarui!');
        }

        // TAB 1: INFORMASI PRIBADI (DEFAULT)
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'full_name' => 'nullable|string|max:150',
            'headline' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:30',
            'city' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:1000',
            'skills_input' => 'nullable|string|max:500',
            'skills' => 'nullable|array',
            'skills.*' => 'string|max:80',
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama tampilan wajib diisi.',
            'name.max' => 'Nama tampilan maksimal 100 karakter.',
            'avatar.image' => 'Berkas foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if (! empty($validated['location']) && empty($validated['city'])) {
            $validated['city'] = $validated['location'];
        }
        unset($validated['location']);

        if (empty($validated['full_name']) && ! empty($validated['name'])) {
            $validated['full_name'] = $validated['name'];
        }

        if ($request->has('skills_input')) {
            $parsedSkills = array_values(array_filter(array_map(
                fn (string $s): string => trim($s),
                explode(',', (string) $request->input('skills_input', ''))
            )));
            $validated['skills'] = $parsedSkills;
        }
        unset($validated['skills_input']);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeUserAvatar($user, $request->file('avatar'));
        } else {
            unset($validated['avatar']);
        }

        $user->update($validated);

        return redirect()->route('kandidat.profil', ['tab' => 'personal'])
            ->with('success', 'Profil berhasil diperbarui!');
    }

    private function getCandidateResumePath(): string
    {
        $resumePath = Auth::user()?->resume_file;

        abort_unless(
            is_string($resumePath)
            && str_starts_with($resumePath, 'resumes/')
            && Storage::disk('public')->exists($resumePath),
            404
        );

        return $resumePath;
    }

    /**
     * Store uploaded avatar image in public storage and remove previous local avatar.
     */
    private function storeUserAvatar(User $user, UploadedFile $avatarFile): string
    {
        if ($user->avatar && ! str_starts_with($user->avatar, 'http') && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $storedPath = $avatarFile->store('avatars', 'public');
        $user->avatar = $storedPath;
        $user->save();

        return $storedPath;
    }

    /**
     * Pastikan kandidat memiliki 4 sampel lamaran standar jika kosong
     */
    private function ensureSampleApplicationsExist($user): void
    {
        if ($user && $user->email === 'nadia@kerjasetara.id' && $user->applications()->count() === 0) {
            try {
                (new JobApplicationSeeder)->run();
            } catch (\Throwable $e) {
                // Ignore jika database koneksi atau seeder sudah jalan
            }
        }
    }
}
