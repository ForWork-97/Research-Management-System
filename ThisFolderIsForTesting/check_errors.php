<?php
/**
 * PHP Error Checker
 * This will help you find what's causing the empty response
 */

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>PHP Error Checker</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        h1 { color: #4ec9b0; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .warning { color: #ce9178; }
        pre { background: #252526; padding: 15px; border-radius: 5px; overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #3e3e42; padding: 10px; text-align: left; }
        th { background: #252526; }
    </style>
</head>
<body>";

echo "<h1>🔍 PHP Environment Check</h1>";

// Check PHP version
echo "<h2>PHP Version</h2>";
echo "<pre>" . phpversion() . "</pre>";

// Check if required extensions are loaded
echo "<h2>Required Extensions</h2>";
$required_extensions = ['mysqli', 'fileinfo', 'json'];
echo "<table>";
echo "<tr><th>Extension</th><th>Status</th></tr>";
foreach ($required_extensions as $ext) {
    $loaded = extension_loaded($ext);
    $status = $loaded ? '<span class="success">✓ Loaded</span>' : '<span class="error">✗ Not Loaded</span>';
    echo "<tr><td>$ext</td><td>$status</td></tr>";
}
echo "</table>";

// Check upload settings
echo "<h2>Upload Configuration</h2>";
echo "<table>";
$upload_settings = [
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_execution_time' => ini_get('max_execution_time'),
    'max_input_time' => ini_get('max_input_time'),
    'memory_limit' => ini_get('memory_limit'),
    'file_uploads' => ini_get('file_uploads') ? 'Enabled' : 'Disabled',
    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
];
echo "<tr><th>Setting</th><th>Value</th></tr>";
foreach ($upload_settings as $key => $value) {
    echo "<tr><td>$key</td><td>$value</td></tr>";
}
echo "</table>";

// Check error log location
echo "<h2>Error Log Settings</h2>";
echo "<table>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td>error_log</td><td>" . (ini_get('error_log') ?: 'default') . "</td></tr>";
echo "<tr><td>log_errors</td><td>" . (ini_get('log_errors') ? 'On' : 'Off') . "</td></tr>";
echo "<tr><td>display_errors</td><td>" . (ini_get('display_errors') ? 'On' : 'Off') . "</td></tr>";
echo "</table>";

// Check database connection
echo "<h2>Database Connection Test</h2>";
if (file_exists('db.php')) {
    try {
        require 'db.php';
        if (isset($conn) && $conn->ping()) {
            echo "<pre class='success'>✓ Database connection successful</pre>";
        } else {
            echo "<pre class='error'>✗ Database connection failed</pre>";
        }
    } catch (Exception $e) {
        echo "<pre class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
    }
} else {
    echo "<pre class='error'>✗ db.php file not found</pre>";
}

// Check ActivityLogger
echo "<h2>ActivityLogger Test</h2>";
if (file_exists('ActivityLogger.php')) {
    echo "<pre class='success'>✓ ActivityLogger.php exists</pre>";
    try {
        require_once 'ActivityLogger.php';
        echo "<pre class='success'>✓ ActivityLogger.php loaded successfully</pre>";
    } catch (Exception $e) {
        echo "<pre class='error'>✗ Error loading ActivityLogger: " . htmlspecialchars($e->getMessage()) . "</pre>";
    }
} else {
    echo "<pre class='error'>✗ ActivityLogger.php file not found</pre>";
}

// Check directory permissions
echo "<h2>Directory Permissions</h2>";
$dirs_to_check = [
    '.',
    'uploads',
    'uploads/research_outputs'
];

echo "<table>";
echo "<tr><th>Directory</th><th>Exists</th><th>Writable</th><th>Permissions</th></tr>";
foreach ($dirs_to_check as $dir) {
    $exists = is_dir($dir);
    $writable = $exists ? is_writable($dir) : false;
    $perms = $exists ? substr(sprintf('%o', fileperms($dir)), -4) : 'N/A';
    
    $exist_status = $exists ? '<span class="success">Yes</span>' : '<span class="error">No</span>';
    $write_status = $writable ? '<span class="success">Yes</span>' : '<span class="error">No</span>';
    
    echo "<tr><td>$dir</td><td>$exist_status</td><td>$write_status</td><td>$perms</td></tr>";
}
echo "</table>";

// Check if we can write a test file
echo "<h2>File Write Test</h2>";
$test_dir = 'uploads/research_outputs';
if (is_dir($test_dir)) {
    $test_file = $test_dir . '/test_' . time() . '.txt';
    if (@file_put_contents($test_file, 'test')) {
        echo "<pre class='success'>✓ Successfully created test file: $test_file</pre>";
        @unlink($test_file);
        echo "<pre class='success'>✓ Successfully deleted test file</pre>";
    } else {
        echo "<pre class='error'>✗ Cannot write to $test_dir</pre>";
        echo "<pre class='warning'>Run: chmod 755 $test_dir</pre>";
    }
} else {
    echo "<pre class='warning'>Directory $test_dir does not exist. Create it first.</pre>";
}

// Show recent PHP errors from log
echo "<h2>Recent PHP Errors (if available)</h2>";
$error_log_path = ini_get('error_log');
if ($error_log_path && file_exists($error_log_path) && is_readable($error_log_path)) {
    $log_lines = @file($error_log_path);
    if ($log_lines) {
        $recent_lines = array_slice($log_lines, -20); // Last 20 lines
        echo "<pre style='max-height: 300px; overflow-y: auto;'>";
        echo htmlspecialchars(implode('', $recent_lines));
        echo "</pre>";
    } else {
        echo "<pre class='warning'>Error log exists but cannot read it</pre>";
    }
} else {
    echo "<pre class='warning'>Error log not found or not readable at: " . ($error_log_path ?: 'default location') . "</pre>";
    echo "<pre class='warning'>Check Apache/PHP error logs in:</pre>";
    echo "<pre>/var/log/apache2/error.log
/var/log/php-fpm/error.log
/var/log/nginx/error.log</pre>";
}

// Instructions
echo "<h2>📋 Next Steps</h2>";
echo "<pre class='warning'>
1. If any extensions are missing, install them
2. If database connection failed, check db.php
3. If directories don't exist or aren't writable, run setup_uploads.php
4. Check the error log above for specific PHP errors
5. After fixing issues, try uploading again
</pre>";

echo "<a href='faculty_research_outputs.php?project_id=1' style='color: #4ec9b0;'>← Back to Research Outputs</a>";

echo "</body></html>";
?>
