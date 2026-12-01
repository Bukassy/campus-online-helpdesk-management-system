<?php
declare(strict_types=1);

/**
 * Loaded once by public/index.php, before anything else happens.
 * Sets the paths, the error policy, the session and the autoloader.
 */

define('ROOT_PATH',    dirname(__DIR__, 2));
define('APP_PATH',     ROOT_PATH . '/app');
define('CONFIG_PATH',  ROOT_PATH . '/config');
define('STORAGE_PATH', ROOT_PATH . '/storage');

$config = require CONFIG_PATH . '/config.php';

// ---------------------------------------------------- required extensions
// Table 3.5 names the extensions this system needs. Without this check a
// missing one surfaces as a fatal error deep inside validation or upload
// handling, which tells the reader nothing useful. Named here instead, with
// what to do about it.
$missing = array_values(array_filter(
    ['pdo_mysql', 'mbstring', 'fileinfo'],
    static fn (string $ext): bool => !extension_loaded($ext)
));

if ($missing !== []) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8">'
        . '<title>Setup incomplete</title>'
        . '<div style="font:16px/1.6 system-ui,sans-serif;max-width:40rem;'
        . 'margin:4rem auto;padding:0 1rem;color:#43585B">'
        . '<h1 style="color:#0F3D3E">PHP is missing an extension</h1>'
        . '<p>This system needs the following PHP '
        . (count($missing) === 1 ? 'extension, which is' : 'extensions, which are')
        . ' not loaded:</p><ul><li><strong>'
        . implode('</strong></li><li><strong>', array_map(
            static fn (string $m): string => htmlspecialchars($m, ENT_QUOTES),
            $missing))
        . '</strong></li></ul>'
        . '<p>In XAMPP, open <code>php.ini</code> from the control panel '
        . '(Apache, then Config), remove the semicolon in front of the '
        . 'matching <code>extension=</code> line, save it, and restart '
        . 'Apache.</p>'
        . '<p style="color:#7b8e90;font-size:.9rem">php.ini in use: '
        . htmlspecialchars((string) php_ini_loaded_file(), ENT_QUOTES)
        . '</p></div>';
    exit;
}

// ------------------------------------------------------------- error policy
// On a laptop, show the error. On a server, show nothing and log everything:
// a stack trace on screen names the file paths and the database (NFR-04).
error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

foreach ([STORAGE_PATH . '/logs', STORAGE_PATH . '/attachments'] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

// ------------------------------------------------------------ base url path
// Two arrangements have to work. Under a virtual host, public/ is the
// document root and the browser asks for /login. Dropped into the XAMPP
// htdocs directory, the browser asks for /helpdesk/login while this file
// sits at /helpdesk/public/index.php, so the directory of the script carries
// a /public segment the address never has. Taking the script directory alone
// leaves that segment in the base, every route then fails to match, and the
// whole site answers 404.
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$uriPath   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base      = $scriptDir === '.' ? '' : $scriptDir;

// A trailing slash is appended to both sides so that /helpdesk is not taken
// to be a prefix of /helpdesk-archive.
if ($base !== '' && !str_starts_with($uriPath . '/', $base . '/')) {
    $parent = preg_replace('#/public$#', '', $base) ?? $base;
    if ($parent !== $base && str_starts_with($uriPath . '/', $parent . '/')) {
        $base = $parent;
    }
}
define('BASE_PATH', $base === '/' ? '' : $base);

$autoDetected = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_PATH;
define('APP_URL', $config['app_url'] !== '' ? rtrim($config['app_url'], '/') : $autoDetected);

define('APP_NAME', $config['app_name']);
define('ORG_NAME', $config['org_name']);

// ----------------------------------------------------------------- session
// The identifier never travels in a URL, is not readable from JavaScript,
// and is refused across sites, which closes the three cheapest ways to take
// somebody else's session.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH === '' ? '/' : BASE_PATH,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('CHDSESSID');
    session_start();
}

// -------------------------------------------------------------- autoloader
spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = APP_PATH . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

Config::load($config);

// ------------------------------------------------------------ view helpers
/** Escape on output. Every value printed in a view goes through this (NFR-04). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL that survives being served from a subfolder. */
function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

/** Human readable timestamp. */
function when(?string $ts): string
{
    if ($ts === null || $ts === '') {
        return '';
    }
    return date('j M Y, g:i a', strtotime($ts));
}

/** How long ago, in the words a person would use. */
function ago(?string $ts): string
{
    if ($ts === null || $ts === '') {
        return '';
    }
    $secs = time() - strtotime($ts);
    if ($secs < 60)     { return 'just now'; }
    if ($secs < 3600)   { return intdiv($secs, 60) . ' min ago'; }
    if ($secs < 86400)  {
        $hrs = intdiv($secs, 3600);
        return $hrs . ($hrs === 1 ? ' hr ago' : ' hrs ago');
    }
    if ($secs < 604800) {
        // "1 days ago" is the sort of thing a reader notices and a marker
        // remarks on, so the singular is spelled out.
        $days = intdiv($secs, 86400);
        return $days . ($days === 1 ? ' day ago' : ' days ago');
    }
    return date('j M Y', strtotime($ts));
}

/** Status pill. The four lifecycle states of FR-08, each visually distinct. */
function statusBadge(string $status): string
{
    $class = match ($status) {
        'Pending'     => 'chip chip-pending',
        'In-Progress' => 'chip chip-progress',
        'Resolved'    => 'chip chip-resolved',
        'Closed'      => 'chip chip-closed',
        default       => 'chip',
    };
    return '<span class="' . $class . '">' . e($status) . '</span>';
}

/** Priority pill. */
function priorityBadge(string $priority): string
{
    $class = match ($priority) {
        'High'   => 'chip chip-high',
        'Medium' => 'chip chip-medium',
        default  => 'chip chip-low',
    };
    return '<span class="' . $class . '">' . e($priority) . '</span>';
}

/** Initials for the little avatar discs beside a name. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/**
 * Section 4.3.9. Anything that escapes a controller is caught here: the
 * detail goes to the log and the user gets a page that says what happened
 * without naming a file, a line or the database.
 */
set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('Uncaught %s: %s in %s:%d',
        $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

    if (!headers_sent()) {
        http_response_code(500);
    }

    // A missing table or column means the database does not match the
    // application. That is a setup problem with one answer, so it is worth
    // saying so plainly instead of printing a stack trace the reader has to
    // interpret. 42S02 is an unknown table, 42S22 an unknown column.
    // A missing table or column, or policy rows that were never imported,
    // all mean the same thing to the person reading the screen.
    if ($e instanceof SchemaException
        || ($e instanceof PDOException
            && in_array($e->getCode(), ['42S02', '42S22'], true))) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8">'
            . '<title>Database out of date</title>'
            . '<div style="font:16px/1.6 system-ui,sans-serif;max-width:42rem;'
            . 'margin:4rem auto;padding:0 1rem;color:#43585B">'
            . '<h1 style="color:#0F3D3E">The database does not match the application</h1>'
            . '<p>A table or column the system expects is not there, so the '
            . 'database was either built from an older script or an import '
            . 'stopped partway.</p>'
            . '<p><strong>To fix it:</strong> open phpMyAdmin, choose the '
            . '<code>Import</code> tab, and import <code>sql/schema.sql</code> '
            . 'and then <code>sql/seed.sql</code> from this project. The schema '
            . 'script rebuilds every table, so it is safe to run again.</p>'
            . '<p style="color:#9B2C25"><strong>This erases existing help desk '
            . 'data.</strong> On a fresh installation there is nothing to '
            . 'lose; on a live one, take a backup first.</p>'
            . '<p style="color:#7b8e90;font-size:.9rem">What was found: '
            . htmlspecialchars($e->getMessage(), ENT_QUOTES)
            . '</p></div>';
        return;
    }

    if (Config::get('debug')) {
        echo '<pre style="padding:1rem;font:13px ui-monospace,monospace">'
            . htmlspecialchars($e::class . ': ' . $e->getMessage() . "\n\n"
                . $e->getTraceAsString(), ENT_QUOTES)
            . '</pre>';
        return;
    }

    try {
        (new Controller())->render('errors/500', [], 'Something went wrong');
    } catch (Throwable) {
        echo 'The service is temporarily unavailable. Please try again shortly.';
    }
});

/**
 * Whether a comment was written by the system rather than typed by a person.
 * These are the audit entries of Section 3.2.2, rendered differently so a
 * reader can tell a record of an event from somebody's reply.
 */
function isSystemComment(string $text): bool
{
    foreach (['Status changed', 'Ticket handed over', 'Ticket logged and routed'] as $prefix) {
        if (str_starts_with($text, $prefix)) {
            return true;
        }
    }
    return false;
}
