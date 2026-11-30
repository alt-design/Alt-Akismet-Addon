<?php

namespace AltDesign\AltAkismet;

use AltDesign\AltAkismet\Akismet\Client;
use AltDesign\AltAkismet\Events\AltFormSubmitted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use AltDesign\AltAkismet\Support\AltToolsNav;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{

    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',
    ];

    protected $vite = [
        'input' => [
            'resources/js/alt-akismet-addon.js',
            'resources/css/alt-akismet-addon.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    public function registerPermissions()
    {
        Permission::register('view alt-akismet')
            ->label('View Alt Akismet');
    }

    public function registerEvents()
    {
        Event::subscribe(AltFormSubmitted::class);
    }

    public function addToNav()
    {
        Nav::extend(function ($nav) {
            AltToolsNav::add($nav, 'spam', 'Alt Akismet', 'alt-akismet.index', 'view alt-akismet', ['filter', 'filter']);
        });
    }

    // Authenticates your Akismet API key
    function akismet_verify_key( $key ) {
        // Deal with dodgy requests
        if(!isset($_SERVER['HTTP_HOST'])) {
            return false;
        }

        return Cache::remember('alt_is_valid_akismet', 60 * 60 * 24, function() use($key) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";

            return app(Client::class)->verifyKey($key, $protocol . "://" . $_SERVER['HTTP_HOST']);
        });
    }

    public function bootAddon()
    {
        $this->akismet_verify_key(config('alt-akismet.api_key'));
        $this->addToNav();
        $this->registerPermissions();
        $this->registerEvents();
    }
}
