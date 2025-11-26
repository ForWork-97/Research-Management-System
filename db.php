<?php
$host = 'localhost';
$user = 'rms_user';         // the user we created earlier
$pass = 'rms_password';     // the password we set
$db   = 'research_management_system';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>

