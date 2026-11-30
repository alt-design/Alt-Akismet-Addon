<?php

namespace AltDesign\AltAkismet\Support;

use Statamic\Forms\Submission;

/**
 * Statamic 6.44 keeps spam submissions itself: they are stored with the form's other
 * submissions, hidden from the normal listing, can be marked as spam or not spam, and
 * are deleted after a while. Where that exists the addon uses it and keeps no copies
 * of its own. Older versions carry on with the files in content/alt-akismet.
 */
class StatamicSpam
{
    public static function supported(): bool
    {
        return method_exists(Submission::class, 'markAsSpam');
    }
}
