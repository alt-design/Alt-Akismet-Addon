<?php

namespace AltDesign\AltAkismet\Tests;

use AltDesign\AltAkismet\Akismet\Client;
use AltDesign\AltAkismet\ServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Form;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\User;
use Statamic\Testing\AddonTestCase;

abstract class TestCase extends AddonTestCase
{
    protected string $addonServiceProvider = ServiceProvider::class;

    protected FakeAkismet $akismet;

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('alt-akismet.api_key', 'test-key');
        $app['config']->set('statamic.editions.pro', true);
        $app['config']->set('statamic.forms.forms', $this->fixtures('forms'));
        $app['config']->set('statamic.stache.stores.form-submissions.directory', $this->fixtures('submissions'));
    }

    protected function setUp(): void
    {
        $this->cleanUp();

        parent::setUp();

        $this->app->instance(Client::class, $this->akismet = new FakeAkismet);

        // The listener reads these straight from the request globals. Set after the app has
        // booted, so the provider does not go off to verify the key.
        $_SERVER['HTTP_HOST'] = 'example.test';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.9';

        $this->makeForm('contact');
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_HOST'], $_SERVER['REMOTE_ADDR']);

        parent::tearDown();

        $this->cleanUp();
    }

    protected function fixtures(string $path = ''): string
    {
        return __DIR__.'/__fixtures__'.($path ? '/'.$path : '');
    }

    /**
     * Everything a test may have written: forms, their blueprints, submissions and the
     * addon's own copies on older versions of Statamic.
     */
    protected function cleanUp(): void
    {
        $files = new Filesystem;
        $skeleton = __DIR__.'/../vendor/orchestra/testbench-core/laravel';

        foreach ([
            $this->fixtures(),
            $skeleton.'/resources/blueprints/forms',
            $skeleton.'/content/alt-akismet',
            $skeleton.'/storage/forms',
        ] as $directory) {
            $files->deleteDirectory($directory);
        }
    }

    protected function makeForm(string $handle, bool $store = true)
    {
        Blueprint::make($handle)->setNamespace('forms')->setContents(['fields' => [
            ['handle' => 'name', 'field' => ['type' => 'text', 'display' => 'Name']],
            ['handle' => 'email', 'field' => ['type' => 'text', 'display' => 'Email']],
            ['handle' => 'message', 'field' => ['type' => 'textarea', 'display' => 'Message']],
        ]])->save();

        $form = Form::make($handle)->title(ucfirst($handle))->store($store);
        $form->save();

        return $form;
    }

    protected function submit(array $data = [], string $form = 'contact')
    {
        return $this->post('/!/forms/'.$form, $data + [
            'name' => 'Sam Example',
            'email' => 'sam@example.test',
            'message' => 'Could you call me back about a quote?',
        ]);
    }

    protected function submitHam(array $data = [], string $form = 'contact')
    {
        $this->akismet->spam = false;

        return $this->submit($data, $form);
    }

    protected function submitSpam(array $data = [], string $form = 'contact')
    {
        $this->akismet->spam = true;

        return $this->submit($data + ['message' => 'Cheap watches, click here'], $form);
    }

    protected function submissions(string $status)
    {
        return FormSubmission::query()->whereStatus($status)->get();
    }

    protected function superUser()
    {
        return tap(User::make()->id('super')->email('super@example.test')->makeSuper())->save();
    }

    protected function ownCopiesPath(): string
    {
        return base_path('content/alt-akismet');
    }
}
