<?php
declare(strict_types=1);

/*
 * One-step setup for a new computer:
 *
 *   php database/setup.php                 interactive: asks for the MySQL details
 *   php database/setup.php --reset         same, but wipes the tables and reloads the demo data
 *   php database/setup.php --host=127.0.0.1 --port=3306 --user=root --pass=secret --db=car_connect
 *                                          non-interactive (any option left out is asked for,
 *                                          or taken from an existing include/db_config.php)
 *   php database/setup.php --yes           accept the defaults / existing config without asking
 *
 * It checks PHP, writes include/db_config.php, creates the database if it does not exist,
 * runs database/install.php (creates/migrates every table and loads the demo data when the
 * database is empty) and creates the upload folders. Safe to run again at any time: existing
 * data is kept unless --reset is given.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line: php database/setup.php');
}

$root = dirname(__DIR__);
$configFile = $root . '/include/db_config.php';

function out(string $text = ''): void
{
    fwrite(STDOUT, $text . PHP_EOL);
}

function fail(string $text): never
{
    fwrite(STDERR, PHP_EOL . 'ERROR: ' . $text . PHP_EOL);
    exit(1);
}

function ask(string $question, string $default, bool $secret = false): string
{
    $label = $secret ? ($default !== '' ? ' [keep current]' : ' [empty]') : ($default !== '' ? " [$default]" : '');
    fwrite(STDOUT, $question . $label . ': ');
    $answer = fgets(STDIN);
    $answer = $answer === false ? '' : trim($answer);
    return $answer === '' ? $default : $answer;
}

// ---- options ----------------------------------------------------------------
$options = getopt('', ['host:', 'port:', 'user:', 'pass::', 'db:', 'reset', 'yes', 'help']);
if (isset($options['help'])) {
    out(trim((string) preg_replace('/^ ?\*\/?/m', '', explode('*/', explode('/*', (string) file_get_contents(__FILE__), 2)[1])[0])));
    exit;
}
$reset = isset($options['reset']);
$assumeYes = isset($options['yes']) || !stream_isatty(STDIN);

out('Car Connect setup');
out('=================');

// ---- 1. PHP requirements --------------------------------------------------------
out('');
out('1/5 Checking PHP ...');
$problems = [];
if (PHP_VERSION_ID < 80100) {
    $problems[] = 'PHP 8.1 or newer is required (you have ' . PHP_VERSION . ').';
}
foreach (['mysqli', 'fileinfo', 'mbstring'] as $extension) {
    if (!extension_loaded($extension)) {
        $problems[] = "The PHP extension '$extension' is not enabled. In php.ini remove the ';' before 'extension=$extension' and run setup again.";
    }
}
if ($problems) {
    fail(implode(PHP_EOL . '       ', $problems) . PHP_EOL . '       php.ini in use: ' . (php_ini_loaded_file() ?: 'none (copy php.ini-development to php.ini next to php.exe)'));
}
out('    PHP ' . PHP_VERSION . ' with mysqli, fileinfo and mbstring: OK');
if (!extension_loaded('gd')) {
    out('    (optional) the gd extension is off; the site works without it.');
}

// ---- 2. database settings ----------------------------------------------------------
out('');
out('2/5 Database connection ...');
$current = ['host' => '127.0.0.1', 'port' => '3306', 'user' => 'root', 'pass' => '', 'db' => 'car_connect'];
if (is_file($configFile)) {
    $text = (string) file_get_contents($configFile);
    foreach (['DB_HOST' => 'host', 'DB_USER' => 'user', 'DB_PASS' => 'pass', 'DB_NAME' => 'db', 'DB_PORT' => 'port'] as $constant => $key) {
        if (preg_match("/define\\(\\s*'$constant'\\s*,\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*\\)/", $text, $m)) {
            $current[$key] = stripcslashes($m[1]);
        } elseif (preg_match("/define\\(\\s*'$constant'\\s*,\\s*(\\d+)\\s*\\)/", $text, $m)) {
            $current[$key] = $m[1];
        }
    }
    out('    Found include/db_config.php (its values are the defaults below).');
}
$settings = [];
foreach (['host' => 'MySQL host', 'port' => 'MySQL port', 'user' => 'MySQL user', 'pass' => 'MySQL password', 'db' => 'Database name'] as $key => $label) {
    if (array_key_exists($key, $options)) {
        $settings[$key] = $options[$key] === false ? '' : (string) $options[$key];
    } elseif ($assumeYes) {
        $settings[$key] = $current[$key];
    } else {
        $settings[$key] = ask('    ' . $label, $current[$key], $key === 'pass');
    }
}
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $settings['db'])) {
    fail('The database name may only contain letters, digits and underscores.');
}
if (!ctype_digit($settings['port'])) {
    fail('The port must be a number, e.g. 3306.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$server = @mysqli_connect($settings['host'], $settings['user'], $settings['pass'], null, (int) $settings['port']);
if ($server === false) {
    fail('Could not connect to MySQL at ' . $settings['host'] . ':' . $settings['port'] . ' as ' . $settings['user'] . ': ' . mysqli_connect_error()
        . PHP_EOL . '       Check that MySQL/MariaDB is running (XAMPP: start MySQL in the control panel) and that the user and password are right.');
}
out('    Connected to MySQL ' . mysqli_get_server_info($server) . ': OK');

// ---- 3. database ---------------------------------------------------------------------
out('');
out('3/5 Database `' . $settings['db'] . '` ...');
if (!mysqli_query($server, 'CREATE DATABASE IF NOT EXISTS `' . $settings['db'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) {
    fail('Could not create the database: ' . mysqli_error($server) . PHP_EOL . '       Create it yourself or use a MySQL user that may create databases.');
}
mysqli_close($server);
out('    Ready.');

// Write the config the site uses (git-ignored, so every computer keeps its own).
$export = static fn(string $value): string => "'" . addcslashes($value, "'\\") . "'";
$config = "<?php\ndeclare(strict_types=1);\n\n"
    . "// Written by database/setup.php. This file is git-ignored: each computer keeps its own.\n"
    . "define('DB_HOST', " . $export($settings['host']) . ");\n"
    . "define('DB_PORT', " . (int) $settings['port'] . ");\n"
    . "define('DB_USER', " . $export($settings['user']) . ");\n"
    . "define('DB_PASS', " . $export($settings['pass']) . ");\n"
    . "define('DB_NAME', " . $export($settings['db']) . ");\n";
if (!is_file($configFile) || (string) file_get_contents($configFile) !== $config) {
    if (file_put_contents($configFile, $config) === false) {
        fail('Could not write ' . $configFile);
    }
    out('    Saved include/db_config.php');
}

// ---- 4. tables, migrations and demo data ------------------------------------------------
out('');
out('4/5 Tables, migrations and demo data ...');
if ($reset && !$assumeYes) {
    $confirm = strtolower(ask('    --reset DELETES every table in `' . $settings['db'] . '` and reloads the demo data. Type yes to continue', 'no'));
    if ($confirm !== 'yes') {
        fail('Cancelled. Nothing was changed.');
    }
}
$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/install.php') . ($reset ? ' --reset' : '');
passthru($command, $exitCode);
if ($exitCode !== 0) {
    fail('database/install.php failed (exit code ' . $exitCode . '). See the message above.');
}

// ---- 5. folders ---------------------------------------------------------------------------
out('');
out('5/5 Upload folders ...');
$folders = [
    $root . '/uploads/cars' => 0755,
    $root . '/uploads/profiles' => 0755,
    dirname($root) . '/car_connect_private/owner_ids' => 0700, // KYC documents, outside the website folder
];
foreach ($folders as $folder => $mode) {
    if (!is_dir($folder) && !mkdir($folder, $mode, true) && !is_dir($folder)) {
        fail('Could not create ' . $folder);
    }
    if (!is_writable($folder)) {
        fail($folder . ' is not writable.');
    }
    out('    ' . realpath($folder));
}

// ---- done -----------------------------------------------------------------------------------
$conn = mysqli_connect($settings['host'], $settings['user'], $settings['pass'], $settings['db'], (int) $settings['port']);
$count = static fn(string $table): int => (int) mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM `$table`"))[0];
out('');
out('Setup complete.');
out(sprintf('    %d users, %d cars, %d bookings, %d notifications in `%s`.', $count('users'), $count('cars'), $count('bookings'), $count('notifications'), $settings['db']));
out('');
out('Start the site:   php -S localhost:8000 -t .');
out('Then open:        http://localhost:8000');
out('Demo logins (password Password@123): admin@carconnect.rw, eric@carconnect.rw (owner), aline@carconnect.rw (owner awaiting KYC review), jean@carconnect.rw (renter)');
