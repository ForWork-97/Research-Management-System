<?php
// DIAGNOSTIC VERSION - Shows all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!DOCTYPE html><html><head><title>Debug</title></head><body>";
echo "<h1>Debugging Research.php</h1>";

// Step 1: Check session
echo "<h2>Step 1: Session Check</h2>";
session_start();
echo "✓ Session started<br>";
echo "Session ID: " . session_id() . "<br>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Username: " . ($_SESSION['username'] ?? 'NOT SET') . "<br>";
echo "User Role: " . ($_SESSION['user_role'] ?? 'NOT SET') . "<br>";

if (!isset($_SESSION['user_id'])) {
    echo "<strong style='color:red;'>⚠️ WARNING: No user_id in session. You need to login first!</strong><br>";
    echo "<a href='login.php'>Go to Login</a>";
    exit;
}

// Step 2: Check db.php
echo "<h2>Step 2: Database Connection Check</h2>";
if (!file_exists('db.php')) {
    die("<strong style='color:red;'>❌ ERROR: db.php file not found!</strong>");
}
echo "✓ db.php file exists<br>";

require 'db.php';

if (!isset($conn)) {
    die("<strong style='color:red;'>❌ ERROR: \$conn variable not set in db.php</strong>");
}
echo "✓ \$conn variable exists<br>";

if ($conn->connect_error) {
    die("<strong style='color:red;'>❌ DATABASE ERROR: " . $conn->connect_error . "</strong>");
}
echo "✓ Database connected successfully<br>";

// Step 3: Check tables exist
echo "<h2>Step 3: Table Existence Check</h2>";
$required_tables = [
    'users',
    'faculty_researchers',
    'faculty_projects',
    'student_researchers',
    'research_outputs'
];

foreach ($required_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Table '$table' exists<br>";
    } else {
        echo "<strong style='color:red;'>❌ Table '$table' MISSING!</strong><br>";
    }
}

// Step 4: Check optional tables
echo "<h2>Step 4: Optional Tables Check</h2>";
$optional_tables = [
    'faculty_research_outputs',
    'student_research_outputs',
    'faculty_project_costs',
    'faculty_project_team',
    'student_research_team',
    'activity_logs'
];

foreach ($optional_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ Table '$table' exists<br>";
    } else {
        echo "<strong style='color:orange;'>⚠️ Table '$table' missing (optional)</strong><br>";
    }
}

// Step 5: Test queries
echo "<h2>Step 5: Test Queries</h2>";

// Test faculty count
$result = $conn->query("SELECT COUNT(*) as c FROM faculty_researchers");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✓ Faculty count: " . $row['c'] . "<br>";
} else {
    echo "<strong style='color:red;'>❌ Query failed: " . $conn->error . "</strong><br>";
}

// Test student count
$result = $conn->query("SELECT COUNT(*) as c FROM student_researchers");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✓ Student count: " . $row['c'] . "<br>";
} else {
    echo "<strong style='color:red;'>❌ Query failed: " . $conn->error . "</strong><br>";
}

// Step 6: Check ActivityLogger
echo "<h2>Step 6: ActivityLogger Check</h2>";
if (file_exists('ActivityLogger.php')) {
    echo "✓ ActivityLogger.php exists<br>";
    try {
        require 'ActivityLogger.php';
        echo "✓ ActivityLogger.php loaded<br>";
        $logger = new ActivityLogger($conn, $_SESSION['user_id']);
        echo "✓ ActivityLogger instantiated<br>";
    } catch (Exception $e) {
        echo "<strong style='color:orange;'>⚠️ ActivityLogger error: " . $e->getMessage() . "</strong><br>";
    }
} else {
    echo "<strong style='color:orange;'>⚠️ ActivityLogger.php not found (optional)</strong><br>";
}

// Step 7: Check image file
echo "<h2>Step 7: Assets Check</h2>";
if (file_exists('essu.png')) {
    echo "✓ essu.png exists<br>";
} else {
    echo "<strong style='color:orange;'>⚠️ essu.png not found (logo will be missing)</strong><br>";
}

// Step 8: Test all table queries
echo "<h2>Step 8: Test All Dashboard Queries</h2>";

$test_queries = [
    "Faculty Projects" => "SELECT COUNT(*) as c FROM faculty_projects",
    "Faculty Ongoing" => "SELECT COUNT(*) as c FROM faculty_projects WHERE project_status IN ('on-going', 'ongoing')",
    "Faculty Completed" => "SELECT COUNT(*) as c FROM faculty_projects WHERE project_status='completed'",
    "Research Outputs" => "SELECT COUNT(*) as c FROM research_outputs",
    "Student Ongoing" => "SELECT COUNT(*) as c FROM research_outputs WHERE status='on-going'",
    "Student Completed" => "SELECT COUNT(*) as c FROM research_outputs WHERE status='completed'"
];

foreach ($test_queries as $name => $query) {
    $result = $conn->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✓ $name: " . $row['c'] . "<br>";
    } else {
        echo "<strong style='color:red;'>❌ $name failed: " . $conn->error . "</strong><br>";
    }
}

echo "<h2>✅ Diagnostics Complete!</h2>";
echo "<p>If all checks passed, <a href='research.php'><strong>Click here to try research.php again</strong></a></p>";
echo "<p>If there are errors above, please fix them first.</p>";

echo "</body></html>";
?>
