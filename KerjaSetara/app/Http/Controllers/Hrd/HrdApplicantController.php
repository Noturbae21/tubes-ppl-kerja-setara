<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Notification;
use App\Services\MatchingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            'resume_url' => $user->resume_file ? asset('storage/'.$user->resume_file) : '#',
            'portfolio_url' => $application->portfolio_url ?? $user->portfolio_url ?? '#',
            'accessibility_notes' => $application->accessibility_notes ?: ($user->accessibility_notes ?: 'Tidak ada catatan khusus.'),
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

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,reviewed,interview,offered,accepted,rejected'],
            'interview_method' => ['nullable', 'string', 'max:255'],
            'interview_at' => ['nullable', 'date'],
            'rejection_feedback' => ['nullable', 'string'],
        ]);

        $updateData = ['status' => $validated['status']];

        if ($validated['status'] === 'interview') {
            $updateData['interview_at'] = ! empty($validated['interview_at']) ? Carbon::parse($validated['interview_at']) : Carbon::now()->addDays(3);
            $updateData['interview_method'] = $validated['interview_method'] ?? 'Online via Zoom Meeting (Tautan otomatis aktif 10 menit sebelum jadwal)';
            $updateData['interview_link'] = 'https://zoom.us/j/9876543210';
        } elseif ($validated['status'] === 'offered') {
            $application->loadMissing('jobVacancy.company');
            $updateData['offer_status'] = 'offered';
            $updateData['offer_salary'] = $application->offer_salary ?? ('Rp '.number_format($application->jobVacancy->salary_min ?? 6500000, 0, ',', '.').' bruto / bulan');
            $updateData['offer_benefits'] = $application->offer_benefits ?? 'BPJS Kesehatan dan Ketenagakerjaan, serta tunjangan kerja inklusif.';
            $updateData['offer_start_date'] = $application->offer_start_date ?? Carbon::now()->addDays(14);
            $updateData['offer_facilities'] = $application->offer_facilities ?? 'Fasilitas aksesibilitas ramah disabilitas terkonfirmasi sesuai profil perusahaan.';
        } elseif ($validated['status'] === 'rejected') {
            $updateData['rejection_date'] = Carbon::now();
            if (! empty($validated['rejection_feedback'])) {
                $updateData['rejection_feedback'] = $validated['rejection_feedback'];
            }
        }

        $application->update($updateData);

        $statusLabels = [
            'pending' => 'Menunggu Review',
            'reviewed' => 'Menunggu Review',
            'interview' => 'Wawancara',
            'offered' => 'Tawaran Kerja Dikirim',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];

        $label = $statusLabels[$validated['status']] ?? $validated['status'];

        // Notify candidate about the status update
        $application->loadMissing(['user', 'jobVacancy.company']);
        if ($application->user) {
            $companyName = $application->jobVacancy->company->company_name ?? 'Perusahaan Mitra';
            Notification::create([
                'user_id' => $application->user->id,
                'type' => 'status_updated',
                'title' => "Status Lamaran: {$label}",
                'message' => "Lamaran Anda untuk posisi {$application->jobVacancy->title} di {$companyName} telah diperbarui menjadi '{$label}'.",
                'link' => route('kandidat.lamaran'),
                'data' => [
                    'application_id' => $application->id,
                    'job_vacancy_id' => $application->job_vacancy_id,
                    'status' => $validated['status'],
                ],
                'is_read' => false,
            ]);
        }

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
