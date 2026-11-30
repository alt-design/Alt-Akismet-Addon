<?php namespace AltDesign\AltAkismet\Http\Controllers;

use Illuminate\Http\Request;
use AltDesign\AltAkismet\Helpers\Data;
use AltDesign\AltAkismet\Helpers\HandleSubmission;
use AltDesign\AltAkismet\Support\StatamicSpam;
use Inertia\Inertia;
use Statamic\Fields\BlueprintRepository;
use Statamic\Facades\File;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\User;
use Statamic\Facades\YAML;

/**
 * Class AltAkismetController
 *
 * @package  AltDesign\AltAkismet
 * @author   Ben Harvey <ben@alt-design.net>, Natalie Higgins <natalie@alt-design.net>
 * @license  Copyright (C) Alt Design Limited - All Rights Reserved - licensed under the MIT license
 * @link     https://alt-design.net
 */
class AltAkismetController {

    /**
     *  Render the default options page.
     */
    public function index()
    {
        // Publish form
        // Get an array of values
        $data = new \AltDesign\AltAkismet\Helpers\Data('akismet');
        $values = $data->all();

        // Get a blueprint.
        $blueprint = with(new BlueprintRepository)->setDirectory(__DIR__ . '/../../../resources/blueprints')->find('akismet');

        // Get a Fields object
        $fields = $blueprint->fields();
        // Add the values to the object
        $fields = $fields->addValues($values);
        // Pre-process the values.
        $fields = $fields->preProcess();

        return Inertia::render('alt-akismet::Index', [
            'blueprint' => $blueprint->toPublishArray(),
            'values'    => $fields->values(),
            'meta'      => $fields->meta(),
            'items'      => $values,
        ]);
    }

    public function submission($submission)
    {
        // Statamic has the submission, spam or not: show it there.
        if (StatamicSpam::supported()) {
            abort_unless($found = FormSubmission::find($submission), 404);

            return redirect(cp_route('forms.submissions.show', [$found->form()->handle(), $found->id()]));
        }

        // Publish form
        // Get an array of values
        $data = YAML::parse(File::get(base_path('content/alt-akismet/'.$submission . '.yaml')));
        $values = $data;

        // Get a blueprint.
        $blueprint = with(new BlueprintRepository)->setDirectory(__DIR__ . '/../../../resources/blueprints')->find('akismet');

        // Get a Fields object
        $fields = $blueprint->fields();
        // Add the values to the object
        $fields = $fields->addValues($values);
        // Pre-process the values.
        $fields = $fields->preProcess();

        return Inertia::render('alt-akismet::Show', [
            'blueprint' => $blueprint->toPublishArray(),
            'values'    => $fields->values(),
            'meta'      => $fields->meta(),
            'data'      => $values,
        ]);
    }

    public function update(Request $request)
    {
        $type = $request->type;
        $id = $request->id;

        // The same permission as Statamic's own Mark as Spam and Mark as Not Spam.
        if (StatamicSpam::supported()) {
            abort_unless($found = FormSubmission::find($id), 404);
            abort_unless(User::current()->can($type == 'spam' ? 'markAsSpam' : 'markAsNotSpam', $found), 403);
        }

        $formSubmission = new HandleSubmission();
        $formSubmission->updateSubmissionInAltAkismet($id, $type);

        return redirect()->back();
    }
}
