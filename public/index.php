<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

// Disable debug mode completely if NO_DEBUG is set
if (isset($_ENV['NO_DEBUG']) || isset($_SERVER['NO_DEBUG']) || (getenv('NO_DEBUG') !== false)) {
    $_SERVER['APP_DEBUG'] = '0';
    $_ENV['APP_DEBUG'] = '0';
}

return function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
}; 