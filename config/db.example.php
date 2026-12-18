
<?php
/**
 * Example database configuration.
 * Copy this file to db.php and update your local settings.
 */

$DB_HOST = "localhost";
$DB_USER = "your_database_username";
$DB_PASS = "your_database_password";
$DB_NAME = "freelancer_marketplace";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");
