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
            'https://laravel.com'
        ];

        foreach ($allowed_resources as $resource) {
            $this->addDirective(Directive::DEFAULT, ["'self'", $resource, 'localhost', '10.0.49.27']);
            $this->addDirective(Directive::SCRIPT, ["'self'", "'unsafe-inline'", $resource, 'localhost', '10.0.49.27']);
            $this->addDirective(Directive::STYLE, ["'self'", "'unsafe-inline'", $resource, 'localhost', '10.0.49.27']);
            $this->addDirective(Directive::IMG, ["'self'", $resource, 'localhost', '10.0.49.27']);
        }
    }
}
