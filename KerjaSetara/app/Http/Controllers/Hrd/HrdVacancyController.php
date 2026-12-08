<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Facility;
use App\Models\JobVacancy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class HrdVacancyController extends Controller
{
    /**
     * Display a listing of the HR company's vacancies.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $tab = $request->query('tab', 'semua');
        $search = $request->query('search');

        $baseQuery = JobVacancy::where('company_id', $company->id);

        $counts = [
            'semua' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->active()->count(),
            'terjadwal' => (clone $baseQuery)
                ->where('is_active', true)
                ->where('starts_at', '>', now())
                ->where(function ($query) {
                    $query->whereNull('deadline')->orWhere('deadline', '>=', now());
                })
                ->count(),
            'kedaluwarsa' => (clone $baseQuery)->where(function ($q) {
                $q->where('is_active', false)
                    ->orWhere(function ($sq) {
                        $sq->whereNotNull('deadline')->where('deadline', '<', now());
                    });
            })->count(),
        ];

        $vacanciesQuery = (clone $baseQuery)->withCount('applications');

        if ($search) {
            $vacanciesQuery->where('title', 'like', "%{$search}%");
        }

        if ($tab === 'aktif') {
            $vacanciesQuery->active();
        } elseif ($tab === 'terjadwal') {
            $vacanciesQuery->where('is_active', true)
                ->where('starts_at', '>', now())
                ->where(function ($query) {
                    $query->whereNull('deadline')->orWhere('deadline', '>=', now());
                });
        } elseif ($tab === 'kedaluwarsa') {
            $vacanciesQuery->where(function ($q) {
                $q->where('is_active', false)
                    ->orWhere(function ($sq) {
                        $sq->whereNotNull('deadline')->where('deadline', '<', now());
                    });
            });
        }

        $vacancies = $vacanciesQuery->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        $activeFacilities = Facility::where('is_active', true)->orderBy('name')->get();
        $facilityLabels = Facility::query()
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Facility $facility): array => [
                (string) $facility->id => $facility->name,
                Str::slug($facility->name, '_') => $facility->name,
                strtolower($facility->name) => $facility->name,
            ])
            ->all();

        return view('hrd.vacancies.index', compact('company', 'vacancies', 'counts', 'tab', 'search', 'activeFacilities', 'facilityLabels'));
    }

    /**
     * Show the form for creating a new job vacancy.
     */
    public function create()
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();
        $activeFacilities = Facility::where('is_active', true)->orderBy('name')->get();

        return view('hrd.vacancies.create', compact('company', 'activeFacilities'));
    }

    /**
     * Store a newly created job vacancy.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'job_type' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:255'],
            'salary_estimate' => ['nullable', 'string', 'max:100'],
            'salary_min' => ['nullable', 'numeric'],
            'salary_max' => ['nullable', 'numeric'],
            'description' => ['required', 'string'],
            'qualifications' => ['nullable', 'string'],
            'required_skills_input' => ['nullable', 'string', 'max:500'],
            'required_skills' => ['nullable', 'array'],
            'required_skills.*' => ['string', 'max:80'],
            'accessibility_tags' => ['nullable', 'array'],
            'accessibility_tags.*' => ['string'],
            'starts_at' => ['nullable', 'date', 'required_if:action,publish'],
            'deadline' => ['nullable', 'date', 'required_if:action,publish', 'after:starts_at'],
            'action' => ['required', 'string', 'in:draft,publish'],
        ]);

        $isActive = $validated['action'] === 'publish';

        // Parsing salary estimate jika diinput teks seperti "Rp 8-12 juta / bulan"
        $salaryMin = $validated['salary_min'] ?? null;
        $salaryMax = $validated['salary_max'] ?? null;
        if (! empty($validated['salary_estimate']) && ! $salaryMin && ! $salaryMax) {
            preg_match_all('/\d+/', str_replace('.', '', $validated['salary_estimate']), $matches);
            if (! empty($matches[0])) {
                $numbers = array_map('intval', $matches[0]);
                if (count($numbers) >= 2) {
                    $multiplier = str_contains(strtolower($validated['salary_estimate']), 'juta') ? 1000000 : 1;
                    $salaryMin = $numbers[0] * $multiplier;
                    $salaryMax = $numbers[1] * $multiplier;
                } elseif (count($numbers) === 1) {
                    $multiplier = str_contains(strtolower($validated['salary_estimate']), 'juta') ? 1000000 : 1;
                    $salaryMin = $numbers[0] * $multiplier;
                }
            }
        }

        // Gabungkan kualifikasi ke dalam deskripsi jika ada
        $fullDescription = $validated['description'];
        if (! empty($validated['qualifications'])) {
            $fullDescription .= "\n\nKualifikasi:\n".$validated['qualifications'];
        }

        $requiredSkills = $validated['required_skills'] ?? [];
        if (empty($requiredSkills) && ! empty($validated['required_skills_input'])) {
            $requiredSkills = array_values(array_filter(array_map(
                fn (string $s): string => trim($s),
                explode(',', $validated['required_skills_input'])
            )));
        }

        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => $validated['title'],
            'description' => $fullDescription,
            'qualifications' => $validated['qualifications'] ?? null,
            'location' => $validated['location'],
            'job_type' => $validated['job_type'],
            'category' => 'digital', // Kategori default yang ramah teknologi inklusif
            'accessibility_tags' => $validated['accessibility_tags'] ?? ['kursi_roda'],
            'required_skills' => $requiredSkills,
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax,
            'is_active' => $isActive,
            'starts_at' => ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null,
            'deadline' => ! empty($validated['deadline']) ? Carbon::parse($validated['deadline']) : null,
        ]);

        // Sync active facilities to relational pivot table
        if (! empty($validated['accessibility_tags'])) {
            $activeFacilities = Facility::where('is_active', true)->get();
            $facilityIds = [];

            foreach ($validated['accessibility_tags'] as $tag) {
                $match = $activeFacilities->first(function ($f) use ($tag) {
                    return (string) $f->id === (string) $tag
                        || Str::slug($f->name, '_') === (string) $tag
                        || strtolower($f->name) === strtolower($tag);
                });
                if ($match) {
                    $facilityIds[] = $match->id;
                }
            }

            if (! empty($facilityIds)) {
                $vacancy->facilities()->sync($facilityIds);
            }
        }

        ActivityLog::log(
            'create',
            "Mendaftarkan lowongan baru: {$vacancy->title}, penempatan {$vacancy->location}.",
            [
                'level' => 'info',
                'result' => 'Berhasil',
                'target_type' => 'job_vacancy',
                'target_id' => $vacancy->id,
                'user' => $user,
            ]
        );

        if (! $isActive) {
            $message = "Draf lowongan '{$vacancy->title}' berhasil disimpan.";
        } elseif ($vacancy->starts_at->isFuture()) {
            $message = "Lowongan '{$vacancy->title}' berhasil dijadwalkan mulai ".$vacancy->starts_at->format('j M Y H:i').'.';
        } else {
            $message = "Lowongan '{$vacancy->title}' berhasil dipublikasikan dan kini dapat dilamar oleh kandidat!";
        }

        return redirect()->route('hrd.lowongan.index')->with('success', $message);
    }

    /**
     * Return vacancy data for edit modal (JSON or redirect).
     */
    public function edit(JobVacancy $vacancy)
    {
        $this->authorizeCompanyVacancy($vacancy);

        // All active facilities + any existing attached facilities (even if now inactive)
        $attachedFacilityIds = $vacancy->facilities()->pluck('facilities.id')->toArray();
        $allowedFacilities = Facility::where('is_active', true)
            ->orWhereIn('id', $attachedFacilityIds)
            ->get()
            ->map(fn ($f) => [
                'id' => $f->id,
                'name' => $f->name,
                'is_active' => $f->is_active,
                'is_attached' => in_array($f->id, $attachedFacilityIds, true),
            ]);

        return response()->json([
            'id' => $vacancy->id,
            'title' => $vacancy->title,
            'job_type' => $vacancy->job_type,
            'salary_estimate' => $vacancy->formatted_salary,
            'salary_min' => $vacancy->salary_min,
            'salary_max' => $vacancy->salary_max,
            'accessibility_tags' => (array) ($vacancy->accessibility_tags ?? []),
            'required_skills' => (array) ($vacancy->required_skills ?? []),
            'required_skills_input' => implode(', ', (array) ($vacancy->required_skills ?? [])),
            'attached_facilities' => $attachedFacilityIds,
            'allowed_facilities' => $allowedFacilities,
            'is_active' => $vacancy->is_active,
            'starts_at' => $vacancy->starts_at?->format('Y-m-d\TH:i')
                ?? $vacancy->created_at?->format('Y-m-d\TH:i'),
            'deadline' => $vacancy->deadline?->format('Y-m-d\TH:i'),
        ]);
    }

    /**
     * Update an existing job vacancy.
     */
    public function update(Request $request, JobVacancy $vacancy)
    {
        $this->authorizeCompanyVacancy($vacancy);

        $timelineRequired = $vacancy->is_active
            && ($request->exists('starts_at') || $request->exists('deadline'));

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'job_type' => ['required', 'string', 'max:50'],
            'salary_estimate' => ['nullable', 'string', 'max:100'],
            'required_skills_input' => ['nullable', 'string', 'max:500'],
            'required_skills' => ['nullable', 'array'],
            'required_skills.*' => ['string', 'max:80'],
            'accessibility_tags' => ['nullable', 'array'],
            'accessibility_tags.*' => ['string'],
            'starts_at' => [$timelineRequired ? 'required' : 'sometimes', 'nullable', 'date'],
            'deadline' => [$timelineRequired ? 'required' : 'sometimes', 'nullable', 'date'],
        ]);

        $updateData = [
            'title' => $validated['title'],
            'job_type' => $validated['job_type'],
        ];

        if (array_key_exists('starts_at', $validated)) {
            $updateData['starts_at'] = ! empty($validated['starts_at'])
                ? Carbon::parse($validated['starts_at'])
                : null;
        }

        if (array_key_exists('deadline', $validated)) {
            $updateData['deadline'] = ! empty($validated['deadline'])
                ? Carbon::parse($validated['deadline'])
                : null;
        }

        if (! empty($validated['starts_at']) && ! empty($validated['deadline'])
            && Carbon::parse($validated['deadline'])->lessThanOrEqualTo(Carbon::parse($validated['starts_at']))) {
            return back()
                ->withErrors(['deadline' => 'Tanggal akhir harus setelah tanggal mulai.'])
                ->withInput();
        }

        if ($request->has('required_skills_input')) {
            $updateData['required_skills'] = array_values(array_filter(array_map(
                fn (string $s): string => trim($s),
                explode(',', (string) $request->input('required_skills_input', ''))
            )));
        } elseif (isset($validated['required_skills'])) {
            $updateData['required_skills'] = $validated['required_skills'];
        }

        if (isset($validated['accessibility_tags'])) {
            $updateData['accessibility_tags'] = $validated['accessibility_tags'];

            // Sync facilities: allowed are active facilities + already attached facilities
            $attachedIds = $vacancy->facilities()->pluck('facilities.id')->toArray();
            $allowedFacilities = Facility::where('is_active', true)
                ->orWhereIn('id', $attachedIds)
                ->get();

            $facilityIds = [];
            foreach ($validated['accessibility_tags'] as $tag) {
                $match = $allowedFacilities->first(function ($f) use ($tag) {
                    return (string) $f->id === (string) $tag
                        || Str::slug($f->name, '_') === (string) $tag
                        || strtolower($f->name) === strtolower($tag);
                });
                if ($match) {
                    $facilityIds[] = $match->id;
                }
            }

            $vacancy->facilities()->sync($facilityIds);
        }

        // Parsing salary estimate
        if (! empty($validated['salary_estimate'])) {
            preg_match_all('/\d+/', str_replace('.', '', $validated['salary_estimate']), $matches);
            if (! empty($matches[0])) {
                $numbers = array_map('intval', $matches[0]);
                if (count($numbers) >= 2) {
                    $multiplier = str_contains(strtolower($validated['salary_estimate']), 'juta') ? 1000000 : 1;
                    $updateData['salary_min'] = $numbers[0] * $multiplier;
                    $updateData['salary_max'] = $numbers[1] * $multiplier;
                }
            }
        }

        $vacancy->update($updateData);

        return redirect()->route('hrd.lowongan.index')
            ->with('success', "Perubahan lowongan '{$vacancy->title}' berhasil disimpan.");
    }

    /**
     * Toggle active / paused status of the vacancy.
     */
    public function toggleStatus(Request $request, JobVacancy $vacancy)
    {
        $this->authorizeCompanyVacancy($vacancy);

        if (! $vacancy->is_active
            && (! $vacancy->starts_at
                || ! $vacancy->deadline
                || $vacancy->deadline->lessThanOrEqualTo(now())
                || $vacancy->deadline->lessThanOrEqualTo($vacancy->starts_at))) {
            return back()->with('error', 'Atur jadwal mulai dan akhir melalui Edit Lowongan sebelum mengaktifkannya.');
        }

        $newStatus = ! $vacancy->is_active;
        $vacancy->update(['is_active' => $newStatus]);

        $statusLabel = $newStatus ? 'diaktifkan kembali' : 'ditutup sementara';

        return redirect()->route('hrd.lowongan.index')
            ->with('success', "Lowongan '{$vacancy->title}' berhasil {$statusLabel}.");
    }

    /**
     * Remove / archive the specified vacancy.
     */
    public function destroy(JobVacancy $vacancy)
    {
        $this->authorizeCompanyVacancy($vacancy);

        $title = $vacancy->title;
        $vacancy->delete();

        return redirect()->route('hrd.lowongan.index')
            ->with('success', "Lowongan '{$title}' dan arsip pelamarnya berhasil dihapus.");
    }

    /**
     * Ensure the authenticated HR user owns the vacancy.
     */
    protected function authorizeCompanyVacancy(JobVacancy $vacancy): void
    {
        $user = Auth::user();
        if ($vacancy->company_id !== $user->companyProfile?->id) {
            abort(403, 'Akses ditolak. Anda tidak memiliki wewenang atas lowongan perusahaan lain.');
        }
    }
}
