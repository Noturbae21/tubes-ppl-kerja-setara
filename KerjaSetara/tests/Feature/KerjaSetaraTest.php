<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KerjaSetaraTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_landing_page_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('KerjaSetara');
        $response->assertSee('Platform Karir Inklusif No. 1 di Indonesia');
        $response->assertSee('Temukan lowongan', false);
    }

    public function test_login_page_loads_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang Kembali!');
        $response->assertSee('Email / Nama Pengguna');
        $response->assertSee('Kata Sandi');
        $response->assertSee('Masuk');
    }

    public function test_register_page_loads_successfully(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Buat Akun Baru');
        $response->assertSee('Pencari Kerja');
        $response->assertSee('Perusahaan / HR');
        $response->assertSee('Kebutuhan Aksesibilitas');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'kandidat@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('kandidat.home'));
        $this->assertAuthenticated();
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'kandidat@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_new_user_can_register_as_candidate(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kandidat',
            'accessibility_category' => 'fisik',
        ]);

        $response->assertRedirect(route('kandidat.home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'budi.santoso@example.com',
            'role' => 'kandidat',
        ]);
        $this->assertDatabaseHas('user_accessibility_preferences', [
            'category' => 'fisik',
        ]);
    }

    public function test_candidate_can_register_with_up_to_three_cv_and_portfolio_documents(): void
    {
        Storage::fake('public');

        $response = $this->post('/register', [
            'name' => 'Dina Dokumen',
            'email' => 'dina.dokumen@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kandidat',
            'documents' => [
                [
                    'type' => 'cv',
                    'file' => UploadedFile::fake()->createWithContent('CV Dina.pdf', '%PDF-1.4 CV'),
                ],
                [
                    'type' => 'portfolio',
                    'file' => UploadedFile::fake()->createWithContent('Portofolio Dina.pdf', '%PDF-1.4 portfolio'),
                ],
            ],
        ]);

        $response->assertRedirect(route('kandidat.home'));
        $user = User::where('email', 'dina.dokumen@example.com')->firstOrFail();
        $this->assertCount(2, $user->application_documents);
        $this->assertSame('cv', $user->application_documents[0]['type']);
        $this->assertSame($user->application_documents[0]['path'], $user->resume_file);
        Storage::disk('public')->assertExists($user->application_documents[0]['path']);
        Storage::disk('public')->assertExists($user->application_documents[1]['path']);
    }

    public function test_candidate_registration_rejects_more_than_three_documents(): void
    {
        Storage::fake('public');
        $documents = [];

        for ($index = 0; $index < 4; $index++) {
            $documents[] = [
                'type' => 'cv',
                'file' => UploadedFile::fake()->createWithContent("CV {$index}.pdf", '%PDF-1.4'),
            ];
        }

        $response = $this->post('/register', [
            'name' => 'Dina Batas',
            'email' => 'dina.batas@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'kandidat',
            'documents' => $documents,
        ]);

        $response->assertSessionHasErrors('documents');
        $this->assertDatabaseMissing('users', ['email' => 'dina.batas@example.com']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::where('email', 'kandidat@example.com')->first();
        if (! $user) {
            $user = User::factory()->create();
        }

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Halo,');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::where('email', 'kandidat@example.com')->first();
        if (! $user) {
            $user = User::factory()->create();
        }

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
