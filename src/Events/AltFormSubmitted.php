<?php namespace AltDesign\AltAkismet\Events;

use Illuminate\Support\Arr;
use Statamic\Events;
use AltDesign\AltAkismet\Akismet\Client;
use AltDesign\AltAkismet\Helpers\HandleSubmission;
use AltDesign\AltAkismet\Support\StatamicSpam;

class AltFormSubmitted
{
    protected $events = [
        Events\FormSubmitted::class => 'commentCheck',
    ];

    public function subscribe($events)
    {
        $events->listen(Events\FormSubmitted::class, self::class . '@' . 'commentCheck');
    }

    /**
     * We're trying to be clever here, and at least attempt to guess which field is the name.
     *
     * @param $data
     * @return void
     */
    public function attemptGetName($data)
    {
        // Default to the first key, as name is _usually_ the first field
        $data = $data->toArray();
        $name = $this->text($data[array_key_first($data)] ?? null);

        // Check if there's a field called name
        if (isset($data['name'])) {
            $name = $this->text($data['name']);
        }

        // Check if there's a field called first_name
        if (isset($data['first_name'])) {
            $name = $this->text($data['first_name']);
        }

        // Check if there's a field called last_name
        if (isset($data['last_name'])) {
            // If there's a first name, append, if not, set
            if (isset($data['first_name'])) {
                $name .= ' ' . $this->text($data['last_name']);
            } else {
                $name = $this->text($data['last_name']);
            }
        }

        return $name;
    }

    /**
     * Same as above, try and guess the email field.
     *
     * @param $data
     * @return void
     */
    public function attemptGetEmail($data)
    {
        // It's potentially the second field? Better than nothing??
        $data = $data->toArray();
        $email = $this->text($data[array_keys($data)[1] ?? ''] ?? null);

        // Check if there's a field called email
        if (isset($data['email'])) {
            $email = $this->text($data['email']);
        }

        // Check if there's a field called email_address
        if (isset($data['email_address'])) {
            $email = $this->text($data['email_address']);
        }

        // Loop through, looking for the @ symbol and domain?
        foreach($data as $item) {
            $item = $this->text($item);
            if (strpos($item, '@') !== false && strpos($item, '.') !== false) {
                $email = $item;
                break;
            }
        }

        return $email;
    }

    /**
     * Slightly trickier here, but same concept
     *
     * @param $data
     * @param $fields
     * @return void
     */
    public function attemptGetContent($data, $fields)
    {
        $data = $data->toArray();

        // Pull the field types - cross-reference with the data, look for textarea
        $fieldTypes = $fields->map(function($field) {
            return $field->type();
        });

        // If there's a textarea, use that
        if ($fieldTypes->contains('textarea')) {
            $content = $this->text($data[$fieldTypes->search('textarea')] ?? null);
        } else {
            $content = $this->text($data[array_key_first($data)] ?? null);

            if (isset($data['message'])) {
                $content = $this->text($data['message']);
            }

            if (isset($data['comment'])) {
                $content = $this->text($data['comment']);
            }

            if (isset($data['content'])) {
                $content = $this->text($data['content']);
            }
        }

        return $content;
    }

    /**
     * A submitted value as text. A list of values becomes its text joined with spaces, and
     * anything that is not a string or a number, such as an object or null, adds nothing.
     *
     * @param mixed $value
     * @return string
     */
    protected function text($value)
    {
        $parts = array_filter(Arr::flatten(Arr::wrap($value)), 'is_scalar');

        return implode(' ', array_map('strval', $parts));
    }

    public function commentCheck($event)
    {
        $submission = $event->submission;
        $data = $event->submission->data();

        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $baseUrl = $protocol . "://" . $_SERVER['HTTP_HOST'];
        $blog = urlencode($baseUrl);

        $data = array(
            'blog' => $blog, // Required
            'user_ip' => $_SERVER['REMOTE_ADDR'], // Required
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'referrer' => $_SERVER['HTTP_REFERER'] ?? '',
            'permalink' => $_SERVER['HTTP_ORIGIN'] ?? '',
            'comment_type' => 'contact-form',
            'comment_author' => $this->attemptGetName($data),
            'comment_author_email' => $this->attemptGetEmail($data),
            'comment_content' => $this->attemptGetContent($data, $event->submission->form()->fields()),
        );
        // Todo, check the returns here, for some reason they didn't seem to behave when returning true/false from the function??
        if($this->akismet_comment_check(config('alt-akismet.api_key'), $data, $submission)) {
            return true;
        } else {
            return false;
        }
    }

    public function akismet_comment_check($api_key, $data, $submission)
    {
        $verdict = app(Client::class)->isSpam($api_key, $data) ? "spam" : "ham";

        // Statamic keeps spam submissions itself: flag it and leave the storing to Statamic.
        if (StatamicSpam::supported()) {
            $this->recordVerdict($submission, $verdict, $data);

            if ($verdict == "spam") {
                $submission->markAsSpam();
                return false;
            }

            return true;
        }

        //add an ID
        $submission->id = uniqid();

        $this->recordVerdict($submission, $verdict, $data);

        //need to move this to when form is saved - TODO
        $formSubmission = new HandleSubmission();
        if ($submission->alt_akismet == "ham") {
            $formSubmission->moveSubmissionToAltAkismet($submission, "ham");
            return true;
        } else {
            $formSubmission->moveSubmissionToAltAkismet($submission, "spam");
            return false; // Should disable notifs etc?
        }
    }

    protected function recordVerdict($submission, $verdict, $data)
    {
        //add the comment check result.
        $submission->alt_akismet = $verdict;

        // Add what we assumed the name, email and content to be, as this is what we checked.
        $submission->alt_akismet_name = $data['comment_author'];
        $submission->alt_akismet_email = $data['comment_author_email'];
        $submission->alt_akismet_content = $data['comment_content'];
        $submission->alt_form_slug = $submission->form()->handle();
    }
}
