<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Models\User;
use App\Models\UserAccessibilityPreference;
use App\Services\CandidateDocumentService;
use App\Services\MatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class JobController extends Controller
{
    /**
     * Display the specified job vacancy with dynamic transparent matching.
     */
    public function show(
        int|string $id,
        Request $request,
        MatchingService $matchingService,
        CandidateDocumentService $documentService
    ): View {
        $vacancy = JobVacancy::with(['company', 'facilities'])->findOrFail($id);

        /** @var User|null $user */
        $user = Auth::user();
        $user?->loadMissing('accessibilityPreference');

        $hasAccessibilityPreferences = false;
        if ($user && $user->accessibilityPreference) {
            $pref = $user->accessibilityPreference;
            $taxonomyKeys = array_keys(UserAccessibilityPreference::standardFacilityTaxonomy());
            $preferenceAttributes = $pref->getAttributes();
            $hasFlag = false;
            foreach ($taxonomyKeys as $key) {
                if (array_key_exists($key, $preferenceAttributes) && $pref->{$key}) {
                    $hasFlag = true;
                    break;
                }
            }
            $hasAdditional = ! empty($pref->additional_preferences) && is_array($pref->additional_preferences);
            $hasAccessibilityPreferences = $hasFlag || $hasAdditional;
        }

        $recruitmentAccommodationOptions = UserAccessibilityPreference::recruitmentAccommodationOptions();
        $availableRecruitmentAccommodations = collect((array) ($vacancy->company?->recruitment_accommodations ?? []))
            ->map(fn (mixed $key): ?string => is_string($key) ? ($recruitmentAccommodationOptions[$key] ?? null) : null)
            ->filter()
            ->values()
            ->all();

        $matching = $matchingService->calculateMatchPercentage($user, $vacancy);

        $matchPercentage = $matching['percentage'];
        $breakdown = $matching['accessibility']['breakdown'];
        $skillBreakdown = $matching['skills']['breakdown'];
        $accessibilitySummary = $matching['accessibility'];
        $skillSummary = $matching['skills'];
        $summaryFormula = $matching['summary_formula'];
        $shortFormula = $matching['short_formula'];
        $isWeighted = $matching['is_weighted'];
        $matchStatus = $matching['badge'];
        $badgeColor = $matching['badge_color'];
        $ringColor = $matching['ring_color'];

        // Check bookmark & application status
        $hasApplied = $user ? $user->hasAppliedTo($vacancy->id) : false;
        $isSaved = $user ? $user->hasSaved($vacancy->id) : false;
        $isVacancyAvailable = JobVacancy::active()->whereKey($vacancy->id)->exists();

        $existingApplication = $hasApplied
            ? $user->applications()->where('job_vacancy_id', $vacancy->id)->first()
            : null;

        // Similar vacancies in same category
        $relatedVacancies = JobVacancy::with('company')
            ->active()
            ->where('id', '!=', $vacancy->id)
            ->where('category', $vacancy->category)
            ->take(3)
            ->get();

        $candidateDocuments = $user ? $documentService->documentsFor($user) : [];
        $selectedDocumentPath = collect($candidateDocuments)->firstWhere('type', 'cv')['path']
            ?? ($candidateDocuments[0]['path'] ?? '');

        return view('kandidat.show', compact(
            'vacancy',
            'matchPercentage',
            'breakdown',
            'skillBreakdown',
            'accessibilitySummary',
            'skillSummary',
            'summaryFormula',
            'shortFormula',
            'isWeighted',
            'matchStatus',
            'badgeColor',
            'ringColor',
            'matching',
            'hasAccessibilityPreferences',
            'availableRecruitmentAccommodations',
            'hasApplied',
            'isSaved',
            'isVacancyAvailable',
            'existingApplication',
            'relatedVacancies',
            'candidateDocuments',
            'selectedDocumentPath'
        ));
    }
}
