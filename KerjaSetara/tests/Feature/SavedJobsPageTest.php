<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\SavedJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedJobsPageTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_candidate_sees_only_their_saved_vacancies(): void
    {
        $candidate = User::where('email', 'nadia@kerjasetara.id')->firstOrFail();
        $otherCandidate = User::factory()->create(['role' => 'kandidat']);
        $vacancy = JobVacancy::firstOrFail();
        $otherVacancy = JobVacancy::where('id', '!=', $vacancy->id)->firstOrFail();

        SavedJob::create([
            'user_id' => $candidate->id,
            'job_vacancy_id' => $vacancy->id,
        ]);
        SavedJob::create([
            'user_id' => $otherCandidate->id,
            'job_vacancy_id' => $otherVacancy->id,
        ]);

        $response = $this->actingAs($candidate)->get(route('kandidat.lowongan-disimpan'));

        $response->assertOk()
            ->assertSee('Lowongan Disimpan')
            ->assertSee($vacancy->title)
            ->assertDontSee($otherVacancy->title)
            ->assertSee(route('kandidat.lowongan.show', $vacancy->id));
    }

    public function test_candidate_sees_an_empty_state_when_no_vacancies_are_saved(): void
    {
        $candidate = User::where('email', 'nadia@kerjasetara.id')->firstOrFail();

        $response = $this->actingAs($candidate)->get(route('kandidat.lowongan-disimpan'));

        $response->assertOk()
            ->assertSee('Belum ada lowongan tersimpan')
            ->assertSee(route('kandidat.home'));
    }

    public function test_guest_is_redirected_to_login_from_saved_vacancies_page(): void
    {
        $response = $this->get(route('kandidat.lowongan-disimpan'));

        $response->assertRedirect(route('login'));
    }

    public function test_candidate_can_remove_a_vacancy_from_saved_list(): void
    {
        $candidate = User::where('email', 'nadia@kerjasetara.id')->firstOrFail();
        $vacancy = JobVacancy::firstOrFail();
        $savedJob = SavedJob::create([
            'user_id' => $candidate->id,
            'job_vacancy_id' => $vacancy->id,
        ]);

        $response = $this->actingAs($candidate)
            ->from(route('kandidat.lowongan-disimpan'))
            ->post(route('kandidat.lowongan.bookmark', $vacancy->id));

        $response->assertRedirect(route('kandidat.lowongan-disimpan'));
        $this->assertDatabaseMissing('saved_jobs', ['id' => $savedJob->id]);
    }
}
