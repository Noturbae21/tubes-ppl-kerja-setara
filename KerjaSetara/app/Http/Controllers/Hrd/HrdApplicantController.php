<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Notification;
use App\Models\UserAccessibilityPreference;
use App\Services\MatchingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HrdApplicantController extends Controller
{
    /**
     * Display a listing of applicants for the company's vacancies.
     */
    public function index(Request $request, MatchingService $matchingService)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $vacancies = JobVacancy::where('company_id', $company->id)->get();

        $search = $request->query('search');
        $vacancyId = $request->query('vacancy_id');
        $status = $request->query('status');

        $query = JobApplication::whereHas('jobVacancy', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        })->with(['user.accessibilityPreference', 'jobVacancy.company', 'jobVacancy.facilities']);

        if ($search) {
            $query->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('headline', 'like', "%{$search}%");
            });
        }

        if ($vacancyId && $vacancyId !== 'all') {
            $query->where('job_vacancy_id', $vacancyId);
        }

        if ($status && $status !== 'all') {
            if ($status === 'pending') {
                $query->whereIn('status', ['pending', 'reviewed']);
            } else {
                $query->where('status', $status);
            }
        }

        $applications = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Calculate transparent MatchingEngine score & breakdown for each applicant
        $applications->getCollection()->transform(function ($app) use ($matchingService) {
            $scoreData = $matchingService->calculateMatchPercentage($app->user, $app->jobVacancy);

            $app->match_percentage = $scoreData['percentage'];
            $app->match_badge = $scoreData['badge'];
            $app->match_breakdown = $scoreData['accessibility']['breakdown'];
            $app->skill_breakdown = $scoreData['skills']['breakdown'];
            $app->summary_formula = $scoreData['summary_formula'];
            $app->short_formula = $scoreData['short_formula'];
            $app->matching_data = $scoreData;

            return $app;
        });

        return view('hrd.applicants.index', compact('company', 'vacancies', 'applications', 'search', 'vacancyId', 'status'));
    }

    /**
     * Return application details as JSON for the Evaluation Modal.
     */
    public function show(JobApplication $application, MatchingService $matchingService)
    {
        $this->authorizeCompanyApplication($application);

        $application->load(['user.accessibilityPreference', 'jobVacancy.company', 'jobVacancy.facilities']);

        $scoreData = $matchingService->calculateMatchPercentage($application->user, $application->jobVacancy);

        $user = $application->user;
        $clean = trim($user->name);
        $words = preg_split('/\s+/', $clean);
        $initials = count($words) >= 2 ? strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1)) : strtoupper(substr($clean, 0, 2));

        $candidateSkills = $scoreData['skills']['candidate_skills'] ?? [];
        $recruitmentAccommodationOptions = UserAccessibilityPreference::recruitmentAccommodationOptions();
        $recruitmentAccommodations = collect((array) ($user->accessibilityPreference?->recruitment_accommodations ?? []))
            ->map(fn (mixed $key): ?string => is_string($key) ? ($recruitmentAccommodationOptions[$key] ?? null) : null)
            ->filter()
            ->values()
            ->all();
        $resumePath = $application->resume_document_path ?? $user->resume_file;
        $hasResume = is_string($resumePath)
            && (str_starts_with($resumePath, 'resumes/') || str_starts_with($resumePath, 'portfolios/'))
            && Storage::disk('public')->exists($resumePath);

        return response()->json([
            'id' => $application->id,
            'name' => $user->full_name ?? $user->name,
            'initials' => $initials,
            'avatar_url' => $user->avatar_url,
            'headline' => $user->headline ?? 'Kandidat KerjaSetara',
            'vacancy_title' => $application->jobVacancy->title,
            'status' => $application->status,
            'decline_reason' => $application->decline_reason,
            'responded_at' => $application->responded_at?->format('d M Y H:i'),
            'match_percentage' => $scoreData['percentage'],
            'match_badge' => $scoreData['badge'],
            'summary_formula' => $scoreData['summary_formula'],
            'short_formula' => $scoreData['short_formula'],
            'is_weighted' => $scoreData['is_weighted'],
            'accessibility' => $scoreData['accessibility'],
            'skills_matching' => $scoreData['skills'],
            'resume_name' => $application->resume_name ?? 'CV_'.str_replace(' ', '_', $user->name).'.pdf',
            'resume_url' => $hasResume ? asset('storage/'.$resumePath) : '#',
            'portfolio_url' => $application->portfolio_url ?? $user->portfolio_url ?? '#',
            'accessibility_notes' => $application->accessibility_notes ?: ($user->accessibility_notes ?: 'Tidak ada catatan khusus.'),
            'recruitment_accommodations' => $recruitmentAccommodations,
            'profile' => [
                'email' => $user->email,
                'phone' => $user->phone,
                'city' => $user->city,
                'bio' => $user->bio,
                'skills' => $candidateSkills,
                'linkedin_url' => $user->linkedin_url,
            ],
            'experience' => [
                'role' => $user->headline ?? 'Kandidat',
                'period' => $user->city ?? 'Indonesia',
                'description' => $user->bio ?? 'Belum ada deskripsi bio profil yang ditambahkan oleh kandidat.',
                'skills' => $candidateSkills,
            ],
            'matching_features' => $scoreData['accessibility']['breakdown'],
        ]);
    }

    /**
     * Update the recruitment status of a candidate application and notify candidate.
     */
    public function updateStatus(Request $request, JobApplication $application)
    {
        $this->authorizeCompanyApplication($application);
        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'application_id' => ['required', 'integer', 'in:'.$application->id],
            'status' => ['required', 'string', 'in:pending,reviewed,interview,offered,accepted,rejected'],
            'interview_method' => ['required_if:status,interview', 'nullable', 'string', 'max:255'],
            'interview_at' => [
                'required_if:status,interview',
                'nullable',
                'bail',
                'date_format:Y-m-d\TH:i',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value)) {
                        return;
                    }

                    $interviewAt = Carbon::createFromFormat('Y-m-d\TH:i', $value, 'Asia/Jakarta');
                    if ($interviewAt && $interviewAt->lessThanOrEqualTo(Carbon::now('Asia/Jakarta'))) {
                        $fail('Jadwal wawancara harus berada di masa depan (WIB).');
                    }
                },
            ],
            'interview_link' => ['required_if:status,interview', 'nullable', 'url', 'regex:/^https?:\\/\\//i', 'max:255'],
            'interview_assistive_facilities' => ['nullable', 'string', 'max:2000'],
            'offer_salary' => ['required_if:status,offered', 'nullable', 'string', 'max:255'],
            'offer_benefits' => ['nullable', 'string', 'max:3000'],
            'offer_start_date' => ['required_if:status,offered', 'nullable', 'date', 'after_or_equal:'.$todayWib],
            'offer_facilities' => ['nullable', 'string', 'max:3000'],
            'offer_notes' => ['nullable', 'string', 'max:3000'],
            'rejection_feedback' => ['required_if:status,rejected', 'nullable', 'string', 'max:3000'],
            'rejection_recommendation' => ['nullable', 'string', 'max:3000'],
        ], [
            'application_id.required' => 'Data lamaran tidak ditemukan. Muat ulang halaman dan coba kembali.',
            'application_id.in' => 'Data lamaran tidak sesuai dengan kandidat yang dipilih.',
            'status.required' => 'Pilih tindakan untuk lamaran ini.',
            'status.in' => 'Tindakan yang dipilih tidak valid.',
            'interview_method.required_if' => 'Metode wawancara wajib diisi.',
            'interview_at.required_if' => 'Tanggal dan waktu wawancara wajib diisi.',
            'interview_at.date_format' => 'Masukkan tanggal dan waktu wawancara yang valid.',
            'interview_link.required_if' => 'Tautan meeting wajib diisi.',
            'interview_link.url' => 'Masukkan tautan meeting yang valid.',
            'interview_link.regex' => 'Tautan meeting harus menggunakan HTTP atau HTTPS.',
            'offer_salary.required_if' => 'Gaji atau kompensasi wajib diisi.',
            'offer_start_date.required_if' => 'Tanggal mulai kerja wajib diisi.',
            'offer_start_date.after_or_equal' => 'Tanggal mulai kerja tidak boleh sebelum hari ini.',
            'rejection_feedback.required_if' => 'Catatan penolakan wajib diisi agar kandidat menerima penjelasan.',
        ]);

        $updateData = ['status' => $validated['status']];

        if ($validated['status'] === 'interview') {
            $updateData['interview_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $validated['interview_at'], 'Asia/Jakarta')->utc();
            $updateData['interview_method'] = $validated['interview_method'];
            $updateData['interview_link'] = $validated['interview_link'];
            $updateData['interview_assistive_facilities'] = $validated['interview_assistive_facilities'] ?? null;
        } elseif ($validated['status'] === 'offered') {
            $updateData['offer_status'] = 'offered';
            $updateData['offer_salary'] = $validated['offer_salary'];
            $updateData['offer_benefits'] = $validated['offer_benefits'] ?? null;
            $updateData['offer_start_date'] = $validated['offer_start_date'];
            $updateData['offer_facilities'] = $validated['offer_facilities'] ?? null;
            $updateData['offer_notes'] = $validated['offer_notes'] ?? null;
        } elseif ($validated['status'] === 'rejected') {
            $updateData['rejection_date'] = Carbon::now();
            $updateData['rejection_feedback'] = $validated['rejection_feedback'];
            $updateData['rejection_recommendation'] = $validated['rejection_recommendation'] ?? null;
        }

        $statusLabels = [
            'pending' => 'Menunggu Review',
            'reviewed' => 'Lolos Review HR',
            'interview' => 'Wawancara',
            'offered' => 'Tawaran Kerja Dikirim',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];

        $label = $statusLabels[$validated['status']] ?? $validated['status'];

        $application->loadMissing(['user', 'jobVacancy.company']);
        $notificationData = [
            'application_id' => $application->id,
            'job_vacancy_id' => $application->job_vacancy_id,
            'status' => $validated['status'],
        ];

        if ($validated['status'] === 'interview') {
            $notificationData['interview_at'] = $validated['interview_at'];
            $notificationData['interview_method'] = $validated['interview_method'];
            $notificationData['interview_link'] = $validated['interview_link'];
            $notificationData['interview_assistive_facilities'] = $validated['interview_assistive_facilities'] ?? null;
        } elseif ($validated['status'] === 'offered') {
            $notificationData['offer_salary'] = $validated['offer_salary'];
            $notificationData['offer_start_date'] = $validated['offer_start_date'];
        } elseif ($validated['status'] === 'rejected') {
            $notificationData['rejection_feedback'] = $validated['rejection_feedback'];
        }

        DB::transaction(function () use ($application, $updateData, $notificationData, $label, $validated): void {
            $application->update($updateData);

            if ($application->user) {
                $companyName = $application->jobVacancy->company->company_name ?? 'Perusahaan Mitra';
                $message = "Lamaran Anda untuk posisi {$application->jobVacancy->title} di {$companyName} telah diperbarui menjadi '{$label}'.";

                if ($validated['status'] === 'interview') {
                    $message .= ' Jadwal: '.$application->formatted_interview_date.'. Metode: '.$validated['interview_method'].'. Tautan meeting: '.$validated['interview_link'];
                } elseif ($validated['status'] === 'offered') {
                    $message .= " Gaji: {$validated['offer_salary']}.";
                } elseif ($validated['status'] === 'rejected') {
                    $message .= ' Catatan: '.$validated['rejection_feedback'];
                }

                Notification::create([
                    'user_id' => $application->user->id,
                    'type' => 'status_updated',
                    'title' => "Status Lamaran: {$label}",
                    'message' => $message,
                    'link' => route('kandidat.lamaran'),
                    'data' => $notificationData,
                    'is_read' => false,
                ]);
            }
        });

        return redirect()->back()->with('success', "Status lamaran {$application->user->name} berhasil diperbarui menjadi '{$label}'.");
    }

    /**
     * Ensure the authenticated HR user owns the vacancy of the application.
     */
    protected function authorizeCompanyApplication(JobApplication $application): void
    {
        $user = Auth::user();
        if ($application->jobVacancy->company_id !== $user->companyProfile?->id) {
            abort(403, 'Akses ditolak. Anda tidak berhak mengubah lamaran perusahaan lain.');
        }
    }
}
