<?php

namespace AltDesign\AltAkismet\Tests;

use AltDesign\AltAkismet\Events\AltFormSubmitted;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class NonTextValuesTest extends TestCase
{
    protected function field(string $type): object
    {
        return new class($type)
        {
            public function __construct(private string $type)
            {
            }

            public function type(): string
            {
                return $this->type;
            }
        };
    }

    public function test_text_inside_lists_is_what_akismet_is_asked_to_check(): void
    {
        $listener = new AltFormSubmitted;
        $data = new Collection([
            'name' => ['Cheap', 'Watches'],
            'email' => ['bot@example.test'],
            'message' => ['Cheap watches', ['click here', 'now']],
        ]);
        $fields = new Collection(['name' => $this->field('text'), 'email' => $this->field('text'), 'message' => $this->field('textarea')]);

        $this->assertSame('Cheap Watches', $listener->attemptGetName($data));
        $this->assertSame('bot@example.test', $listener->attemptGetEmail($data));
        $this->assertSame('Cheap watches click here now', $listener->attemptGetContent($data, $fields));
    }

    public function test_lists_in_the_guessed_fallback_fields_read_as_text(): void
    {
        $listener = new AltFormSubmitted;
        $data = new Collection(['first_name' => ['Sam'], 'last_name' => ['Example'], 'email_address' => ['a@b.test']]);

        $this->assertSame('Sam Example', $listener->attemptGetName($data));
        $this->assertSame('a@b.test', $listener->attemptGetEmail($data));
    }

    public function test_objects_and_nulls_add_nothing(): void
    {
        $listener = new AltFormSubmitted;

        $this->assertSame('Sam', $listener->attemptGetName(new Collection(['name' => [null, new \stdClass, 'Sam']])));
    }

    public function test_an_empty_submission_reads_as_empty(): void
    {
        $listener = new AltFormSubmitted;

        $this->assertSame('', $listener->attemptGetName(new Collection));
        $this->assertSame('', $listener->attemptGetEmail(new Collection));
        $this->assertSame('', $listener->attemptGetContent(new Collection, new Collection));
    }

    public function test_plain_text_values_are_read_as_before(): void
    {
        $listener = new AltFormSubmitted;
        $data = new Collection(['name' => 'Sam Example', 'email' => 'sam@example.test', 'message' => 'Hello']);
        $fields = new Collection(['message' => $this->field('textarea')]);

        $this->assertSame('Sam Example', $listener->attemptGetName($data));
        $this->assertSame('sam@example.test', $listener->attemptGetEmail($data));
        $this->assertSame('Hello', $listener->attemptGetContent($data, $fields));
    }
}
