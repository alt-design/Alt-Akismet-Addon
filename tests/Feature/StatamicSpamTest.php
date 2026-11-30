<?php

use AltDesign\AltAkismet\Helpers\Data;
use AltDesign\AltAkismet\Support\StatamicSpam;
use Illuminate\Support\Facades\Event;
use Statamic\Events\SubmissionCreated;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\Role;
use Statamic\Facades\User;

// Statamic 6.44 and later: Statamic stores spam submissions, the addon only flags them.
beforeEach(function () {
    if (! StatamicSpam::supported()) {
        $this->markTestSkipped('This version of Statamic does not store spam submissions.');
    }
});

it('checks the submission with the key from config', function () {
    $this->submitHam();

    expect($this->akismet->checks)->toHaveCount(1)
        ->and($this->akismet->checks[0])->toMatchArray([
            'key' => 'test-key',
            'user_ip' => '203.0.113.9',
            'comment_type' => 'contact-form',
            'comment_author' => 'Sam Example',
            'comment_author_email' => 'sam@example.test',
            'comment_content' => 'Could you call me back about a quote?',
        ]);
});

it('stores ham as a normal submission with what Akismet was asked', function () {
    $this->submitHam()->assertSessionHasNoErrors();

    expect($this->submissions('spam'))->toHaveCount(0)
        ->and($this->submissions('finalized'))->toHaveCount(1);

    expect($this->submissions('finalized')->first()->data()->all())->toBe([
        'name' => 'Sam Example',
        'email' => 'sam@example.test',
        'message' => 'Could you call me back about a quote?',
        'alt_akismet' => 'ham',
        'alt_akismet_name' => 'Sam Example',
        'alt_akismet_email' => 'sam@example.test',
        'alt_akismet_content' => 'Could you call me back about a quote?',
        'alt_form_slug' => 'contact',
    ]);
});

it('hands spam to Statamic as a spam submission', function () {
    Event::fake([SubmissionCreated::class]);

    // The sender is not told: it looks like any other successful submission.
    $this->submitSpam()->assertSessionHasNoErrors()->assertSessionHas('form.contact.success');

    expect($this->submissions('finalized'))->toHaveCount(0)
        ->and($this->submissions('spam'))->toHaveCount(1);

    $spam = $this->submissions('spam')->first();

    expect($spam->isSpam())->toBeTrue()
        ->and($spam->get('alt_akismet'))->toBe('spam')
        ->and($spam->get('message'))->toBe('Cheap watches, click here');

    // Nothing was finished, so no emails and nothing for other listeners to pick up.
    Event::assertNotDispatched(SubmissionCreated::class);
});

it('keeps no copies of its own', function () {
    $this->submitHam();
    $this->submitSpam();
    new Data('akismet');

    expect(is_dir($this->ownCopiesPath()))->toBeFalse();
});

it('does not keep spam for a form that does not store submissions', function () {
    $this->makeForm('quick', store: false);

    $this->submitSpam(form: 'quick');
    $this->submitHam(form: 'quick');

    expect(FormSubmission::query()->count())->toBe(0);
});

it('lists what Akismet has checked, newest first, and nothing else', function () {
    $this->submitHam(['name' => 'First']);
    $this->travel(1)->minutes();
    $this->submitSpam(['name' => 'Second']);
    $this->travel(1)->minutes();

    // Spam that Statamic caught by itself is not Akismet's to list.
    $this->akismet->spam = false;
    $this->submit(['name' => 'Bot', 'honeypot' => 'filled in']);

    $items = (new Data('akismet'))->all();

    expect($items)->toHaveCount(2)
        ->and($items[0])->toMatchArray([
            'alt_akismet' => 'spam',
            'alt_akismet_name' => 'Second',
            'alt_akismet_email' => 'sam@example.test',
            'alt_akismet_content' => 'Cheap watches, click here',
            'alt_form_slug' => 'contact',
        ])
        ->and($items[1])->toMatchArray(['alt_akismet' => 'ham', 'alt_akismet_name' => 'First'])
        ->and($items[0]['alt_akismet_id'])->toBe($this->submissions('spam')->first()->id());
});

it('shows the listing in the control panel', function () {
    $this->submitSpam();

    $this->actingAs($this->superUser())
        ->get(cp_route('alt-akismet.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('alt-akismet::Index')
            ->where('items.0.alt_akismet', 'spam')
            ->where('items.0.alt_form_slug', 'contact'));
});

it('reports ham: the caught submission becomes a normal one', function () {
    $this->submitSpam();
    $id = $this->submissions('spam')->first()->id();

    Event::fake([SubmissionCreated::class]);

    $this->actingAs($this->superUser())
        ->post(cp_route('alt-akismet.update'), ['id' => $id, 'type' => 'ham'])
        ->assertRedirect();

    expect($this->submissions('spam'))->toHaveCount(0)
        ->and($this->submissions('finalized'))->toHaveCount(1)
        ->and($this->submissions('finalized')->first()->id())->toBe($id)
        ->and((new Data('akismet'))->all()[0]['alt_akismet'])->toBe('ham');

    // Finished as if it had never been caught, which is what sends the form's emails.
    Event::assertDispatched(SubmissionCreated::class);
});

it('reports spam: the submission leaves the normal list', function () {
    $this->submitHam();
    $id = $this->submissions('finalized')->first()->id();

    $this->actingAs($this->superUser())
        ->post(cp_route('alt-akismet.update'), ['id' => $id, 'type' => 'spam'])
        ->assertRedirect();

    expect($this->submissions('finalized'))->toHaveCount(0)
        ->and($this->submissions('spam'))->toHaveCount(1)
        ->and((new Data('akismet'))->all()[0]['alt_akismet'])->toBe('spam');
});

it('follows what Statamic says, not what Akismet first said', function () {
    $this->submitHam();

    // Marked as spam with Statamic's own action rather than ours.
    $this->submissions('finalized')->first()->markAsSpam()->save();

    expect((new Data('akismet'))->all()[0]['alt_akismet'])->toBe('spam');
});

it('needs Statamic\'s spam permission to report', function () {
    $this->submitHam();
    $id = $this->submissions('finalized')->first()->id();

    Role::make('viewer')->title('Viewer')->permissions(['access cp', 'view alt-akismet'])->save();
    $viewer = tap(User::make()->id('viewer')->email('viewer@example.test')->assignRole('viewer'))->save();

    $this->actingAs($viewer)
        ->post(cp_route('alt-akismet.update'), ['id' => $id, 'type' => 'spam'])
        ->assertForbidden();

    expect($this->submissions('finalized'))->toHaveCount(1);
});

it('answers not found when reporting a submission that is gone', function () {
    $this->actingAs($this->superUser())
        ->post(cp_route('alt-akismet.update'), ['id' => '123.456', 'type' => 'spam'])
        ->assertNotFound();
});

it('sends the old view link to Statamic\'s own submission page', function () {
    $this->submitSpam();
    $id = $this->submissions('spam')->first()->id();

    $this->actingAs($this->superUser())
        ->get(cp_route('alt-akismet.submission', $id))
        ->assertRedirect(cp_route('forms.submissions.show', ['contact', $id]));
});
