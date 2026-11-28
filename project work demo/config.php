<?php
// Database settings. Keep production credentials outside this public repository.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'shopwise');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

define('APP_NAME', 'ShopWise');
define('APP_TAGLINE', 'Working Capital Intelligence for SMEs');
define('CURRENCY', 'GH₵');

date_default_timezone_set('Africa/Accra');
