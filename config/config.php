<?php

declare(strict_types=1);

// Share the existing admin database and encryption configuration.
require_once dirname(__DIR__, 2) . '/admin.aaradhanai.in/config/config.php';

// All PHP date()/DateTime defaults use Indian time.
date_default_timezone_set('Asia/Kolkata');

if (!defined('SITE_URL')) {
    define('SITE_URL', 'http://localhost/aaradhanai.in');
}

if (!defined('ADMIN_SITE_URL')) {
    define('ADMIN_SITE_URL', 'http://localhost/admin.aaradhanai.in');
}

if (!defined('ADMIN_ROOT_PATH')) {
    define('ADMIN_ROOT_PATH', dirname(__DIR__, 2) . '/admin.aaradhanai.in');
}

if (!defined('APP_ENV')) {
    define('APP_ENV', 'development');
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'AARADHANAI_CUSTOMER');
}