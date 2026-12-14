<?php

it('does not fail when the name, email and message are lists', function () {
    $this->submitHam([
        'name' => ['Sam', 'Example'],
        'email' => ['sam@example.test'],
        'message' => ['Could you call me back?'],
    ])->assertSessionHasNoErrors();

    expect($this->akismet->checks)->toHaveCount(1)
        ->and($this->akismet->checks[0])->toMatchArray([
            'comment_author' => '',
            'comment_author_email' => '',
            'comment_content' => '',
        ]);
});

it('reads a list in any of the guessed fields as empty', function () {
    $listener = new AltDesign\AltAkismet\Events\AltFormSubmitted;
    $data = collect(['first_name' => ['Sam'], 'last_name' => ['Example'], 'email_address' => ['a@b.test']]);

    expect($listener->attemptGetName($data))->toBe(' ')
        ->and($listener->attemptGetEmail($data))->toBe('')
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
