<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HrdPortalTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $hrdUser;

    protected CompanyProfile $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrdUser = User::where('email', 'hrd@kerjasetara.id')->first() ?? User::factory()->create([
            'name' => 'Budi HRD',
            'email' => 'hrd@kerjasetara.id',
            'role' => 'hrd',
            'password' => Hash::make('password'),
        ]);

        $this->company = $this->hrdUser->companyProfile ?? CompanyProfile::create([
            'user_id' => $this->hrdUser->id,
            'company_name' => 'PT Solusi Inklusif Indonesia',
            'industry' => 'Teknologi Informasi',
            'location' => 'Jakarta Selatan',
            'description' => 'Profil perusahaan inklusif.',
            'accessibility_features' => ['ramp', 'toilet_khusus', 'screen_reader'],
            'is_inclusive_certified' => true,
        ]);
    }

    public function test_hrd_can_login_via_main_login_and_redirects_to_hrd_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'hrd@kerjasetara.id',
            'password' => 'password',
            'role' => 'hrd',
        ]);

        $response->assertRedirect(route('hrd.dashboard'));
        $this->assertAuthenticatedAs($this->hrdUser);
    }

    public function test_hrd_with_role_company_can_login_and_access_hrd_dashboard(): void
    {
        $companyUser = User::create([
            'name' => 'Recruiter PT Maju',
            'email' => 'recruiter@ptmaju.test',
            'role' => 'company',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'recruiter@ptmaju.test',
            'password' => 'password',
            'role' => 'company',
        ]);

        $response->assertRedirect(route('hrd.dashboard'));
        $this->assertAuthenticatedAs($companyUser);

        // Akses dashboard langsung
        $dashResponse = $this->actingAs($companyUser)->get(route('hrd.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Ringkasan');
    }

    public function test_hrd_without_company_profile_does_not_404_and_auto_initializes(): void
    {
        $freshHrd = User::create([
            'name' => 'New HRD User',
            'email' => 'newhrd@test.id',
            'role' => 'hrd',
            'password' => Hash::make('password'),
        ]);

        // Pastikan companyProfile belum ada
        $this->assertNull($freshHrd->companyProfile);

        // Akses settings / dashboard tidak boleh 404
        $response = $this->actingAs($freshHrd)->get(route('hrd.dashboard'));
        $response->assertStatus(200);

        $settingsResponse = $this->actingAs($freshHrd)->get(route('hrd.pengaturan.index'));
        $settingsResponse->assertStatus(200);

        // Verifikasi CompanyProfile otomatis terbuat
        $freshHrd->refresh();
        $this->assertNotNull($freshHrd->companyProfile);
    }

    public function test_hrd_can_access_dashboard_metrics(): void
    {
        $response = $this->actingAs($this->hrdUser)->get(route('hrd.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Ringkasan');
        $response->assertSee('WORKSPACE EMPLOYER');
        $response->assertSee('Kelola Lowongan');
        $response->assertSee('Kelola Pelamar');
        $response->assertSee('Pengaturan');
    }

    public function test_hrd_can_create_new_job_vacancy(): void
    {
        $response = $this->actingAs($this->hrdUser)->post(route('hrd.lowongan.store'), [
            'title' => 'Quality Assurance (Inklusif)',
            'job_type' => 'Full-Time',
            'location' => 'Jakarta Selatan',
            'salary_estimate' => 'Rp 8-12 juta / bulan',
            'description' => 'Memastikan kualitas platform inklusif.',
            'accessibility_tags' => ['screen_reader', 'kursi_roda'],
            'starts_at' => now()->subMinute()->format('Y-m-d\TH:i'),
            'deadline' => now()->addDays(30)->format('Y-m-d\TH:i'),
            'action' => 'publish',
        ]);

        $response->assertRedirect(route('hrd.lowongan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('job_vacancies', [
            'company_id' => $this->company->id,
            'title' => 'Quality Assurance (Inklusif)',
            'job_type' => 'Full-Time',
            'is_active' => true,
        ]);
    }

    public function test_hrd_can_toggle_and_update_vacancy(): void
    {
        $vacancy = JobVacancy::create([
            'company_id' => $this->company->id,
            'title' => 'DevOps Engineer',
            'description' => 'Deskripsi pekerjaan',
            'location' => 'Jakarta',
            'job_type' => 'Remote',
            'category' => 'digital',
            'accessibility_tags' => ['wfh_fleksibel'],
            'is_active' => true,
        ]);

        // Toggle status
        $toggleResponse = $this->actingAs($this->hrdUser)->post(route('hrd.lowongan.toggle-status', $vacancy));
        $toggleResponse->assertRedirect(route('hrd.lowongan.index'));

        $vacancy->refresh();
        $this->assertFalse($vacancy->is_active);

        // Update vacancy
        $updateResponse = $this->actingAs($this->hrdUser)->put(route('hrd.lowongan.update', $vacancy), [
            'title' => 'Senior DevOps Engineer',
            'job_type' => 'Hybrid',
            'salary_estimate' => 'Rp 15-25 juta / bulan',
        ]);
        $updateResponse->assertRedirect(route('hrd.lowongan.index'));

        $vacancy->refresh();
        $this->assertEquals('Senior DevOps Engineer', $vacancy->title);
    }

    public function test_hrd_can_update_applicant_status(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);
        $scheduledAt = now('Asia/Jakarta')->addDays(2)->startOfHour();
        $meetingLink = 'https://meet.google.com/abc-defg-hij';

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'interview',
            'interview_method' => 'Google Meet',
            'interview_at' => $scheduledAt->format('Y-m-d\TH:i'),
            'interview_link' => $meetingLink,
            'interview_assistive_facilities' => 'Subtitle otomatis.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $application->refresh();
        $this->assertSame('interview', $application->status);
        $this->assertSame($meetingLink, $application->interview_link);
        $this->assertSame('Google Meet', $application->interview_method);
        $this->assertSame('Subtitle otomatis.', $application->interview_assistive_facilities);
        $this->assertSame(
            $scheduledAt->format('Y-m-d H:i'),
            $application->interview_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i')
        );

        $notification = Notification::where('user_id', $candidate->id)->latest()->firstOrFail();
        $this->assertSame($meetingLink, $notification->data['interview_link']);
        $this->assertStringContainsString('Google Meet', $notification->message);
        $this->assertStringContainsString($meetingLink, $notification->message);

        $candidatePage = $this->actingAs($candidate)->get(route('kandidat.lamaran'));
        $candidatePage->assertOk();
        $candidatePage->assertSee('meet.google.com', false);
        $candidatePage->assertSee($application->formatted_interview_date);
    }

    public function test_hrd_cannot_schedule_an_interview_without_a_future_time_and_meeting_link(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);
        $notificationCount = Notification::where('user_id', $candidate->id)->count();

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'interview',
            'interview_at' => now('Asia/Jakarta')->subDay()->format('Y-m-d\TH:i'),
            'interview_method' => 'Zoom Meeting',
            'interview_link' => 'not-a-valid-meeting-link',
        ]);

        $response->assertSessionHasErrors(['interview_at', 'interview_link']);
        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'pending',
        ]);
        $this->assertSame($notificationCount, Notification::where('user_id', $candidate->id)->count());
    }

    public function test_hrd_can_send_an_offer_with_the_entered_terms(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);
        $startDate = now()->addWeeks(2)->toDateString();

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'offered',
            'offer_salary' => 'Rp 9.000.000 bruto / bulan',
            'offer_benefits' => 'BPJS dan tunjangan internet.',
            'offer_start_date' => $startDate,
            'offer_facilities' => 'Jadwal kerja fleksibel.',
            'offer_notes' => 'Silakan tinjau syarat penawaran.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame($startDate, $application->fresh()->offer_start_date->toDateString());
        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'offered',
            'offer_salary' => 'Rp 9.000.000 bruto / bulan',
            'offer_benefits' => 'BPJS dan tunjangan internet.',
            'offer_facilities' => 'Jadwal kerja fleksibel.',
            'offer_notes' => 'Silakan tinjau syarat penawaran.',
        ]);

        $notification = Notification::where('user_id', $candidate->id)->latest()->firstOrFail();
        $this->assertSame('offered', $notification->data['status']);
        $this->assertSame('Rp 9.000.000 bruto / bulan', $notification->data['offer_salary']);

        $candidatePage = $this->actingAs($candidate)->get(route('kandidat.lamaran'));
        $candidatePage->assertSee('Rp 9.000.000 bruto');
        $candidatePage->assertSee('Silakan tinjau syarat penawaran.');
    }

    public function test_hrd_must_include_feedback_when_rejecting_an_applicant(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'rejected',
        ]);

        $response->assertSessionHasErrors('rejection_feedback');
        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $candidate->id,
            'title' => 'Status Lamaran: Ditolak',
        ]);
    }

    public function test_hrd_can_reject_an_applicant_with_personalized_feedback(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'rejected',
            'rejection_feedback' => 'Pengalaman belum sesuai dengan kebutuhan posisi.',
            'rejection_recommendation' => 'Tambahkan contoh proyek kolaborasi pada portofolio.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'rejected',
            'rejection_feedback' => 'Pengalaman belum sesuai dengan kebutuhan posisi.',
            'rejection_recommendation' => 'Tambahkan contoh proyek kolaborasi pada portofolio.',
        ]);

        $notification = Notification::where('user_id', $candidate->id)->latest()->firstOrFail();
        $this->assertSame('rejected', $notification->data['status']);
        $this->assertStringContainsString('Pengalaman belum sesuai dengan kebutuhan posisi.', $notification->message);

        $candidatePage = $this->actingAs($candidate)->get(route('kandidat.lamaran'));
        $candidatePage->assertSee('Pengalaman belum sesuai dengan kebutuhan posisi.');
    }

    public function test_hrd_can_confirm_accepting_an_applicant(): void
    {
        $candidate = User::where('role', 'kandidat')->first();
        $application = $this->createApplicationFor($candidate);

        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pelamar.updateStatus', $application), [
            'application_id' => $application->id,
            'status' => 'accepted',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $candidate->id,
            'title' => 'Status Lamaran: Diterima',
        ]);

        $candidatePage = $this->actingAs($candidate)->get(route('kandidat.lamaran'));
        $candidatePage->assertSee('Diterima Perusahaan');
        $candidatePage->assertDontSee('Lihat Surat Keputusan (SK)');
    }

    public function test_hrd_can_update_company_profile(): void
    {
        $response = $this->actingAs($this->hrdUser)->post(route('hrd.pengaturan.updateProfile'), [
            'company_name' => 'PT Solusi Inklusif Indonesia Hebat',
            'location' => 'Jakarta Pusat',
            'phone' => '+62 21 888 9999',
            'website' => 'https://solusi-hebat.id',
        ]);

        $response->assertRedirect(route('hrd.pengaturan.index', ['tab' => 'profil']));
        $this->company->refresh();
        $this->assertEquals('PT Solusi Inklusif Indonesia Hebat', $this->company->company_name);
        $this->assertEquals('Jakarta Pusat', $this->company->location);
    }

    public function test_security_settings_show_only_the_current_device_from_user_agent(): void
    {
        $response = $this->actingAs($this->hrdUser)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            ])
            ->get(route('hrd.pengaturan.index', ['tab' => 'keamanan']));

        $response->assertOk();
        $response->assertSee('Windows · Chrome');
        $response->assertSee('Aktif sekarang · perangkat ini');
        $response->assertDontSee('MacBook Pro');
        $response->assertDontSee('Surabaya, Indonesia');
        $response->assertDontSee('Keluar dari Semua Perangkat Lain');
    }

    public function test_security_settings_do_not_guess_an_unrecognized_device(): void
    {
        $response = $this->actingAs($this->hrdUser)
            ->withHeaders(['User-Agent' => 'UnknownBrowser/1.0'])
            ->get(route('hrd.pengaturan.index', ['tab' => 'keamanan']));

        $response->assertOk();
        $response->assertSee('Perangkat tidak dikenali · Peramban tidak dikenali');
    }

    public function test_perusahaan_route_aliases_redirect_to_hrd(): void
    {
        $response = $this->actingAs($this->hrdUser)->get('/perusahaan/dashboard');
        $response->assertRedirect(route('hrd.dashboard'));

        $response2 = $this->get('/perusahaan/login');
        $response2->assertRedirect(route('hrd.login'));
    }

    public function test_non_hrd_user_cannot_access_hrd_dashboard(): void
    {
        $candidate = User::where('role', 'kandidat')->first();

        $response = $this->actingAs($candidate)->get(route('hrd.dashboard'));
        $response->assertRedirect(route('home'));
        $response->assertSessionHas('error');
    }

    private function createApplicationFor(User $candidate): JobApplication
    {
        $vacancy = JobVacancy::create([
            'company_id' => $this->company->id,
            'title' => 'Application Workflow Test',
            'description' => 'Test vacancy for applicant workflow.',
            'location' => 'Jakarta',
            'job_type' => 'Remote',
            'category' => 'digital',
            'accessibility_tags' => ['screen_reader'],
            'is_active' => true,
        ]);

        return JobApplication::create([
            'user_id' => $candidate->id,
            'job_vacancy_id' => $vacancy->id,
            'status' => 'pending',
            'resume_name' => 'CV_Candidate.pdf',
        ]);
    }
}
