<?php

namespace App\Services;

use App\Models\JobVacancy;
use App\Models\User;
use App\Models\UserAccessibilityPreference;
use Illuminate\Support\Str;

class MatchingService
{
    /**
     * Standard mapping of candidate accessibility preferences to job facility tags.
     */
    protected array $facilityMapping = [
        'wheelchair_access' => [
            'label' => 'Akses Kursi Roda',
            'tags' => ['wheelchair_access', 'ramp', 'lift', 'ramped_access', 'kursi_roda', 'akses_kursi_roda'],
            'icon' => 'wheelchair',
        ],
        'kursi_roda' => [
            'label' => 'Akses Kursi Roda',
            'tags' => ['wheelchair_access', 'ramp', 'lift', 'ramped_access', 'kursi_roda', 'akses_kursi_roda'],
            'icon' => 'wheelchair',
        ],
        'sign_language' => [
            'label' => 'Penerjemah Isyarat',
            'tags' => ['sign_language', 'interpreter', 'bisindo', 'bahasa_isyarat', 'layanan_penerjemah_isyarat', 'penerjemah_bahasa_isyarat'],
            'icon' => 'hands',
        ],
        'bisindo' => [
            'label' => 'Penerjemah Isyarat',
            'tags' => ['sign_language', 'interpreter', 'bisindo', 'bahasa_isyarat', 'layanan_penerjemah_isyarat', 'penerjemah_bahasa_isyarat'],
            'icon' => 'hands',
        ],
        'screen_reader' => [
            'label' => 'Screen Reader Software',
            'tags' => ['screen_reader', 'software_pembaca_layar', 'pembaca_layar', 'dukungan_pembaca_layar'],
            'icon' => 'screen-reader',
        ],
        'accessible_restroom' => [
            'label' => 'Toilet Ramah Disabilitas',
            'tags' => ['toilet_khusus', 'toilet_disabilitas', 'toilet_aksesibel', 'accessible_restroom', 'toilet_ramah_disabilitas'],
            'icon' => 'toilet',
        ],
        'toilet_disabilitas' => [
            'label' => 'Toilet Ramah Disabilitas',
            'tags' => ['toilet_khusus', 'toilet_disabilitas', 'toilet_aksesibel', 'accessible_restroom', 'toilet_ramah_disabilitas'],
            'icon' => 'toilet',
        ],
        'quiet_room' => [
            'label' => 'Ruang Tenang (Quiet Room)',
            'tags' => ['ruang_tenang', 'quiet_room', 'ruang_tenang_neurodiverse', 'ruang_sensori_tenang_quiet_room'],
            'icon' => 'sun',
        ],
        'flexible_hours' => [
            'label' => 'Jam Kerja Fleksibel',
            'tags' => ['wfh_fleksibel', 'jam_fleksibel', 'flexible_hours', 'fleksibel', 'kerja_fleksibel_wfh_adaptif'],
            'icon' => 'clock',
        ],
        'jam_fleksibel' => [
            'label' => 'Jam Kerja Fleksibel',
            'tags' => ['wfh_fleksibel', 'jam_fleksibel', 'flexible_hours', 'fleksibel', 'kerja_fleksibel_wfh_adaptif'],
            'icon' => 'clock',
        ],
        'adjustable_desk' => [
            'label' => 'Meja Kerja Adjustable',
            'tags' => ['meja_adjustable', 'adjustable_desk', 'sit_to_stand', 'meja_kerja_adjustable'],
            'icon' => 'table',
        ],
        'meja_adjustable' => [
            'label' => 'Meja Kerja Adjustable',
            'tags' => ['meja_adjustable', 'adjustable_desk', 'sit_to_stand', 'meja_kerja_adjustable'],
            'icon' => 'table',
        ],
        'accessible_parking' => [
            'label' => 'Parkir Khusus Disabilitas',
            'tags' => ['parkir_disabilitas', 'accessible_parking', 'parkir_khusus_disabilitas'],
            'icon' => 'parking',
        ],
        'parkir_disabilitas' => [
            'label' => 'Parkir Khusus Disabilitas',
            'tags' => ['parkir_disabilitas', 'accessible_parking', 'parkir_khusus_disabilitas'],
            'icon' => 'parking',
        ],
        'text_to_speech' => [
            'label' => 'Text-to-Speech',
            'tags' => ['text_to_speech', 'text_to_speech_software', 'tts'],
            'icon' => 'speaker',
        ],
        'closed_captioning' => [
            'label' => 'Closed Captioning / Live Captions',
            'tags' => ['closed_captioning', 'live_captions', 'captions', 'subtitle_support'],
            'icon' => 'captions',
        ],
        'remote_work' => [
            'label' => 'Kerja Jarak Jauh / WFH',
            'tags' => ['remote_work', 'remote', 'wfh', 'wfh_fleksibel', 'work_from_home', 'kerja_fleksibel_wfh_adaptif'],
            'icon' => 'home',
        ],
        'screen_magnification' => [
            'label' => 'Pembesaran Layar',
            'tags' => ['screen_magnification', 'screen_zoom', 'magnifier', 'pembesaran_layar'],
            'icon' => 'zoom',
        ],
        'braille' => [
            'label' => 'Materi / Navigasi Braille',
            'tags' => ['braille', 'materi_navigasi_braille', 'dokumentasi_navigasi_braille', 'navigasi_braille'],
            'icon' => 'braille',
        ],
        'high_contrast' => [
            'label' => 'Mode Kontras Tinggi',
            'tags' => ['high_contrast', 'mode_kontras_tinggi'],
            'icon' => 'contrast',
        ],
    ];

    /**
     * Calculate transparent weighted matching score (60% Accessibility + 40% Skills)
     * and full item-by-item breakdown for both HRD and Candidate views.
     */
    public function calculateMatchPercentage(?User $user, JobVacancy $vacancy, ?string $categoryOverride = null): array
    {
        $jobTags = $this->resolveJobFacilityTags($vacancy);
        $userPreferences = $this->resolveUserPreferences($user, $categoryOverride, $vacancy);

        // 1. Accessibility Component (Weight: 60%)
        $accessibilityBreakdown = [];
        $matchedFacilities = 0;
        $totalFacilities = count($userPreferences);

        foreach ($userPreferences as $prefKey => $meta) {
            $isAvailable = false;
            $tagsToCheck = $meta['tags'] ?? [$prefKey];

            foreach ($tagsToCheck as $tag) {
                if (in_array(strtolower((string) $tag), $jobTags, true)) {
                    $isAvailable = true;
                    break;
                }
            }

            if ($isAvailable) {
                $matchedFacilities++;
            }

            $accessibilityBreakdown[] = [
                'key' => $prefKey,
                'feature' => $meta['label'] ?? ucwords(str_replace('_', ' ', (string) $prefKey)),
                'status' => $isAvailable ? 'Tersedia' : 'Tidak Disebutkan',
                'is_available' => $isAvailable,
                'icon' => $meta['icon'] ?? 'check-circle',
            ];
        }

        // 2. Skill / Qualification Tag Component (Weight: 40%)
        $jobSkills = $this->resolveJobSkills($vacancy);
        $candidateSkills = $this->resolveCandidateSkills($user);
        $candidateSkillsLower = array_map(fn (string $s): string => strtolower(trim($s)), $candidateSkills);

        $skillBreakdown = [];
        $matchedSkills = 0;
        $totalSkills = count($jobSkills);

        foreach ($jobSkills as $jobSkill) {
            $isMatched = in_array(strtolower(trim($jobSkill)), $candidateSkillsLower, true);

            if ($isMatched) {
                $matchedSkills++;
            }

            $skillBreakdown[] = [
                'skill' => $jobSkill,
                'status' => $isMatched ? 'Cocok' : 'Belum Terpenuhi',
                'is_matched' => $isMatched,
            ];
        }

        // 3. Weighted Formula Calculation
        $isWeighted = $totalSkills > 0;

        if ($isWeighted) {
            $accessibilityRatio = $totalFacilities > 0 ? ($matchedFacilities / $totalFacilities) : 1.0;
            $skillRatio = $matchedSkills / $totalSkills;

            $accessibilityScore = (int) round($accessibilityRatio * 60);
            $skillScore = (int) round($skillRatio * 40);
            $percentage = (int) min(100, max(0, $accessibilityScore + $skillScore));

            $summaryFormula = "Fasilitas Aksesibilitas {$matchedFacilities}/{$totalFacilities} terpenuhi ({$accessibilityScore}%) + Kecocokan Skill {$matchedSkills}/{$totalSkills} ({$skillScore}%)";
            $shortFormula = "Aksesibilitas {$matchedFacilities}/{$totalFacilities} ({$accessibilityScore}%) + Skill {$matchedSkills}/{$totalSkills} ({$skillScore}%)";
        } else {
            // Pure accessibility fallback when a vacancy has no required_skills tags defined
            $accessibilityRatio = $totalFacilities > 0 ? ($matchedFacilities / $totalFacilities) : 1.0;
            $accessibilityScore = (int) round($accessibilityRatio * 100);
            $skillScore = 0;
            $percentage = $accessibilityScore;

            $summaryFormula = "Fasilitas Aksesibilitas {$matchedFacilities}/{$totalFacilities} terpenuhi ({$accessibilityScore}%)";
            $shortFormula = "Aksesibilitas {$matchedFacilities}/{$totalFacilities} terpenuhi ({$accessibilityScore}%)";
        }

        // 4. Status Badge, Colors & Summary Message
        if ($percentage >= 90) {
            $badge = 'Sangat Cocok';
            $badgeColor = 'text-emerald-700 bg-emerald-50 border-emerald-200';
            $ringColor = '#10B981';
            $summaryText = 'Fasilitas aksesibilitas dan keahlian Anda sangat selaras dengan kebutuhan lowongan ini.';
        } elseif ($percentage >= 70) {
            $badge = 'Cocok';
            $badgeColor = 'text-blue-700 bg-blue-50 border-blue-200';
            $ringColor = '#2563EB';
            $summaryText = 'Sebagian besar kebutuhan aksesibilitas dan keahlian utama Anda sesuai dengan lowongan ini.';
        } else {
            $badge = 'Cukup Cocok';
            $badgeColor = 'text-amber-700 bg-amber-50 border-amber-200';
            $ringColor = '#F59E0B';
            $summaryText = 'Terdapat beberapa aspek fasilitas atau skill yang belum terpenuhi; akomodasi tambahan dapat dikoordinasikan.';
        }

        $matchedPrimary = [];
        $unmatchedPrimary = [];
        foreach ($accessibilityBreakdown as $item) {
            if ($item['is_available']) {
                $matchedPrimary[] = ['label' => $item['feature']];
            } else {
                $unmatchedPrimary[] = ['label' => $item['feature']];
            }
        }

        $allFacilities = JobVacancy::availableFacilities();
        $extraFacilities = [];
        foreach ($jobTags as $t) {
            if (isset($allFacilities[$t])) {
                $extraFacilities[] = $allFacilities[$t];
            }
        }

        $candidateCategory = $categoryOverride ?: ($user?->accessibilityPreference?->category ?: ($user?->accessibility_category ?: ($vacancy->category ?: 'fisik')));

        return [
            'percentage' => $percentage,
            'badge' => $badge,
            'badge_color' => $badgeColor,
            'ring_color' => $ringColor,
            'summary_text' => $summaryText,
            'summary_formula' => $summaryFormula,
            'short_formula' => $shortFormula,
            'is_weighted' => $isWeighted,
            'accessibility' => [
                'weight' => $isWeighted ? 60 : 100,
                'matched' => $matchedFacilities,
                'total' => $totalFacilities,
                'score' => $accessibilityScore,
                'breakdown' => $accessibilityBreakdown,
            ],
            'skills' => [
                'weight' => $isWeighted ? 40 : 0,
                'matched' => $matchedSkills,
                'total' => $totalSkills,
                'score' => $skillScore,
                'breakdown' => $skillBreakdown,
                'candidate_skills' => $candidateSkills,
                'job_skills' => $jobSkills,
            ],
            'breakdown' => $accessibilityBreakdown,
            'system_breakdown' => $accessibilityBreakdown,
            'candidate_category' => $candidateCategory,
            'matched_primary' => $matchedPrimary,
            'unmatched_primary' => $unmatchedPrimary,
            'extra_facilities' => $extraFacilities,
        ];
    }

    /**
     * Collect normalized facility tags from vacancy JSON tags, relational pivot, and company profile.
     */
    protected function resolveJobFacilityTags(JobVacancy $vacancy): array
    {
        $jobTags = array_map('strtolower', (array) ($vacancy->accessibility_tags ?? []));

        if ($vacancy->relationLoaded('facilities') || $vacancy->facilities()->exists()) {
            foreach ($vacancy->facilities as $dbFacility) {
                $jobTags[] = strtolower($dbFacility->name);
                $jobTags[] = strtolower(Str::slug($dbFacility->name, '_'));
            }
        }

        if ($vacancy->company && is_array($vacancy->company->accessibility_features)) {
            foreach ($vacancy->company->accessibility_features as $feat) {
                $jobTags[] = strtolower((string) $feat);
            }
        }

        return array_values(array_unique($jobTags));
    }

    /**
     * Resolve clean array of required skill tags from JobVacancy.
     *
     * @return array<int, string>
     */
    protected function resolveJobSkills(JobVacancy $vacancy): array
    {
        $raw = $vacancy->required_skills;
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item): string => trim((string) $item),
            $raw
        )));
    }

    /**
     * Resolve clean array of candidate skills from User.
     *
     * @return array<int, string>
     */
    protected function resolveCandidateSkills(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $raw = $user->skills;
        if (! is_array($raw) || empty($raw)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item): string => trim((string) $item),
            $raw
        )));
    }

    /**
     * Resolve candidate's preferences from UserAccessibilityPreference relation or fallback.
     */
    protected function resolveUserPreferences(?User $user, ?string $categoryOverride, JobVacancy $vacancy): array
    {
        if ($categoryOverride) {
            $dummyPref = new UserAccessibilityPreference(['category' => strtolower($categoryOverride)]);

            return $dummyPref->getActivePreferencesWithMetadata();
        }

        if ($user && $user->accessibilityPreference) {
            $relationPreferences = $user->accessibilityPreference->getActivePreferencesWithMetadata();
            if (! empty($relationPreferences)) {
                return $relationPreferences;
            }
        }

        $category = strtolower($user?->accessibility_category ?: ($vacancy->category ?: 'fisik'));
        $rawPrefs = $user?->accessibility_preferences ?? [];

        if (! empty($rawPrefs) && is_array($rawPrefs)) {
            $resolved = [];
            foreach ($rawPrefs as $key) {
                if (isset($this->facilityMapping[$key])) {
                    $resolved[$key] = $this->facilityMapping[$key];
                } else {
                    $resolved[$key] = [
                        'label' => ucwords(str_replace('_', ' ', (string) $key)),
                        'tags' => [(string) $key],
                        'icon' => 'check-circle',
                    ];
                }
            }

            if (! empty($resolved)) {
                return $resolved;
            }
        }

        $dummyPref = new UserAccessibilityPreference(['category' => $category]);

        return $dummyPref->getActivePreferencesWithMetadata();
    }
}
