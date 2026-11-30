<?php

namespace AltDesign\AltAkismet\Tests;

use AltDesign\AltAkismet\Akismet\Client;

/**
 * Akismet without the network: answers what the test tells it to and remembers what it was asked.
 */
class FakeAkismet extends Client
{
    public bool $spam = false;

    public array $checks = [];

    public function verifyKey($key, string $blog): bool
    {
        return true;
    }

    public function isSpam($apiKey, array $data): bool
    {
        $this->checks[] = ['key' => $apiKey] + $data;

        return $this->spam;
    }
}
