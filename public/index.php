<?php
//updated
use CodeIgniter\Boot;
use Config\Paths;

/*
 *---------------------------------------------------------------
 * CHECK PHP VERSION udpate 2
 *---------------------------------------------------------------
 */

$minPhpVersion = '8.1'; // If you update this, don't forget to update `spark`.
if (version_compare(PHP_VERSION, $minPhpVersion, '<')) {
    $message = sprintf(
        'Your PHP version must be %s or higher to run CodeIgniter. Current version: %s',
        $minPhpVersion,
        PHP_VERSION,
    );

    header('HTTP/1.1 503 Service Unavailable.', true, 503);
    echo $message;

    exit(1);
}

/*
 *---------------------------------------------------------------
 * SET THE CURRENT DIRECTORY
 *---------------------------------------------------------------
 */

// Path to the front controller (this file)
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);

// Ensure the current directory is pointing to the front controller's directory
if (getcwd() . DIRECTORY_SEPARATOR !== FCPATH) {
    chdir(FCPATH);
}

/*
 *---------------------------------------------------------------
 * BOOTSTRAP THE APPLICATION
 *---------------------------------------------------------------
 * This process sets up the path constants, loads and registers
 * our autoloader, along with Composer's, loads our constants
 * and fires up an environment-specific bootstrapping.
 */

// LOAD OUR PATHS CONFIG FILE
// This is the line that might need to be changed, depending on your folder structure.
require FCPATH . '../app/Config/Paths.php';
// ^^^ Change this line if you move your application folder

$paths = new Paths();

// LOAD THE FRAMEWORK BOOTSTRAP FILE
require $paths->systemDirectory . '/Boot.php';

// Let this installation's explicit .env mode override hosting environment values.
// Database selection remains controlled independently by BrowserMode.
require_once $paths->systemDirectory . '/Config/DotEnv.php';
$environmentValues = (new \CodeIgniter\Config\DotEnv($paths->appDirectory . '/../'))->parse();
if (isset($environmentValues['CI_ENVIRONMENT'])) {
    $_ENV['CI_ENVIRONMENT'] = $_SERVER['CI_ENVIRONMENT'] = $environmentValues['CI_ENVIRONMENT'];
    putenv('CI_ENVIRONMENT=' . $environmentValues['CI_ENVIRONMENT']);
}
unset($environmentValues);

exit(Boot::bootWeb($paths));
