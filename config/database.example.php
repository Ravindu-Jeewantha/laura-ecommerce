<?php
/**
 * database.example.php
 * ---------------------------------------------------------------
 * TEMPLATE — copy this file to "database.php" in this same folder,
 * then fill in your real database credentials there. "database.php"
 * is listed in .gitignore on purpose, so your real credentials are
 * never committed to GitHub. This example file (with placeholder
 * values only) is what's safe to keep in the public repo.
 *
 * On Windows/WAMP:
 *   copy config\database.example.php config\database.php
 *
 * On Mac/Linux:
 *   cp config/database.example.php config/database.php
 *
 * Then edit the four values below in your new database.php.
 * ---------------------------------------------------------------
 */

define('DB_HOST', 'localhost');       // On live hosting this is often NOT "localhost" — check your host's control panel
define('DB_NAME', 'laura_ecommerce'); // Your actual database name (hosts often prefix it, e.g. epiz_12345_laura_ecommerce)
define('DB_USER', 'root');            // Your actual database username
define('DB_PASS', '');                // Your actual database password

function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            die('Sorry, something went wrong connecting to the database. Please try again later.');
        }
    }

    return $pdo;
}