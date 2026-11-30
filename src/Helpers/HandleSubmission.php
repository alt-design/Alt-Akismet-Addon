<?php namespace AltDesign\AltAkismet\Helpers;

use AltDesign\AltAkismet\Support\StatamicSpam;
use Illuminate\Support\Facades\Storage;
use Statamic\Facades\File;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\YAML;
use Statamic\Filesystem\Manager;

class HandleSubmission
{
    public $manager;

    public function __construct(){
        // Nothing of ours to keep where Statamic stores spam submissions itself.
        if (StatamicSpam::supported()) {
            return;
        }

        // New up Stat File Manager
        $this->manager = new Manager();

        // Check Akismet folder exists
        if (!$this->manager->disk()->exists('content/alt-akismet')) {
            $this->manager->disk()->makeDirectory('content/alt-akismet');
        }
    }

    // Create our own version of the submission
    public static function moveSubmissionToAltAkismet($submission, $type)
    {
        $manager = new Manager();
        $manager->disk()->put('content/alt-akismet/'.$submission->id().'.yaml', Yaml::dump($submission->data()->toArray()));
    }

    public static function updateSubmissionInAltAkismet($id, $type)
    {
        if (StatamicSpam::supported()) {
            return static::updateStatamicSubmission($id, $type);
        }

        // update the type in the submission
        $manager = new Manager();
        $submission = $manager->disk()->get('content/alt-akismet/'.$id.'.yaml'); // We'll always have this one
        $submission = Yaml::parse($submission);
        $submission['alt_akismet'] = $type;
        $manager->disk()->put('content/alt-akismet/'.$id.'.yaml', Yaml::dump($submission));

        // send report to akismet - TODO, they can wait for now :)

        // If we're marking spam - remove the real submission from the forms
        if($type == 'spam') {
            if (!$manager->disk()->exists('storage/forms/'.$submission['alt_form_slug'])) {
                $manager->disk()->makeDirectory('storage/forms/'.$submission['alt_form_slug']);
            }

            unlink(storage_path('/forms/'.$submission['alt_form_slug'].'/'.$id.'.yaml'));
        } else {
            // If we're marking ham - add the real submission back to the forms
            File::copy(base_path('/content/alt-akismet/'.$id.'.yaml'), storage_path('/forms/'.$submission['alt_form_slug'].'/'.$id.'.yaml'));
        }
    }

    /**
     * Report Spam and Report Ham where Statamic stores spam submissions itself: the same
     * as its own Mark as Spam and Mark as Not Spam actions.
     */
    protected static function updateStatamicSubmission($id, $type)
    {
        if (! $submission = FormSubmission::find($id)) {
            return false;
        }

        if ($type == 'spam') {
            $submission->markAsSpam()->save();

            return true;
        }

        $submission->markAsNotSpam();

        // A submission caught as spam was never finished: finishing it now stores it as a
        // normal submission and sends the form's emails, as if it had not been caught.
        if ($submission->isPartial()) {
            return $submission->finalize() !== false;
        }

        $submission->save();

        return true;
    }
}
