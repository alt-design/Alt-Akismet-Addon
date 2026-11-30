<?php

use AltDesign\AltAkismet\Helpers\Data;
use AltDesign\AltAkismet\Support\StatamicSpam;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\YAML;

// Statamic before 6.44, which throws spam away: the addon keeps its own copy of every
// submission it checks in content/alt-akismet, exactly as it always has.
beforeEach(function () {
    if (StatamicSpam::supported()) {
        $this->markTestSkipped('This version of Statamic stores spam submissions itself.');
    }
});

function ownCopies(): array
{
    return collect(glob(test()->ownCopiesPath().'/*.yaml'))
        ->map(fn ($file) => YAML::parse(file_get_contents($file)))
        ->all();
}

it('lets ham through and keeps a copy', function () {
    $this->submitHam()->assertSessionHasNoErrors();

    expect(FormSubmission::query()->count())->toBe(1)
        ->and(ownCopies())->toHaveCount(1)
        ->and(ownCopies()[0])->toMatchArray([
            'alt_akismet' => 'ham',
            'alt_akismet_name' => 'Sam Example',
            'alt_akismet_email' => 'sam@example.test',
            'alt_akismet_content' => 'Could you call me back about a quote?',
            'alt_form_slug' => 'contact',
        ]);
});

it('stops spam and keeps a copy', function () {
    $this->submitSpam()->assertSessionHasNoErrors();

    expect(FormSubmission::query()->count())->toBe(0)
        ->and(ownCopies())->toHaveCount(1)
        ->and(ownCopies()[0])->toMatchArray(['alt_akismet' => 'spam', 'alt_form_slug' => 'contact']);
});

it('lists its copies', function () {
    $this->submitHam();
    $this->submitSpam();

    $items = (new Data('akismet'))->all();

    expect($items)->toHaveCount(2)
        ->and(collect($items)->pluck('alt_akismet')->sort()->values()->all())->toBe(['ham', 'spam'])
        ->and($items[0])->toHaveKey('alt_akismet_id');
});

it('shows a copy in the control panel', function () {
    $this->submitSpam();
    $id = (new Data('akismet'))->all()[0]['alt_akismet_id'];

    $this->actingAs($this->superUser())
        ->get(cp_route('alt-akismet.submission', $id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('alt-akismet::Show'));
});
