<?php

use AltDesign\AltAkismet\Events\AltFormSubmitted;

it('checks the text inside lists, so spam sent as a list is still judged', function () {
    $this->submitSpam([
        'name' => ['Cheap', 'Watches'],
        'email' => ['bot@example.test'],
        'message' => ['Cheap watches', ['click here', 'now']],
    ])->assertSessionHasNoErrors();

    expect($this->akismet->checks)->toHaveCount(1)
        ->and($this->akismet->checks[0])->toMatchArray([
            'comment_author' => 'Cheap Watches',
            'comment_author_email' => 'bot@example.test',
            'comment_content' => 'Cheap watches click here now',
        ]);
});

it('still stores a list submission as spam when Akismet says so', function () {
    $this->submitSpam(['message' => ['Cheap watches', 'click here']])->assertSessionHasNoErrors();

    expect($this->submissions('spam'))->toHaveCount(1);
});

it('reads lists in the guessed fields as text', function () {
    $listener = new AltFormSubmitted;
    $data = collect(['first_name' => ['Sam'], 'last_name' => ['Example'], 'email_address' => ['a@b.test']]);

    expect($listener->attemptGetName($data))->toBe('Sam Example')
        ->and($listener->attemptGetEmail($data))->toBe('a@b.test');
});

it('ignores objects and nulls, and copes with an empty submission', function () {
    $listener = new AltFormSubmitted;

    expect($listener->attemptGetName(collect(['name' => [null, new stdClass, 'Sam']])))->toBe('Sam')
        ->and($listener->attemptGetName(collect()))->toBe('')
        ->and($listener->attemptGetEmail(collect()))->toBe('');
});

it('still checks plain text values as before', function () {
    $this->submitHam()->assertSessionHasNoErrors();

    expect($this->akismet->checks[0])->toMatchArray([
        'comment_author' => 'Sam Example',
        'comment_author_email' => 'sam@example.test',
    ]);
});
