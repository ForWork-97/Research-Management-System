<?php
session_start();
require 'db.php';

if (!isset($_GET['id'])) {
    header("Location: studentresearcher.php");
    exit;
}

$id = (int) $_GET['id'];
$success = $error = '';

// Fetch existing data
$stmt = $conn->prepare("SELECT * FROM student_researchers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_number = trim($_POST['student_number']);
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $home_address = trim($_POST['home_address']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $course_year_section = trim($_POST['course_year_section']);
    $research_adviser = trim($_POST['research_adviser']);
    $department = trim($_POST['department']);

    $stmt = $conn->prepare("UPDATE student_researchers 
        SET student_number=?, last_name=?, first_name=?, middle_name=?, home_address=?, email=?, mobile=?, course_year_section=?, research_adviser=?, department=? 
        WHERE id=?");
    $stmt->bind_param(
        "ssssssssssi",
        $student_number,
        $last_name,
        $first_name,
        $middle_name,
        $home_address,
        $email,
        $mobile,
        $course_year_section,
        $research_adviser,
        $department,
        $id
    );

    if ($stmt->execute()) {
        header("Location: studentresearcher.php");
        exit;
    } else {
        $error = "Error updating student information.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student Researcher</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            background: #ffffff;
            font-family: Arial, sans-serif;
        }

        /* Header */
        .top-header {
            background: #006400;
            color: white;
            display: flex;
            align-items: center;
            padding: 10px 20px;
        }
        .top-header a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
        }
        .top-header img {
            height: 40px;
            margin-right: 10px;
        }
        .top-header .univ-name {
            font-weight: bold;
            font-size: 16px;
        }

        /* Page Title */
        .page-title {
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            margin-top: 20px;
            letter-spacing: 1px;
            color: #006400;
        }

        /* Form Container */
        form {
            max-width: 800px;
            margin: 30px auto 40px auto;
            background: white;
            padding: 25px 30px;
            border-radius: 5px;
        }
        form .form-group {
            margin-bottom: 25px;
        }
        form label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
        }
        form input, form select {
            width: 100%;
            padding: 10px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 4px;
            margin-top: 4px;
        }
        form .row {
            display: flex;
            gap: 10px;
        }
        form .row .col {
            flex: 1;
        }

        /* Button */
        .submit-btn {
            background: #006400;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 15px;
        }
        .submit-btn:hover {
            background: #008000;
        }

        /* Messages */
        .msg-success {
            color: green;
            text-align: center;
            font-weight: 600;
            margin-top: 15px;
        }
        .msg-error {
            color: red;
            text-align: center;
            font-weight: 600;
            margin-top: 15px;
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="top-header">
    <a href="studentresearcher.php">
        <img src="assets/img/logo.png" alt="ESSU Logo">
        <div class="univ-name">EASTERN SAMAR STATE UNIVERSITY</div>
    </a>
</div>

<!-- Page Title -->
<div class="page-title">Edit Student Researcher</div>

<!-- Messages -->
<?php if ($success): ?><div class="msg-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="msg-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Form -->
<form method="POST">
    <div class="form-group">
        <label>Student Number</label>
        <input type="text" name="student_number" value="<?= htmlspecialchars($student['student_number']) ?>" required>
    </div>

    <div class="form-group">
        <label>Name of Student Researcher</label>
        <div class="row">
            <div class="col"><input type="text" name="last_name" placeholder="Last Name" value="<?= htmlspecialchars($student['last_name']) ?>" required></div>
            <div class="col"><input type="text" name="first_name" placeholder="First Name" value="<?= htmlspecialchars($student['first_name']) ?>" required></div>
            <div class="col"><input type="text" name="middle_name" placeholder="Middle Initial" value="<?= htmlspecialchars($student['middle_name']) ?>"></div>
        </div>
    </div>

    <div class="form-group">
        <label>Home Address</label>
        <input type="text" name="home_address" value="<?= htmlspecialchars($student['home_address']) ?>" required>
    </div>

    <div class="form-group">
        <label>Contact Numbers</label>
        <div class="row">
            <div class="col"><input type="text" name="mobile" placeholder="Mobile" value="<?= htmlspecialchars($student['mobile']) ?>" required></div>
            <div class="col"><input type="email" name="email" placeholder="Email Address" value="<?= htmlspecialchars($student['email']) ?>" required></div>
        </div>
    </div>

    <div class="form-group">
        <label>Course / Year & Section</label>
        <input type="text" name="course_year_section" value="<?= htmlspecialchars($student['course_year_section']) ?>" required>
    </div>

    <div class="form-group">
        <label>Research Adviser</label>
        <input type="text" name="research_adviser" value="<?= htmlspecialchars($student['research_adviser']) ?>">
    </div>

    <div class="form-group">
        <label>Department</label>
        <input type="text" name="department" value="<?= htmlspecialchars($student['department']) ?>">
    </div>

    <button type="submit" class="submit-btn">Update Student Researcher</button>
</form>

</body>
</html>

