<?php

use App\Mail\CompetitionIdeaReturnedToDraftMail;
use App\Models\CompetitionIdea;
use App\Models\CompetitionPrototypeSubmission;
use App\Models\CompetitionShortlist;
use App\Models\User;
use App\Services\CompetitionParticipantRegistrationService;
use Illuminate\Support\Facades\Mail;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

require_once __DIR__.'/../Helpers/CompetitionTestHelper.php';

function createSubmittedIdeaFixture(string $status = 'submitted'): array
{
    ['school' => $school, 'competition' => $competition] = createCompetitionFixture();
    $teacherClub = createTeacherClubForCompetition($competition, $school);

    $registration = app(CompetitionParticipantRegistrationService::class)
        ->ensureDraftRegistration($teacherClub, $competition);

    $registration->update([
        'status' => 'approved',
        'submitted_at' => now(),
        'approved_at' => now(),
        'eligibility_met' => true,
    ]);

    $idea = CompetitionIdea::query()->create([
        'competition_id' => $competition->id,
        'competition_registration_id' => $registration->id,
        'status' => $status,
        'problem_title' => 'Clean water filter',
        'submitted_at' => now(),
    ]);

    return compact('competition', 'registration', 'idea');
}

function returnToDraftUrl($competition, $idea): string
{
    return 'http://'.adminRequestHost().'/competitions/'.$competition->ulid.'/ideas/'.$idea->ulid.'/return-to-draft';
}

test('admin can return a submitted idea to draft and the teacher is emailed the reason', function () {
    Mail::fake();

    ['competition' => $competition, 'registration' => $registration, 'idea' => $idea] = createSubmittedIdeaFixture();

    $shortlist = CompetitionShortlist::query()->create([
        'competition_id' => $competition->id,
        'competition_idea_id' => $idea->id,
        'status' => 'rejected',
    ]);

    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->withServerVariables(['HTTP_HOST' => adminRequestHost()])
        ->post(returnToDraftUrl($competition, $idea), [
            'return_reason' => 'Please add the community location.',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');

    $idea->refresh();
    expect($idea->status)->toBe('draft')
        ->and($idea->submitted_at)->toBeNull()
        ->and($idea->reopened_at)->not->toBeNull()
        ->and($idea->reopened_by)->toBe($admin->id)
        ->and($idea->returned_to_draft_reason)->toBe('Please add the community location.');

    expect(CompetitionShortlist::withTrashed()->whereKey($shortlist->id)->exists())->toBeFalse();

    Mail::assertSent(CompetitionIdeaReturnedToDraftMail::class, function (CompetitionIdeaReturnedToDraftMail $mail) use ($registration) {
        return $mail->registration->is($registration)
            && $mail->reason === 'Please add the community location.'
            && str_contains($mail->competitionUrl, '#idea-submission')
            && str_contains($mail->render(), 'Please add the community location.');
    });
});

test('return to draft requires a reason', function () {
    Mail::fake();

    ['competition' => $competition, 'idea' => $idea] = createSubmittedIdeaFixture();
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->withServerVariables(['HTTP_HOST' => adminRequestHost()])
        ->post(returnToDraftUrl($competition, $idea), ['return_reason' => '']);

    $response->assertSessionHasErrors('return_reason');
    expect($idea->refresh()->status)->toBe('submitted');
    Mail::assertNothingSent();
});

test('shortlisted ideas cannot be returned to draft', function () {
    Mail::fake();

    ['competition' => $competition, 'idea' => $idea] = createSubmittedIdeaFixture('shortlisted');
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->withServerVariables(['HTTP_HOST' => adminRequestHost()])
        ->post(returnToDraftUrl($competition, $idea), ['return_reason' => 'Needs more detail.']);

    $response->assertSessionHas('error');
    expect($idea->refresh()->status)->toBe('shortlisted');
    Mail::assertNothingSent();
});

test('ideas with a prototype cannot be returned to draft', function () {
    Mail::fake();

    ['competition' => $competition, 'registration' => $registration, 'idea' => $idea] = createSubmittedIdeaFixture();
    CompetitionPrototypeSubmission::query()->create([
        'competition_id' => $competition->id,
        'competition_registration_id' => $registration->id,
        'competition_idea_id' => $idea->id,
        'status' => 'draft',
    ]);
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)
        ->withServerVariables(['HTTP_HOST' => adminRequestHost()])
        ->post(returnToDraftUrl($competition, $idea), ['return_reason' => 'Needs more detail.']);

    $response->assertSessionHas('error');
    expect($idea->refresh()->status)->toBe('submitted');
    Mail::assertNothingSent();
});
