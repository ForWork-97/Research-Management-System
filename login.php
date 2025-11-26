<?php
require 'db.php';
session_start();
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT id, password, role, coordinator_type FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($uid, $hash, $role, $coordinator_type);
    if ($stmt->fetch()) {
        if (password_verify($password, $hash)) {
            $_SESSION['user_id'] = $uid;
            $_SESSION['username'] = $username;
            $_SESSION['user_role'] = $role;
            $_SESSION['coordinator_type'] = $coordinator_type;
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Invalid username or password.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RMS - Login</title>
    <link rel="stylesheet" href="loginstyle.css">

</head>
<body>
    <div class="login-wrapper">
        <div class="logo-container">
            <img src="essu.png" alt="University Logo" class="logo">
            <div class="university-name">Eastern Samar State University</div>
            <div class="system-subtitle">Research Management System</div>
        </div>

        <div class="login-container">
            <div class="form-title">Welcome Back</div>
            <div class="form-subtitle">Sign in to continue to your account</div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <strong>⚠️ <?= htmlspecialchars($error) ?></strong>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required autofocus>
                </div>
                
                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>

                <div class="form-buttons">
                    <button type="button" class="btn btn-register" onclick="window.location.href='register.php'">Register</button>
                    <button type="submit" class="btn btn-login">Login</button>
                </div>
            </form>

            <div class="footer-text">
                © <?php echo date("Y"); ?> ESSU. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>
