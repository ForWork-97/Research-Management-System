<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (isset($_FILES['output_file'])) {
        $file = $_FILES['output_file'];
        echo json_encode([
            "success" => true,
            "file_received" => $file['name'],
            "size" => $file['size'],
            "error" => $file['error']
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "No file"]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<body>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="output_file">
    <button type="submit">Test Upload</button>
</form>
</body>
</html>
