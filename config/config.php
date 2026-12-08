<?php

declare(strict_types=1);

define('APP_NAME', 'Pajim Agency Limited');

define('BASE_URL', '/Pajim');

define('BASE_PATH', dirname(__DIR__));

define('TIMEZONE', 'Africa/Nairobi');

date_default_timezone_set(TIMEZONE);

define('CURRENCY', 'KES');

define('CURRENCY_SYMBOL', 'KES');

define('APP_ENV', 'development');

// Development error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}
