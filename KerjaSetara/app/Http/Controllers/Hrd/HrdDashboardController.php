<?php

namespace App\Http\Controllers\Hrd;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class HrdDashboardController extends Controller
{
    /**
     * Display the HRD Ringkasan / Overview dashboard.
     */
    public function index(Request $request)
    {
        $dateRangeValidator = Validator::make($request->query(), [
            'from' => ['bail', 'nullable', 'required_with:to', 'string', 'date_format:Y-m-d'],
            'to' => ['bail', 'nullable', 'required_with:from', 'string', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'from.required_with' => 'Tanggal mulai dan tanggal akhir harus diisi bersama.',
            'from.date_format' => 'Tanggal mulai tidak valid.',
            'to.required_with' => 'Tanggal mulai dan tanggal akhir harus diisi bersama.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama dengan atau sesudah tanggal mulai.',
        ]);

        if ($dateRangeValidator->fails()) {
            return redirect()
                ->route('hrd.dashboard')
                ->withErrors($dateRangeValidator)
                ->withInput($request->query());
        }

        $dateRange = $dateRangeValidator->validated();
        $today = Carbon::today();
        $periodStart = Carbon::parse($dateRange['from'] ?? $today->copy()->subDays(6)->toDateString())->startOfDay();
        $periodEnd = Carbon::parse($dateRange['to'] ?? $today->toDateString())->endOfDay();
        $periodLabel = $periodStart->copy()->locale('id')->translatedFormat('j F Y')
            .' – '.$periodEnd->copy()->locale('id')->translatedFormat('j F Y');

        $user = Auth::user();
        $company = $user->companyProfile ?? $user->getOrCreateCompanyProfile();

        // 1. Metric: Lowongan Aktif
        $activeVacanciesQuery = JobVacancy::where('company_id', $company->id)->where('is_active', true);
        $activeVacanciesCount = (clone $activeVacanciesQuery)->count();
        $expiringSoonCount = (clone $activeVacanciesQuery)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', Carbon::now()->addDays(7))
            ->where('deadline', '>=', Carbon::now())
            ->count();

        // 2. Metric: Applications in the selected date range
        $companyApplicationsQuery = JobApplication::whereHas('jobVacancy', function ($q) use ($company) {
            $q->where('company_id', $company->id);
        });
        $periodApplicantsCount = (clone $companyApplicationsQuery)
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->count();

        // 3. Metric: Menunggu Ditinjau
        $pendingReviewCount = (clone $companyApplicationsQuery)
            ->whereIn('status', ['pending', 'reviewed'])
            ->count();

        // 4. Metric: Fasilitas Terisi
        $facilities = (array) ($company->accessibility_features ?? []);
        $facilitiesCount = count($facilities);
        $totalMasterFacilities = 3; // Mengacu pada 3 fasilitas terdaftar utama

        // Lowongan Aktif (Top 3)
        $topActiveVacancies = JobVacancy::where('company_id', $company->id)
            ->where('is_active', true)
            ->withCount('applications')
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        // Aktivitas Pelamar Terbaru
        $recentActivities = (clone $companyApplicationsQuery)
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->with(['user', 'jobVacancy'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('hrd.dashboard', compact(
            'user',
            'company',
            'activeVacanciesCount',
            'expiringSoonCount',
            'periodApplicantsCount',
            'periodStart',
            'periodEnd',
            'periodLabel',
            'pendingReviewCount',
            'facilitiesCount',
            'totalMasterFacilities',
            'topActiveVacancies',
            'recentActivities'
        ));
    }
}
