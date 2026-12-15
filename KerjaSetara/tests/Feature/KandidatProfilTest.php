<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserAccessibilityPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KandidatProfilTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $kandidat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kandidat = User::where('role', 'kandidat')->first() ?? User::factory()->create([
            'role' => 'kandidat',
            'name' => 'Nadia',
            'full_name' => 'Nadia Saraswati',
            'email' => 'nadia@kerjasetara.id',
            'headline' => 'UI/UX Designer & Accessibility Advocate',
            'phone' => '+62 812 3456 7890',
            'city' => 'Jakarta, Indonesia',
        ]);
    }

    public function test_kandidat_can_access_profil_page(): void
    {
        $response = $this->actingAs($this->kandidat)->get('/kandidat/profil');

        $response->assertStatus(200);
        $response->assertSee('Informasi Pribadi');
        $response->assertSee('Kebutuhan Aksesibilitas');
        $response->assertSee('Closed Captioning / Live Captions');
        $response->assertSee('Materi atau Navigasi Braille');
        $response->assertSee('Mode Kontras Tinggi');
        $response->assertSee('Pembesaran Layar');
        $response->assertSee('Kerja Jarak Jauh / WFH');
        $response->assertSee('Akomodasi Proses Rekrutmen');
        $response->assertSee('Manajemen CV');
        $response->assertSee('Pengaturan Akun');
        $response->assertSee('Nadia Saraswati');
    }

    public function test_profile_does_not_show_preview_for_a_filename_without_a_stored_cv(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->kandidat)
            ->get(route('kandidat.profil', ['tab' => 'cv']));

        $response->assertOk();
        $response->assertSee('Belum ada CV tersimpan');
        $response->assertDontSee('CV_Nadia_Saraswati_Inklusif_2026.pdf');
        $response->assertDontSee('Preview CV');
    }

    public function test_profil_menu_in_navbar_links_to_kandidat_profil(): void
    {
        $response = $this->actingAs($this->kandidat)->get('/kandidat/profil');

        $response->assertStatus(200);
        $response->assertSee(route('kandidat.profil'));
    }

    public function test_kandidat_can_update_personal_information(): void
    {
        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'personal',
            'name' => 'Nadia Updated',
            'full_name' => 'Nadia Saraswati Updated',
            'headline' => 'Senior Product Designer',
            'phone' => '+62 811 9999 8888',
            'city' => 'Bandung, Indonesia',
            'bio' => 'Desainer produk fokus inklusif.',
        ]);

        $response->assertRedirect('/kandidat/profil?tab=personal');
        $response->assertSessionHas('success', 'Profil berhasil diperbarui!');

        $this->assertDatabaseHas('users', [
            'id' => $this->kandidat->id,
            'name' => 'Nadia Updated',
            'full_name' => 'Nadia Saraswati Updated',
            'headline' => 'Senior Product Designer',
            'city' => 'Bandung, Indonesia',
        ]);
    }

    public function test_kandidat_can_update_accessibility_preferences(): void
    {
        $newPreferences = [
            'kursi_roda',
            'bisindo',
            'quiet_room',
            'text_to_speech',
            'closed_captioning',
            'braille',
            'high_contrast',
            'screen_magnification',
            'jam_fleksibel',
            'remote_work',
        ];
        $recruitmentAccommodations = ['remote_interview', 'extra_assessment_time'];

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'preferensi',
            'accessibility_preferences' => $newPreferences,
            'recruitment_accommodations' => $recruitmentAccommodations,
            'accessibility_notes' => 'Memerlukan ruangan tenang saat jam istirahat.',
        ]);

        $response->assertRedirect('/kandidat/profil?tab=accessibility');
        $response->assertSessionHas('success', 'Preferensi aksesibilitas berhasil diperbarui!');

        $this->kandidat->refresh();
        $this->assertSame($newPreferences, $this->kandidat->accessibility_preferences);
        $this->assertSame('Memerlukan ruangan tenang saat jam istirahat.', $this->kandidat->accessibility_notes);

        $preference = UserAccessibilityPreference::where('user_id', $this->kandidat->id)->firstOrFail();
        $this->assertSame($recruitmentAccommodations, $preference->recruitment_accommodations);
        $this->assertTrue($preference->braille);
        $this->assertTrue($preference->high_contrast);
    }

    public function test_kandidat_cannot_save_unknown_recruitment_accommodation(): void
    {
        $kandidat = User::factory()->create(['role' => 'kandidat']);

        $response = $this->from(route('kandidat.profil'))
            ->actingAs($kandidat)
            ->post(route('kandidat.profil.update'), [
                '_section' => 'preferensi',
                'accessibility_preferences' => [],
                'recruitment_accommodations' => ['unsupported_option'],
            ]);

        $response->assertSessionHasErrors('recruitment_accommodations.0');
        $this->assertDatabaseMissing('user_accessibility_preferences', ['user_id' => $kandidat->id]);
    }

    public function test_kandidat_can_update_cv_and_portfolio_links(): void
    {
        Storage::fake('public');

        $previousResumePath = 'resumes/previous-cv.pdf';
        Storage::disk('public')->put($previousResumePath, '%PDF-1.4 previous CV');
        $this->kandidat->update(['resume_file' => $previousResumePath]);

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'cv',
            'portfolio_url' => 'https://dribbble.com/nadiasaras',
            'linkedin_url' => 'https://linkedin.com/in/nadiasaras-pro',
            'cv_file' => UploadedFile::fake()->create('CV Nadia 2026 Updated.pdf', 250, 'application/pdf'),
        ]);

        $response->assertRedirect('/kandidat/profil?tab=cv');
        $response->assertSessionHas('success', 'Dokumen CV/portofolio dan tautan profil berhasil disimpan!');

        $this->kandidat->refresh();
        $this->assertStringStartsWith('resumes/cv-nadia-2026-updated-', $this->kandidat->resume_file);
        Storage::disk('public')->assertExists($this->kandidat->resume_file);
        Storage::disk('public')->assertExists($previousResumePath);
        $this->assertCount(2, $this->kandidat->application_documents);
        $this->assertDatabaseHas('users', [
            'id' => $this->kandidat->id,
            'portfolio_url' => 'https://dribbble.com/nadiasaras',
            'linkedin_url' => 'https://linkedin.com/in/nadiasaras-pro',
            'resume_file' => $this->kandidat->resume_file,
        ]);
    }

    public function test_kandidat_can_add_multiple_document_types_to_their_profile(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'cv',
            'documents' => [
                [
                    'type' => 'cv',
                    'file' => UploadedFile::fake()->createWithContent('CV Profil.pdf', '%PDF-1.4 CV'),
                ],
                [
                    'type' => 'portfolio',
                    'file' => UploadedFile::fake()->createWithContent('Karya Profil.pdf', '%PDF-1.4 portfolio'),
                ],
            ],
        ]);

        $response->assertRedirect('/kandidat/profil?tab=cv');
        $this->kandidat->refresh();
        $this->assertCount(2, $this->kandidat->application_documents);
        $this->assertSame(['cv', 'portfolio'], array_column($this->kandidat->application_documents, 'type'));
        $this->assertSame($this->kandidat->application_documents[0]['path'], $this->kandidat->resume_file);
        foreach ($this->kandidat->application_documents as $document) {
            Storage::disk('public')->assertExists($document['path']);
        }
    }

    public function test_kandidat_cannot_exceed_three_documents_across_profile_and_uploads(): void
    {
        Storage::fake('public');
        $existingDocuments = [
            ['type' => 'cv', 'name' => 'CV.pdf', 'path' => 'resumes/existing-cv.pdf'],
            ['type' => 'portfolio', 'name' => 'Portfolio.pdf', 'path' => 'portfolios/existing-portfolio.pdf'],
        ];
        Storage::disk('public')->put($existingDocuments[0]['path'], '%PDF-1.4 CV');
        Storage::disk('public')->put($existingDocuments[1]['path'], '%PDF-1.4 portfolio');
        $this->kandidat->forceFill([
            'resume_file' => $existingDocuments[0]['path'],
            'application_documents' => $existingDocuments,
        ])->save();

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'cv',
            'documents' => [
                [
                    'type' => 'cv',
                    'file' => UploadedFile::fake()->createWithContent('CV Tambahan.pdf', '%PDF-1.4 CV'),
                ],
                [
                    'type' => 'portfolio',
                    'file' => UploadedFile::fake()->createWithContent('Portofolio Tambahan.pdf', '%PDF-1.4 portfolio'),
                ],
            ],
        ]);

        $response->assertSessionHasErrors('documents');
        $this->assertCount(2, $this->kandidat->fresh()->application_documents);
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_kandidat_can_preview_and_download_their_uploaded_cv(): void
    {
        Storage::fake('public');
        $resumePath = 'resumes/candidate-cv.pdf';
        Storage::disk('public')->put($resumePath, '%PDF-1.4 candidate CV');
        $this->kandidat->update(['resume_file' => $resumePath]);

        $previewResponse = $this->actingAs($this->kandidat)
            ->get(route('kandidat.profil.cv.preview'));

        $previewResponse->assertOk();
        $previewResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $previewResponse->headers->get('content-disposition'));

        $downloadResponse = $this->get(route('kandidat.profil.cv.download'));

        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $downloadResponse->headers->get('content-disposition'));
    }

    public function test_kandidat_cannot_save_a_non_pdf_cv_or_replace_the_existing_file(): void
    {
        Storage::fake('public');
        $resumePath = 'resumes/current-cv.pdf';
        Storage::disk('public')->put($resumePath, '%PDF-1.4 current CV');
        $this->kandidat->update(['resume_file' => $resumePath]);

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'cv',
            'cv_file' => UploadedFile::fake()->create('not-a-cv.txt', 50, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('cv_file');
        $this->assertSame($resumePath, $this->kandidat->fresh()->resume_file);
        Storage::disk('public')->assertExists($resumePath);
    }

    public function test_kandidat_cannot_upload_a_cv_larger_than_five_megabytes(): void
    {
        Storage::fake('public');
        $existingResumePath = $this->kandidat->resume_file;

        $response = $this->actingAs($this->kandidat)->post('/kandidat/profil', [
            '_section' => 'cv',
            'cv_file' => UploadedFile::fake()->create('large-cv.pdf', 5121, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('cv_file');
        $this->assertSame($existingResumePath, $this->kandidat->fresh()->resume_file);
        $this->assertSame([], Storage::disk('public')->files('resumes'));
    }

    public function test_only_authenticated_candidates_can_preview_a_cv(): void
    {
        $guestResponse = $this->get(route('kandidat.profil.cv.preview'));
        $guestResponse->assertRedirect(route('login'));

        $hrd = User::factory()->create(['role' => 'hrd']);
        $hrdResponse = $this->actingAs($hrd)->get(route('kandidat.profil.cv.preview'));
        $hrdResponse->assertRedirect(route('hrd.dashboard'));
    }

    public function test_candidate_without_a_stored_cv_gets_not_found_for_preview_and_download(): void
    {
        $previewResponse = $this->actingAs($this->kandidat)
            ->get(route('kandidat.profil.cv.preview'));
        $previewResponse->assertNotFound();

        $downloadResponse = $this->get(route('kandidat.profil.cv.download'));
        $downloadResponse->assertNotFound();
    }
}
