<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserAccessibilityPreference;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DynamicPortalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_kandidat_can_upload_profile_avatar_and_see_it_in_navbar(): void
    {
        $kandidat = User::factory()->create([
            'name' => 'Nadia Test',
            'role' => 'kandidat',
            'status' => 'active',
        ]);

        $file = UploadedFile::fake()->image('nadia-avatar.webp', 300, 300);

        $response = $this->actingAs($kandidat)->post(route('kandidat.profil.update'), [
            '_section' => 'personal',
            'name' => 'Nadia Test',
            'full_name' => 'Nadia Test Lengkap',
            'skills_input' => 'Figma, UI/UX Design, Accessibility',
            'avatar' => $file,
        ]);

        $response->assertRedirect(route('kandidat.profil', ['tab' => 'personal']));
        $response->assertSessionHas('success');

        $kandidat->refresh();
        $this->assertNotNull($kandidat->avatar);
        $this->assertStringStartsWith('avatars/', $kandidat->avatar);
        Storage::disk('public')->assertExists($kandidat->avatar);
        $this->assertEquals(['Figma', 'UI/UX Design', 'Accessibility'], $kandidat->skills);

        $page = $this->actingAs($kandidat)->get(route('kandidat.home'));
        $page->assertOk();
        $page->assertSee($kandidat->avatar_url);
    }

    public function test_kandidat_avatar_rejects_invalid_file_type(): void
    {
        $kandidat = User::factory()->create([
            'role' => 'kandidat',
            'status' => 'active',
        ]);

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->actingAs($kandidat)->post(route('kandidat.profil.update'), [
            '_section' => 'personal',
            'name' => $kandidat->name,
            'avatar' => $invalidFile,
        ]);

        $response->assertSessionHasErrors('avatar');
        $kandidat->refresh();
        $this->assertNull($kandidat->avatar);
    }

    public function test_hrd_can_upload_profile_avatar_and_see_it_in_header(): void
    {
        $hrd = User::factory()->create([
            'name' => 'Dina Pratama',
            'role' => 'hrd',
            'status' => 'active',
        ]);

        CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Teknologi Inovatif',
            'industry' => 'Teknologi',
            'location' => 'Jakarta',
            'description' => 'Perusahaan inklusif',
        ]);

        $file = UploadedFile::fake()->image('hrd-photo.png', 250, 250);

        $response = $this->actingAs($hrd)->post(route('hrd.pengaturan.updateProfile'), [
            'company_name' => 'PT Teknologi Inovatif',
            'location' => 'Jakarta Selatan',
            'avatar' => $file,
        ]);

        $response->assertRedirect(route('hrd.pengaturan.index', ['tab' => 'profil']));
        $response->assertSessionHas('success');

        $hrd->refresh();
        $this->assertNotNull($hrd->avatar);
        $this->assertStringStartsWith('avatars/', $hrd->avatar);
        Storage::disk('public')->assertExists($hrd->avatar);

        $dash = $this->actingAs($hrd)->get(route('hrd.dashboard'));
        $dash->assertOk();
        $dash->assertSee($hrd->avatar_url);
        $dash->assertDontSee('images.unsplash.com');
    }

    public function test_notifications_are_database_driven_and_triggered_automatically(): void
    {
        $hrd = User::factory()->create(['name' => 'HRD Pemilik', 'role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Inklusi Jaya',
            'industry' => 'IT',
            'location' => 'Jakarta',
            'description' => 'Inklusif',
        ]);

        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'Product Designer',
            'description' => 'Desain produk aksesibel',
            'location' => 'Jakarta',
            'job_type' => 'hybrid',
            'category' => 'digital',
            'accessibility_tags' => ['ramp', 'sign_language'],
            'required_skills' => ['Figma', 'UI/UX Design'],
            'is_active' => true,
        ]);

        $kandidat = User::factory()->create([
            'name' => 'Siti Talenta',
            'full_name' => 'Siti Talenta',
            'role' => 'kandidat',
            'status' => 'active',
            'phone' => '+62 812 3456 7890',
            'city' => 'Bandung',
            'bio' => 'Desainer produk dengan pengalaman membuat layanan digital aksesibel.',
            'skills' => ['Figma', 'UI/UX Design', 'Accessibility'],
            'linkedin_url' => 'https://linkedin.com/in/siti-talenta',
        ]);
        UserAccessibilityPreference::create([
            'user_id' => $kandidat->id,
            'recruitment_accommodations' => ['remote_interview', 'extra_assessment_time'],
        ]);
        $resumePath = 'resumes/siti-cv.pdf';
        Storage::disk('public')->put($resumePath, '%PDF-1.4 Siti CV');
        $kandidat->forceFill([
            'resume_file' => $resumePath,
            'application_documents' => [[
                'type' => 'cv',
                'name' => 'CV Siti.pdf',
                'path' => $resumePath,
            ]],
        ])->save();

        // 1. Before any events, unread count is 0 and static '2 Baru' is gone
        $this->assertEquals(0, $hrd->unreadNotificationsCount());
        $this->assertEquals(0, $kandidat->unreadNotificationsCount());

        $kandidatPage = $this->actingAs($kandidat)->get(route('kandidat.home'));
        $kandidatPage->assertOk();
        $kandidatPage->assertDontSee('Berkas lamaran untuk UI/UX Designer di PT Tokopedia telah berhasil diajukan.');
        $kandidatPage->assertSee('Belum ada notifikasi baru untuk Anda.');

        $jobDetail = $this->actingAs($kandidat)->get(route('lowongan.show', $vacancy->id));
        $jobDetail->assertOk();
        $jobDetail->assertSee('CV Siti.pdf');
        $jobDetail->assertDontSee('CV Utama - Siti Talenta');

        // 2. Candidate applies -> creates 1 unread notification for HRD
        $applyRes = $this->actingAs($kandidat)->post(route('kandidat.lowongan.apply', $vacancy->id), [
            'resume_document_path' => $resumePath,
            'consent_agreement' => '1',
        ]);
        $applyRes->assertRedirect();

        $application = JobApplication::where('user_id', $kandidat->id)->where('job_vacancy_id', $vacancy->id)->firstOrFail();
        $this->assertSame('CV Siti.pdf', $application->resume_name);
        $this->assertSame($resumePath, $application->resume_document_path);

        $hrdModal = $this->actingAs($hrd)->getJson(route('hrd.pelamar.show', $application));
        $hrdModal->assertOk()
            ->assertJsonPath('resume_url', asset('storage/'.$resumePath))
            ->assertJsonPath('profile.email', $kandidat->email)
            ->assertJsonPath('profile.phone', '+62 812 3456 7890')
            ->assertJsonPath('profile.city', 'Bandung')
            ->assertJsonPath('profile.bio', 'Desainer produk dengan pengalaman membuat layanan digital aksesibel.')
            ->assertJsonPath('profile.skills.0', 'Figma')
            ->assertJsonPath('profile.linkedin_url', 'https://linkedin.com/in/siti-talenta')
            ->assertJsonPath('recruitment_accommodations.0', 'Wawancara jarak jauh (video atau telepon)')
            ->assertJsonPath('recruitment_accommodations.1', 'Waktu tambahan untuk tes atau asesmen');

        $hrdApplicantsPage = $this->actingAs($hrd)->get(route('hrd.pelamar.index'));
        $hrdApplicantsPage->assertOk()->assertSee('Profil Kandidat');

        $this->assertEquals(1, $hrd->unreadNotificationsCount());
        $hrdNotif = Notification::where('user_id', $hrd->id)->first();
        $this->assertNotNull($hrdNotif);
        $this->assertFalse($hrdNotif->is_read);
        $this->assertStringContainsString('Siti Talenta', $hrdNotif->title);

        // 3. HRD marks notification as read -> unread count drops to 0
        $markRes = $this->actingAs($hrd)->postJson(route('notifications.markRead', $hrdNotif->id));
        $markRes->assertOk()->assertJson([
            'success' => true,
            'unread_count' => 0,
        ]);

        $hrdNotif->refresh();
        $this->assertTrue($hrdNotif->is_read);
        $this->assertNotNull($hrdNotif->read_at);

        // 4. HRD updates applicant status -> creates 1 unread notification for Candidate
        $application = JobApplication::where('user_id', $kandidat->id)->first();
        $statusRes = $this->actingAs($hrd)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'interview',
            'interview_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d\TH:i'),
            'interview_method' => 'Zoom Meeting',
            'interview_link' => 'https://zoom.us/j/example-meeting',
        ]);
        $statusRes->assertRedirect();

        $this->assertEquals(1, $kandidat->unreadNotificationsCount());
        $candNotif = Notification::where('user_id', $kandidat->id)->first();
        $this->assertNotNull($candNotif);
        $this->assertStringContainsString('Wawancara', $candNotif->title);

        // 5. Another user cannot mark candidate's notification as read
        $this->actingAs($hrd)
            ->postJson(route('notifications.markRead', $candNotif->id))
            ->assertForbidden();

        // 6. Candidate marks all as read -> unread count drops to 0
        $this->actingAs($kandidat)
            ->postJson(route('notifications.markAllRead'))
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 0]);
        $this->assertEquals(0, $kandidat->unreadNotificationsCount());
    }

    public function test_candidate_cannot_apply_with_a_document_outside_their_profile(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Inklusi Jaya',
            'industry' => 'IT',
            'location' => 'Jakarta',
            'description' => 'Inklusif',
        ]);
        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'Product Designer',
            'description' => 'Desain produk aksesibel',
            'location' => 'Jakarta',
            'job_type' => 'hybrid',
            'category' => 'digital',
            'is_active' => true,
        ]);
        $candidate = User::factory()->create(['role' => 'kandidat', 'status' => 'active']);
        $ownedResumePath = 'resumes/owned-cv.pdf';
        Storage::disk('public')->put($ownedResumePath, '%PDF-1.4 owned CV');
        $candidate->forceFill([
            'resume_file' => $ownedResumePath,
            'application_documents' => [[
                'type' => 'cv',
                'name' => 'Owned CV.pdf',
                'path' => $ownedResumePath,
            ]],
        ])->save();

        $response = $this->actingAs($candidate)->post(route('kandidat.lowongan.apply', $vacancy->id), [
            'resume_document_path' => 'resumes/another-candidate.pdf',
            'consent_agreement' => '1',
        ]);

        $response->assertSessionHasErrors('resume_document_path');
        $this->assertDatabaseMissing('job_applications', [
            'user_id' => $candidate->id,
            'job_vacancy_id' => $vacancy->id,
        ]);
    }

    public function test_hrd_cannot_view_candidate_profile_for_another_company_application(): void
    {
        $owner = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $owner->id,
            'company_name' => 'PT Inklusi Jaya',
            'industry' => 'IT',
            'location' => 'Jakarta',
            'description' => 'Inklusif',
        ]);
        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'Product Designer',
            'description' => 'Desain produk aksesibel',
            'location' => 'Jakarta',
            'job_type' => 'hybrid',
            'category' => 'digital',
            'is_active' => true,
        ]);
        $candidate = User::factory()->create(['role' => 'kandidat', 'status' => 'active']);
        $application = JobApplication::create([
            'user_id' => $candidate->id,
            'job_vacancy_id' => $vacancy->id,
            'resume_name' => 'Candidate CV.pdf',
            'consent_agreement' => true,
            'status' => 'pending',
        ]);
        $otherCompanyHrd = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        CompanyProfile::create([
            'user_id' => $otherCompanyHrd->id,
            'company_name' => 'PT Perusahaan Lain',
            'industry' => 'IT',
            'location' => 'Bandung',
            'description' => 'Perusahaan lain',
        ]);

        $response = $this->actingAs($otherCompanyHrd)->getJson(route('hrd.pelamar.show', $application));

        $response->assertForbidden();
    }

    public function test_transparent_weighted_matching_engine_60_accessibility_40_skills(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Setara Tech',
            'industry' => 'Teknologi',
            'location' => 'Jakarta',
            'description' => 'Perusahaan inklusif',
            'accessibility_features' => [],
        ]);

        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'UI/UX Designer',
            'description' => 'Merancang UI/UX aksesibel',
            'location' => 'Jakarta',
            'job_type' => 'hybrid',
            'category' => 'digital',
            'accessibility_tags' => ['ramp', 'bisindo'], // satisfies wheelchair_access + sign_language (2/3)
            'required_skills' => ['Figma', 'UI/UX Design', 'Prototyping', 'WCAG'], // 4 skills
            'is_active' => true,
        ]);

        $kandidat = User::factory()->create([
            'name' => 'Andi Designer',
            'role' => 'kandidat',
            'status' => 'active',
            'skills' => ['Figma', 'UI/UX Design'], // matches 2/4 skills -> (2/4)*40 = 20%
        ]);

        UserAccessibilityPreference::create([
            'user_id' => $kandidat->id,
            'wheelchair_access' => true, // matched
            'sign_language' => true,     // matched
            'braille' => true,           // NOT matched -> 2/3 -> (2/3)*60 = 40%
        ]);

        // Expected total: 40% + 20% = 60%
        $service = app(MatchingService::class);
        $result = $service->calculateMatchPercentage($kandidat, $vacancy);

        $this->assertTrue($result['is_weighted']);
        $this->assertEquals(40, $result['accessibility']['score']);
        $this->assertEquals(2, $result['accessibility']['matched']);
        $this->assertEquals(3, $result['accessibility']['total']);
        $this->assertEquals(20, $result['skills']['score']);
        $this->assertEquals(2, $result['skills']['matched']);
        $this->assertEquals(4, $result['skills']['total']);
        $this->assertEquals(60, $result['percentage']);
        $this->assertStringContainsString('Fasilitas Aksesibilitas 2/3 terpenuhi (40%)', $result['summary_formula']);
        $this->assertStringContainsString('Kecocokan Skill 2/4 (20%)', $result['summary_formula']);

        // Candidate job detail page shows transparent breakdown
        $detailRes = $this->actingAs($kandidat)->get(route('lowongan.show', $vacancy->id));
        $detailRes->assertOk();
        $detailRes->assertSee('60%');
        $detailRes->assertSee('Fasilitas Aksesibilitas 2/3 terpenuhi (40%)');
        $detailRes->assertSee('Kecocokan Keahlian / Skill Tag');
        $detailRes->assertSee('Figma');
        $detailRes->assertSee('(Cocok)');
        $detailRes->assertSee('Prototyping');
        $detailRes->assertSee('(Belum Terpenuhi)');

        // Candidate home page shows score and transparent formula
        $homeRes = $this->actingAs($kandidat)->get(route('kandidat.home'));
        $homeRes->assertOk();
        $homeRes->assertSee('60% Cocok');
        $homeRes->assertSee('Aksesibilitas 2/3 (40%) + Skill 2/4 (20%)');

        // HRD applicants page and evaluation modal JSON show transparent breakdown
        $application = JobApplication::create([
            'user_id' => $kandidat->id,
            'job_vacancy_id' => $vacancy->id,
            'resume_name' => 'CV_Andi.pdf',
            'consent_agreement' => true,
            'status' => 'pending',
        ]);

        $hrdListRes = $this->actingAs($hrd)->get(route('hrd.pelamar.index'));
        $hrdListRes->assertOk();
        $hrdListRes->assertSee('60% Match');
        $hrdListRes->assertSee('Aksesibilitas 2/3 (40%) + Skill 2/4 (20%)');

        $hrdModalRes = $this->actingAs($hrd)->getJson(route('hrd.pelamar.show', $application));
        $hrdModalRes->assertOk()->assertJson([
            'id' => $application->id,
            'match_percentage' => 60,
            'is_weighted' => true,
            'accessibility' => [
                'weight' => 60,
                'matched' => 2,
                'total' => 3,
                'score' => 40,
            ],
            'skills_matching' => [
                'weight' => 40,
                'matched' => 2,
                'total' => 4,
                'score' => 20,
            ],
        ]);
    }

    public function test_job_detail_shows_all_candidate_preferences_without_calibration_dropdown(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Akses Penuh',
            'industry' => 'Teknologi',
            'location' => 'Jakarta',
            'description' => 'Inklusif',
        ]);

        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'Product Specialist',
            'description' => 'Posisi inklusif',
            'location' => 'Jakarta',
            'job_type' => 'hybrid',
            'category' => 'digital',
            'accessibility_tags' => ['ramp', 'bisindo', 'screen_reader'],
            'is_active' => true,
        ]);

        // Candidate has 5 preferences across multiple categories; 3 match -> 3/5 = 60%
        $kandidat = User::factory()->create(['role' => 'kandidat', 'status' => 'active']);
        UserAccessibilityPreference::create([
            'user_id' => $kandidat->id,
            'category' => 'fisik',
            'wheelchair_access' => true, // matched
            'sign_language' => true,     // matched
            'screen_reader' => true,     // matched
            'quiet_room' => true,        // unmatched
            'braille' => true,           // unmatched
        ]);

        $response = $this->actingAs($kandidat)->get(route('kandidat.lowongan.show', $vacancy->id));
        $response->assertOk();
        $response->assertDontSee('Profil Kalibrasi Kebutuhan');
        $response->assertDontSee('id="cat-selector"', false);
        $response->assertViewHas('matchPercentage', 60);
        $response->assertSee('60%');
        $response->assertSee('Akses Kursi Roda');
        $response->assertSee('Penerjemah Isyarat');
        $response->assertSee('Screen Reader Software');
        $response->assertSee('Ruang Tenang');
        $response->assertSee('Materi / Navigasi Braille');
    }

    public function test_job_detail_handles_candidate_with_empty_accessibility_preferences(): void
    {
        $hrd = User::factory()->create(['role' => 'hrd', 'status' => 'active']);
        $company = CompanyProfile::create([
            'user_id' => $hrd->id,
            'company_name' => 'PT Ramah Disabilitas',
            'industry' => 'Teknologi',
            'location' => 'Jakarta',
            'description' => 'Inklusif',
        ]);

        $vacancy = JobVacancy::create([
            'company_id' => $company->id,
            'title' => 'Quality Analyst',
            'description' => 'Posisi QA',
            'location' => 'Jakarta',
            'job_type' => 'remote',
            'category' => 'digital',
            'accessibility_tags' => ['screen_reader'],
            'is_active' => true,
        ]);

        $kandidatNoPrefs = User::factory()->create(['role' => 'kandidat', 'status' => 'active']);

        $response = $this->actingAs($kandidatNoPrefs)->get(route('kandidat.lowongan.show', $vacancy->id));
        $response->assertOk();
        $response->assertSee('Anda belum melengkapi preferensi aksesibilitas di profil Anda.');
        $response->assertSee('Lengkapi Profil Aksesibilitas');
    }
}
