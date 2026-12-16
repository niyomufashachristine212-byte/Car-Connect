<?php
declare(strict_types=1);

// Easiest: run  php database/setup.php  and it writes db_config.php for you.
// Or copy this file to db_config.php and fill in your own credentials.
// db_config.php is ignored by Git, so every computer keeps its own. Use a dedicated MySQL user, not root.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'car_connect_app');
define('DB_PASS', 'change-me');
define('DB_NAME', 'car_connect');
