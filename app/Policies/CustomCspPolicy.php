<?php
// App\Policies\CustomCspPolicy.php

namespace App\Policies;

use Spatie\Csp\Directive;
use Spatie\Csp\Policies\Basic;

class CustomCspPolicy extends Basic
{
    public function configure()
    {
        parent::configure();

        $allowed_resources = [
            'https://cdnjs.cloudflare.com',
            'https://fonts.googleapis.com',
            'https://code.ionicframework.com',
            'https://cdn.jsdelivr.net',
            'https://fonts.gstatic.com',
            'https://ph-live.slatic.net',
            'https://laravel.com',
            'https://*.google-analytics.com',
            'https://*.googletagmanager.com',
            'https://*.fumaco.org',
            'https://p16-oec-va.ibyteimg.com',
            'https://athena.fumaco.org'
        ];

        foreach ($allowed_resources as $resource) {
            $this->addDirective(Directive::DEFAULT, ["'self'", $resource]);
            $this->addDirective(Directive::SCRIPT, ["'self'", "'unsafe-hashes'", $resource]);
            $this->addDirective(Directive::STYLE, ["'self'", "'unsafe-hashes'", $resource]);
            $this->addDirective(Directive::IMG, ["'self'", $resource]);
            $this->addDirective(Directive::CONNECT, ["'self'", $resource]);
        }
    }
}
