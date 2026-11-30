<?php

namespace AltDesign\AltAkismet\Tests;

/**
 * A site that keeps its form submissions in the database, through statamic/eloquent-driver.
 */
abstract class EloquentTestCase extends TestCase
{
    protected function getPackageProviders($app)
    {
        return array_merge(parent::getPackageProviders($app), [
            \Statamic\Eloquent\ServiceProvider::class,
        ]);
    }

    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        // The driver's own defaults (everything on files), as a site's published
        // config/statamic/eloquent-driver.php, with only form submissions in the database.
        $app['config']->set('statamic.eloquent-driver', require __DIR__.'/../vendor/statamic/eloquent-driver/config/eloquent-driver.php');
        $app['config']->set('statamic.eloquent-driver.form_submissions.driver', 'eloquent');
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            '2024_03_07_100000_create_form_submissions_table.php',
            '2024_05_15_100000_modify_form_submissions_id.php',
        ] as $migration) {
            (require __DIR__.'/../vendor/statamic/eloquent-driver/database/migrations/'.$migration)->up();
        }
    }
}
