<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HrdFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $hrUser;

    protected CompanyProfile $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrUser = User::where('email', 'hrd@teknologiinovatif.test')->first()
            ?? User::where('role', 'hrd')->first();
        $this->company = $this->hrUser->companyProfile;
    }

    public function test_guest_cannot_access_hrd_portal(): void
    {
        $response = $this->get('/hrd/dashboard');
        $response->assertRedirect('/hrd/login');
    }

    public function test_kandidat_cannot_access_hrd_portal(): void
    {
        $kandidat = User::where('role', 'kandidat')->first();

        $response = $this->actingAs($kandidat)->get('/hrd/dashboard');
        $response->assertRedirect('/');
        $response->assertSessionHas('error');
    }

    public function test_hrd_can_access_dashboard_overview(): void
    {
        $response = $this->actingAs($this->hrUser)->get('/hrd/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Ringkasan');
        $response->assertSee('Lowongan aktif');
        $response->assertSee('Lamaran masuk dalam periode');
        $response->assertSee('Menunggu ditinjau');
        $response->assertSee('Fasilitas terisi');
        $response->assertSee('Aktivitas pelamar');
        $response->assertSee('PT Teknologi Inovatif');
    }

    public function test_dashboard_filters_applications_and_activity_by_selected_dates(): void
    {
        $vacancy = JobVacancy::create([
            'company_id' => $this->company->id,
            'title' => 'Date Filter Test Vacancy',
            'description' => 'Vacancy for dashboard date filter coverage.',
            'location' => 'Jakarta',
            'job_type' => 'Full-Time',
            'category' => 'digital',
            'is_active' => true,
        ]);

        $applications = [
            ['name' => 'Application At Range Start', 'created_at' => '2099-01-01 00:00:00'],
            ['name' => 'Application At Range End', 'created_at' => '2099-01-05 23:59:59'],
            ['name' => 'Application Outside Range', 'created_at' => '2098-12-31 23:59:59'],
        ];

        foreach ($applications as $applicationData) {
            $candidate = User::factory()->create([
                'name' => $applicationData['name'],
                'role' => 'kandidat',
            ]);
            $application = JobApplication::create([
                'user_id' => $candidate->id,
                'job_vacancy_id' => $vacancy->id,
                'resume_name' => 'CV_'.$candidate->id.'.pdf',
                'consent_agreement' => true,
                'status' => 'pending',
            ]);
            $application->created_at = Carbon::parse($applicationData['created_at']);
            $application->save();
        }

        $response = $this->actingAs($this->hrUser)->get(route('hrd.dashboard', [
            'from' => '2099-01-01',
            'to' => '2099-01-05',
        ]));

        $response->assertOk()
            ->assertViewHas('periodApplicantsCount', 2)
            ->assertSee('value="2099-01-01"', false)
            ->assertSee('value="2099-01-05"', false)
            ->assertSee('Lamaran masuk: 1 Januari 2099 – 5 Januari 2099')
            ->assertSee('Application At Range Start')
            ->assertSee('Application At Range End')
            ->assertDontSee('Application Outside Range');
    }

    public function test_dashboard_shows_validation_error_for_reversed_date_range(): void
    {
        $response = $this->followingRedirects()
            ->actingAs($this->hrUser)
            ->get(route('hrd.dashboard', [
                'from' => '2099-01-05',
                'to' => '2099-01-01',
            ]));

        $response->assertOk()
            ->assertSee('Tanggal akhir harus sama dengan atau sesudah tanggal mulai.')
            ->assertSee('value="2099-01-05"', false)
            ->assertSee('value="2099-01-01"', false);
    }

    public function test_hrd_can_view_vacancies_management_page(): void
    {
        $response = $this->actingAs($this->hrUser)->get('/hrd/lowongan');

        $response->assertStatus(200);
        $response->assertSee('Kelola Lowongan Kerja');
        $response->assertSee('UI/UX Designer');
        $response->assertSee('Semua');
        $response->assertSee('Aktif');
        $response->assertSee('Kedaluwarsa');
        $response->assertSee('Terjadwal');
        $response->assertSee('name="starts_at"', false);
        $response->assertSee('name="deadline"', false);
    }

    public function test_hrd_create_form_includes_publication_timeline_fields(): void
    {
        $response = $this->actingAs($this->hrUser)->get(route('hrd.lowongan.create'));

        $response->assertOk()
            ->assertSee('Jadwal Publikasi')
            ->assertSee('name="starts_at"', false)
            ->assertSee('name="deadline"', false);
    }

    public function test_hrd_can_create_and_publish_new_vacancy(): void
    {
        $data = [
            'title' => 'Accessibility QA Specialist',
            'job_type' => 'Full-Time',
            'location' => 'Jakarta, Hybrid',
            'salary_estimate' => 'Rp 10-15 juta / bulan',
            'description' => 'Menguji kompatibilitas software dengan standar WCAG 2.1.',
            'qualifications' => 'Memiliki pemahaman mendalam tentang assistive technology.',
            'accessibility_tags' => ['kursi_roda', 'screen_reader'],
            'starts_at' => now()->subMinute()->format('Y-m-d\TH:i'),
            'deadline' => now()->addDays(30)->format('Y-m-d\TH:i'),
            'action' => 'publish',
        ];

        $response = $this->actingAs($this->hrUser)->post('/hrd/lowongan', $data);

        $response->assertRedirect('/hrd/lowongan');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('job_vacancies', [
            'company_id' => $this->company->id,
            'title' => 'Accessibility QA Specialist',
            'is_active' => true,
        ]);

        // Verifikasi lowongan langsung tampil di pencarian publik kandidat
        $candidateResponse = $this->get('/');
        $candidateResponse->assertSee('Accessibility QA Specialist');
    }

    public function test_published_vacancy_is_available_only_during_its_configured_timeline(): void
    {
        $startsAt = now()->addHours(2)->startOfMinute();
        $deadline = $startsAt->copy()->addHours(4);

        $this->actingAs($this->hrUser)->post(route('hrd.lowongan.store'), [
            'title' => 'Scheduled Accessibility Role',
            'job_type' => 'Full-Time',
            'location' => 'Jakarta',
            'description' => 'Lowongan dengan periode tayang terjadwal.',
            'starts_at' => $startsAt->format('Y-m-d\TH:i'),
            'deadline' => $deadline->format('Y-m-d\TH:i'),
            'action' => 'publish',
        ])->assertRedirect(route('hrd.lowongan.index'));

        $vacancy = $this->company->vacancies()->where('title', 'Scheduled Accessibility Role')->firstOrFail();
        $this->assertSame($startsAt->toDateTimeString(), $vacancy->starts_at->toDateTimeString());
        $this->assertSame($deadline->toDateTimeString(), $vacancy->deadline->toDateTimeString());

        $managementResponse = $this->get(route('hrd.lowongan.index'));
        $managementResponse->assertSee('Scheduled Accessibility Role')
            ->assertSee('Terjadwal')
            ->assertSee($startsAt->format('j M Y H:i'));

        $vacancyUrl = route('kandidat.lowongan.show', $vacancy);
        $homeUrl = route('kandidat.home', ['q' => 'Scheduled Accessibility Role']);

        try {
            $this->get($homeUrl)->assertDontSee($vacancyUrl);

            $this->travelTo($startsAt->copy()->addMinute());
            $this->get($homeUrl)->assertSee($vacancyUrl);

            $this->travelTo($deadline->copy()->addMinute());
            $this->get($homeUrl)->assertDontSee($vacancyUrl);

            $candidate = User::where('role', 'kandidat')->firstOrFail();
            $response = $this->actingAs($candidate)
                ->from($vacancyUrl)
                ->post(route('kandidat.lowongan.apply', $vacancy));

            $response->assertRedirect($vacancyUrl)
                ->assertSessionHas('error');
            $this->assertDatabaseMissing('job_applications', [
                'job_vacancy_id' => $vacancy->id,
                'user_id' => $candidate->id,
            ]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_publishing_requires_a_start_and_end_time(): void
    {
        $response = $this->actingAs($this->hrUser)->post(route('hrd.lowongan.store'), [
            'title' => 'Missing Timeline Role',
            'job_type' => 'Full-Time',
            'location' => 'Jakarta',
            'description' => 'Lowongan tanpa jadwal.',
            'action' => 'publish',
        ]);

        $response->assertSessionHasErrors(['starts_at', 'deadline']);
        $this->assertDatabaseMissing('job_vacancies', [
            'company_id' => $this->company->id,
            'title' => 'Missing Timeline Role',
        ]);
    }

    public function test_publishing_rejects_an_end_time_before_the_start_time(): void
    {
        $startsAt = now()->addHours(2)->startOfMinute();

        $response = $this->actingAs($this->hrUser)->post(route('hrd.lowongan.store'), [
            'title' => 'Invalid Timeline Role',
            'job_type' => 'Full-Time',
            'location' => 'Jakarta',
            'description' => 'Lowongan dengan batas akhir yang tidak valid.',
            'starts_at' => $startsAt->format('Y-m-d\TH:i'),
            'deadline' => $startsAt->copy()->subMinute()->format('Y-m-d\TH:i'),
            'action' => 'publish',
        ]);

        $response->assertSessionHasErrors('deadline');
        $this->assertDatabaseMissing('job_vacancies', [
            'company_id' => $this->company->id,
            'title' => 'Invalid Timeline Role',
        ]);
    }

    public function test_edit_rejects_an_end_time_before_the_start_time_and_shows_the_error(): void
    {
        $vacancy = $this->company->vacancies()->firstOrFail();
        $startsAt = now()->addHours(2)->startOfMinute();

        $response = $this->actingAs($this->hrUser)
            ->from(route('hrd.lowongan.index'))
            ->followingRedirects()
            ->put(route('hrd.lowongan.update', $vacancy), [
                'title' => $vacancy->title,
                'job_type' => $vacancy->job_type,
                'starts_at' => $startsAt->format('Y-m-d\TH:i'),
                'deadline' => $startsAt->copy()->subMinute()->format('Y-m-d\TH:i'),
            ]);

        $response->assertOk()
            ->assertSee('Tanggal akhir harus setelah tanggal mulai.');
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'starts_at' => $vacancy->starts_at?->toDateTimeString(),
        ]);
    }

    public function test_hrd_can_save_vacancy_as_draft(): void
    {
        $data = [
            'title' => 'Draft Inklusif Role',
            'job_type' => 'Part-Time',
            'location' => 'Bandung, Remote',
            'description' => 'Posisi draft yang belum dipublikasikan.',
            'action' => 'draft',
        ];

        $response = $this->actingAs($this->hrUser)->post('/hrd/lowongan', $data);

        $response->assertRedirect('/hrd/lowongan');

        $this->assertDatabaseHas('job_vacancies', [
            'company_id' => $this->company->id,
            'title' => 'Draft Inklusif Role',
            'is_active' => false,
        ]);
    }

    public function test_hrd_can_edit_existing_vacancy(): void
    {
        $vacancy = $this->company->vacancies()->first();
        $startsAt = now()->subMinute()->startOfMinute();
        $deadline = now()->addDays(14)->startOfMinute();

        $response = $this->actingAs($this->hrUser)->put("/hrd/lowongan/{$vacancy->id}", [
            'title' => 'Senior UI/UX Inklusif Specialist',
            'job_type' => 'Hybrid',
            'salary_estimate' => 'Rp 12-18 juta / bulan',
            'accessibility_tags' => ['kursi_roda', 'bisindo', 'ruang_tenang'],
            'starts_at' => $startsAt->format('Y-m-d\TH:i'),
            'deadline' => $deadline->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect('/hrd/lowongan');
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'title' => 'Senior UI/UX Inklusif Specialist',
            'starts_at' => $startsAt->toDateTimeString(),
            'deadline' => $deadline->toDateTimeString(),
        ]);
    }

    public function test_hrd_can_toggle_vacancy_active_status(): void
    {
        $vacancy = $this->company->vacancies()->where('is_active', true)->first();

        $response = $this->actingAs($this->hrUser)->post("/hrd/lowongan/{$vacancy->id}/toggle-status");

        $response->assertRedirect('/hrd/lowongan');
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'is_active' => false,
        ]);
    }

    public function test_hrd_cannot_reactivate_a_draft_without_a_valid_timeline(): void
    {
        $vacancy = $this->company->vacancies()->create([
            'title' => 'Draft Without Timeline',
            'description' => 'Draf yang belum dijadwalkan.',
            'location' => 'Jakarta',
            'job_type' => 'Full-Time',
            'category' => 'digital',
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->hrUser)
            ->from(route('hrd.lowongan.index'))
            ->post(route('hrd.lowongan.toggle-status', $vacancy));

        $response->assertRedirect(route('hrd.lowongan.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'is_active' => false,
        ]);
    }

    public function test_hrd_can_view_applicants_list(): void
    {
        $response = $this->actingAs($this->hrUser)->get('/hrd/pelamar');

        $response->assertStatus(200);
        $response->assertSee('Kelola Pelamar Kerja');
        $response->assertSee('Tinjau Pelamar');
        $response->assertSee('Ubah Status');
    }

    public function test_hrd_can_update_applicant_status(): void
    {
        $application = JobApplication::whereHas('jobVacancy', function ($q) {
            $q->where('company_id', $this->company->id);
        })->first();

        $response = $this->actingAs($this->hrUser)->post("/hrd/pelamar/{$application->id}/status", [
            'application_id' => $application->id,
            'status' => 'interview',
            'interview_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d\TH:i'),
            'interview_method' => 'Zoom Meeting',
            'interview_link' => 'https://zoom.us/j/example-meeting',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'interview',
        ]);
    }

    public function test_hrd_cannot_modify_other_company_vacancy(): void
    {
        $otherCompany = CompanyProfile::where('id', '!=', $this->company->id)->first();
        $otherVacancy = $otherCompany->vacancies()->first();

        if ($otherVacancy) {
            $response = $this->actingAs($this->hrUser)->put("/hrd/lowongan/{$otherVacancy->id}", [
                'title' => 'Hacked Title',
                'job_type' => 'Full-Time',
            ]);

            $response->assertStatus(403);
        }
    }

    public function test_hrd_can_upload_and_view_company_logo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('company-logos/old-logo.png', 'old logo');
        $this->company->update(['logo_path' => 'storage/company-logos/old-logo.png']);

        $response = $this->actingAs($this->hrUser)->post(route('hrd.pengaturan.updateProfile'), [
            'company_name' => $this->company->company_name,
            'location' => $this->company->location,
            'company_logo' => UploadedFile::fake()->image('company-logo.png'),
        ]);

        $response->assertRedirect(route('hrd.pengaturan.index', ['tab' => 'profil']));

        $this->company->refresh();
        $this->assertStringStartsWith('storage/company-logos/', $this->company->logo_path);
        $this->assertDatabaseHas('company_profiles', [
            'id' => $this->company->id,
            'logo_path' => $this->company->logo_path,
        ]);
        Storage::disk('public')->assertExists(substr($this->company->logo_path, strlen('storage/')));
        Storage::disk('public')->assertMissing('company-logos/old-logo.png');

        $this->get(route('hrd.pengaturan.index', ['tab' => 'profil']))
            ->assertOk()
            ->assertSee($this->company->logo_url, false);
    }

    public function test_hrd_settings_show_company_initials_when_logo_is_missing(): void
    {
        $this->company->update(['logo_path' => null]);

        $this->actingAs($this->hrUser)
            ->get(route('hrd.pengaturan.index', ['tab' => 'profil']))
            ->assertOk()
            ->assertSee('TI');
    }

    public function test_bundled_demo_company_logo_is_used_when_logo_path_is_empty(): void
    {
        $gojek = CompanyProfile::where('company_name', 'like', '%Gojek%')->firstOrFail();
        $gojek->update(['logo_path' => null]);

        $this->assertSame(
            asset('images/company-logos/gojek.svg'),
            $gojek->fresh()->logo_url
        );
    }

    public function test_hrd_cannot_upload_svg_company_logo(): void
    {
        Storage::fake('public');

        $response = $this->from(route('hrd.pengaturan.index', ['tab' => 'profil']))
            ->actingAs($this->hrUser)
            ->post(route('hrd.pengaturan.updateProfile'), [
                'company_name' => $this->company->company_name,
                'location' => $this->company->location,
                'company_logo' => UploadedFile::fake()->create('company-logo.svg', 1, 'image/svg+xml'),
            ]);

        $response->assertRedirect(route('hrd.pengaturan.index', ['tab' => 'profil']))
            ->assertSessionHasErrors('company_logo');
        $this->assertNull($this->company->fresh()->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles('company-logos'));
    }

    public function test_hrd_can_update_company_profile_and_facilities(): void
    {
        $response = $this->actingAs($this->hrUser)->post('/hrd/pengaturan/profil', [
            'company_name' => 'PT Teknologi Inovatif Nusantara',
            'location' => 'Jakarta Selatan, DKI Jakarta',
            'phone' => '021-99887766',
            'website' => 'https://teknologiinovatif.id',
        ]);

        $response->assertRedirect('/hrd/pengaturan?tab=profil');
        $this->assertDatabaseHas('company_profiles', [
            'id' => $this->company->id,
            'company_name' => 'PT Teknologi Inovatif Nusantara',
            'phone' => '021-99887766',
        ]);

        // Update facilities
        $facilitiesResponse = $this->actingAs($this->hrUser)->post('/hrd/pengaturan/fasilitas', [
            'facilities' => [
                'kursi_roda',
                'toilet_disabilitas',
                'meja_adjustable',
                'parkir_disabilitas',
                'bisindo',
                'screen_reader',
                'text_to_speech',
                'closed_captioning',
                'braille',
                'high_contrast',
                'screen_magnification',
                'ruang_tenang',
                'jam_fleksibel',
                'remote_work',
            ],
            'recruitment_accommodations' => [
                'remote_interview',
                'sign_language_interpreter',
                'extra_assessment_time',
                'accessible_assessment_format',
            ],
        ]);

        $facilitiesResponse->assertRedirect('/hrd/pengaturan?tab=fasilitas');
        $this->assertSame([
            'kursi_roda',
            'toilet_disabilitas',
            'meja_adjustable',
            'parkir_disabilitas',
            'bisindo',
            'screen_reader',
            'text_to_speech',
            'closed_captioning',
            'braille',
            'high_contrast',
            'screen_magnification',
            'ruang_tenang',
            'jam_fleksibel',
            'remote_work',
        ], $this->company->fresh()->accessibility_features);
        $this->assertSame([
            'remote_interview',
            'sign_language_interpreter',
            'extra_assessment_time',
            'accessible_assessment_format',
        ], $this->company->fresh()->recruitment_accommodations);
    }

    public function test_hrd_facility_settings_cover_candidate_accessibility_needs(): void
    {
        $response = $this->actingAs($this->hrUser)
            ->get(route('hrd.pengaturan.index', ['tab' => 'fasilitas']));

        $response->assertOk()
            ->assertSee('Meja Kerja Adjustable (Sit-to-Stand)')
            ->assertSee('Parkir Khusus Disabilitas')
            ->assertSee('Dukungan Text-to-Speech')
            ->assertSee('Closed Captioning / Live Captions')
            ->assertSee('Materi atau Navigasi Braille')
            ->assertSee('Mode Kontras Tinggi')
            ->assertSee('Pembesaran Layar')
            ->assertSee('Jam Kerja Fleksibel')
            ->assertSee('Kerja Jarak Jauh / WFH')
            ->assertSee('Wawancara jarak jauh (video atau telepon)')
            ->assertSee('Waktu tambahan untuk tes atau asesmen')
            ->assertSee('dari 14 fasilitas kerja dipilih')
            ->assertSee('dari 4 dukungan rekrutmen dipilih');
    }

    public function test_hrd_cannot_save_unknown_recruitment_accommodation(): void
    {
        $existingAccommodations = $this->company->recruitment_accommodations;

        $response = $this->from(route('hrd.pengaturan.index', ['tab' => 'fasilitas']))
            ->actingAs($this->hrUser)
            ->post(route('hrd.pengaturan.updateFacilities'), [
                'recruitment_accommodations' => ['unsupported_option'],
            ]);

        $response->assertSessionHasErrors('recruitment_accommodations.0');
        $this->assertSame($existingAccommodations, $this->company->fresh()->recruitment_accommodations);
    }
}
