<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP is working!<br>";
echo "PHP Version: " . phpversion() . "<br>";

// Test database
echo "<br><strong>Testing Database Connection:</strong><br>";

if (file_exists('db.php')) {
    echo "✓ db.php found<br>";
    require 'db.php';
    
    if (isset($conn)) {
        if ($conn->connect_error) {
            echo "❌ Connection failed: " . $conn->connect_error . "<br>";
        } else {
            echo "✓ Database connected!<br>";
            
            // Show all tables
            $result = $conn->query("SHOW TABLES");
            if ($result) {
                echo "<br><strong>Available Tables:</strong><br>";
                while ($row = $result->fetch_array()) {
                    echo "- " . $row[0] . "<br>";
                }
            }
        }
    } else {
        echo "❌ \$conn not defined in db.php<br>";
    }
} else {
    echo "❌ db.php not found!<br>";
}

echo "<br><strong>Session Test:</strong><br>";
session_start();
echo "Session ID: " . session_id() . "<br>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";

if (!isset($_SESSION['user_id'])) {
    echo "<br><strong style='color:red;'>⚠️ You are not logged in!</strong><br>";
    echo "Please <a href='login.php'>login first</a>";
}
?>
