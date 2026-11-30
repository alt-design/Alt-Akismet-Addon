<?php

use AltDesign\AltAkismet\Helpers\Data;
use AltDesign\AltAkismet\Support\StatamicSpam;
use Illuminate\Support\Facades\DB;
use Statamic\Contracts\Forms\SubmissionRepository;

// A site that keeps its form submissions in the database (statamic/eloquent-driver).
beforeEach(function () {
    if (! StatamicSpam::supported()) {
        $this->markTestSkipped('This version of Statamic does not store spam submissions.');
    }
});

it('keeps form submissions in the database on this site', function () {
    expect(app(SubmissionRepository::class))
        ->toBeInstanceOf(\Statamic\Eloquent\Forms\SubmissionRepository::class);
});

it('stores ham and spam as rows, and nothing on disk', function () {
    $this->submitHam();
    $this->submitSpam();

    expect(DB::table('form_submissions')->count())->toBe(2)
        ->and($this->submissions('finalized'))->toHaveCount(1)
        ->and($this->submissions('spam'))->toHaveCount(1)
        ->and(is_dir($this->ownCopiesPath()))->toBeFalse()
        ->and(is_dir($this->fixtures('submissions')))->toBeFalse();
});

it('lists what Akismet has checked from the database, newest first', function () {
    $this->submitHam(['name' => 'First']);
    $this->travel(1)->minutes();
    $this->submitSpam(['name' => 'Second']);
    $this->travel(1)->minutes();

    // Spam that Statamic caught by itself is not Akismet's to list.
    $this->akismet->spam = false;
    $this->submit(['name' => 'Bot', 'honeypot' => 'filled in']);

    $items = (new Data('akismet'))->all();

    expect($items)->toHaveCount(2)
        ->and($items[0])->toMatchArray(['alt_akismet' => 'spam', 'alt_akismet_name' => 'Second', 'alt_form_slug' => 'contact'])
        ->and($items[1])->toMatchArray(['alt_akismet' => 'ham', 'alt_akismet_name' => 'First'])
        ->and((string) $items[0]['alt_akismet_id'])->toBe((string) $this->submissions('spam')->first()->id());
});

it('reports ham and spam against the rows', function () {
    $this->submitSpam();
    $id = $this->submissions('spam')->first()->id();

    $this->actingAs($this->superUser())
        ->post(cp_route('alt-akismet.update'), ['id' => $id, 'type' => 'ham'])
        ->assertRedirect();

    expect($this->submissions('spam'))->toHaveCount(0)
        ->and($this->submissions('finalized'))->toHaveCount(1);

    $this->post(cp_route('alt-akismet.update'), ['id' => $id, 'type' => 'spam'])->assertRedirect();

    expect($this->submissions('spam'))->toHaveCount(1)
        ->and($this->submissions('finalized'))->toHaveCount(0)
        ->and(DB::table('form_submissions')->count())->toBe(1);
});

it('sends the old view link to Statamic\'s own submission page', function () {
    $this->submitSpam();
    $id = $this->submissions('spam')->first()->id();

    $this->actingAs($this->superUser())
        ->get(cp_route('alt-akismet.submission', $id))
        ->assertRedirect(cp_route('forms.submissions.show', ['contact', $id]));
});
