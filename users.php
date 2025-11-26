<?php
session_start();

// STRICT ADMIN-ONLY ACCESS CHECK
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // Redirect non-admin users to dashboard or login
    if (isset($_SESSION['user_id'])) {
        // User is logged in but not an admin - redirect to dashboard
        header("Location: research.php");
    } else {
        // User is not logged in - redirect to login
        header("Location: login.php");
    }
    exit;
}

require 'db.php';
require 'ActivityLogger.php';

// Initialize activity logger
$logger = new ActivityLogger($conn, $_SESSION['user_id']);
$logger->logView('users', null, 'Accessed user management page');

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'update') {
            $userId = intval($_POST['user_id']);
            $username = trim($_POST['username']);
            $role = $_POST['role'];
            $coordinator_type = ($role === 'coordinator') ? $_POST['coordinator_type'] : NULL;
            $password = trim($_POST['password'] ?? '');
            
            // Validate
            if (empty($username) || empty($role)) {
                throw new Exception("Username and role are required.");
            }
            
            // Check if username exists (excluding current user)
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->bind_param("si", $username, $userId);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                throw new Exception("Username already exists.");
            }
            
            // Update user
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    throw new Exception("Password must be at least 6 characters long.");
                }
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ?, coordinator_type = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $username, $hashedPassword, $role, $coordinator_type, $userId);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, role = ?, coordinator_type = ? WHERE id = ?");
                $stmt->bind_param("sssi", $username, $role, $coordinator_type, $userId);
            }
            
            if ($stmt->execute()) {
                $logger->log('update', "Updated user: $username (ID: $userId)", 'users', $userId);
                $message = "User updated successfully!";
                $messageType = "success";
            } else {
                throw new Exception("Failed to update user.");
            }
            
        } elseif ($action === 'delete') {
            $userId = intval($_POST['user_id']);
            
            // Prevent deleting yourself
            if ($userId == $_SESSION['user_id']) {
                throw new Exception("You cannot delete your own account.");
            }
            
            // Get username before deletion for logging
            $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $username = $result->fetch_assoc()['username'];
            
            // Delete user
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            
            if ($stmt->execute()) {
                $logger->log('delete', "Deleted user: $username (ID: $userId)", 'users', $userId);
                $message = "User deleted successfully!";
                $messageType = "success";
            } else {
                throw new Exception("Failed to delete user.");
            }
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = "error";
    }
}

// Get all users
$users = [];
$result = $conn->query("SELECT id, username, role, coordinator_type, created_at FROM users ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Get statistics
$totalUsers = count($users);
$adminCount = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'admin'")->fetch_assoc()['c'];
$coordinatorCount = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'coordinator'")->fetch_assoc()['c'];
$facultyCoordCount = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'coordinator' AND coordinator_type = 'faculty'")->fetch_assoc()['c'];
$studentCoordCount = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'coordinator' AND coordinator_type = 'student'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="usersStyle.css">
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <img src="essu.png" alt="logo">
        <h3>Research Management</h3>
    </div>
    <div class="sidebar-nav">
        <a href="research.php"><i class="fa fa-dashboard"></i> Dashboard</a>
        <a href="facultyresearcher.php"><i class="fa fa-chalkboard-teacher"></i> Faculty</a>
        <a href="studentresearcher.php"><i class="fa fa-user-graduate"></i> Students</a>
        <a href="users.php" class="active"><i class="fa fa-users-cog"></i> User Management</a>
        <a href="activity_logs.php"><i class="fa fa-history"></i> Activity Logs</a>
        <a href="index.php"><i class="fa fa-home"></i> Homepage</a>
    </div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <div class="header-title-icon">
                <i class="fa-solid fa-users-cog"></i>
            </div>
            <div class="header-title-text">
                <h1>User Management</h1>
                <p>Manage system users and access control</p>
            </div>
        </div>
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
            </div>
            <span><strong><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong></span>
            <span class="role-badge">Admin</span>
        </div>
    </div>

    <div class="content">
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fa fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <div class="number"><?= $totalUsers ?></div>
                        <div class="label">Total Users</div>
                    </div>
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);">
                        <i class="fa fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <div class="number"><?= $adminCount ?></div>
                        <div class="label">Administrators</div>
                    </div>
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--accent) 0%, #34d399 100%);">
                        <i class="fa fa-shield-halved"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <div class="number"><?= $facultyCoordCount ?></div>
                        <div class="label">Faculty Coord</div>
                    </div>
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--warning) 0%, #fbbf24 100%);">
                        <i class="fa fa-chalkboard-user"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-content">
                    <div class="stat-info">
                        <div class="number"><?= $studentCoordCount ?></div>
                        <div class="label">Student Coord</div>
                    </div>
                    <div class="stat-icon" style="background: linear-gradient(135deg, var(--purple) 0%, #a78bfa 100%);">
                        <i class="fa fa-user-graduate"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="table-section">
            <div class="table-header">
                <div class="table-title">
                    <i class="fa fa-list"></i>
                    All System Users
                </div>
            </div>
            <div class="table-container">
                <?php if (empty($users)): ?>
                    <div class="empty-state">
                        <i class="fa fa-users-slash"></i>
                        <p>No users found in the system</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Coordinator Type</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                            </div>
                                            <div class="user-details">
                                                <div class="username"><?= htmlspecialchars($user['username']) ?></div>
                                                <div class="user-id">ID: <?= $user['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $user['role'] ?>">
                                            <i class="fa fa-<?= $user['role'] === 'admin' ? 'shield-halved' : 'user-tie' ?>"></i>
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['role'] === 'coordinator'): ?>
                                            <?php if ($user['coordinator_type']): ?>
                                                <span class="badge badge-<?= $user['coordinator_type'] ?>">
                                                    <i class="fa fa-<?= $user['coordinator_type'] === 'faculty' ? 'chalkboard-user' : 'user-graduate' ?>"></i>
                                                    <?= ucfirst($user['coordinator_type']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--gray-400);">Not Set</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--gray-400);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y - g:i A', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="btn btn-secondary btn-small btn-edit" 
                                                    data-id="<?= $user['id'] ?>"
                                                    data-username="<?= htmlspecialchars($user['username']) ?>"
                                                    data-role="<?= $user['role'] ?>"
                                                    data-coordinator-type="<?= $user['coordinator_type'] ?? '' ?>"
                                                    style="margin-right: 8px;">
                                                <i class="fa fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-danger btn-small btn-delete" 
                                                    data-id="<?= $user['id'] ?>" 
                                                    data-username="<?= htmlspecialchars($user['username']) ?>">
                                                <i class="fa fa-trash"></i> Delete
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-danger btn-small" disabled title="You cannot modify your own account">
                                                <i class="fa fa-lock"></i> Protected
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <?php if (!empty($recentActivity)): ?>
        <div class="activity-section">
            <div class="activity-header">
                <i class="fa fa-clock-rotate-left"></i>
                <h3>Recent User Activity</h3>
            </div>
            <div class="activity-list">
                <?php foreach ($recentActivity as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?= $activity['action_type'] ?>">
                            <i class="fa fa-<?= 
                                $activity['action_type'] === 'create' ? 'plus' : 
                                ($activity['action_type'] === 'delete' ? 'trash' : 'eye') 
                            ?>"></i>
                        </div>
                        <div class="activity-details">
                            <div class="activity-user"><?= htmlspecialchars($activity['username']) ?></div>
                            <div class="activity-description"><?= htmlspecialchars($activity['description']) ?></div>
                            <div class="activity-time">
                                <i class="fa fa-clock"></i>
                                <?= date('M d, Y - g:i A', strtotime($activity['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="confirm-dialog">
    <div class="confirm-content" style="max-width: 500px;">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid var(--gray-100);">
            <h3 style="font-size: 22px; font-weight: 700; color: var(--dark); margin: 0;">Edit User</h3>
            <button class="close-btn close-edit-modal" style="background: none; border: none; font-size: 24px; color: var(--gray-500); cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 6px; transition: all 0.2s;">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="user_id" id="editUserId">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--gray-700); font-size: 14px;">Username *</label>
                <input type="text" name="username" id="editUsername" required style="width: 100%; padding: 12px; border: 2px solid var(--gray-200); border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--gray-700); font-size: 14px;">Password <span style="color: var(--gray-400); font-weight: 400; font-size: 12px;">(leave blank to keep current)</span></label>
                <input type="password" name="password" id="editPassword" style="width: 100%; padding: 12px; border: 2px solid var(--gray-200); border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease;">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--gray-700); font-size: 14px;">Role *</label>
                <select name="role" id="editRole" required style="width: 100%; padding: 12px; border: 2px solid var(--gray-200); border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease; background: white;">
                    <option value="">Select Role</option>
                    <option value="admin">Administrator</option>
                    <option value="coordinator">Coordinator</option>
                </select>
            </div>
            
            <div class="form-group" id="editCoordinatorTypeGroup" style="margin-bottom: 20px; display: none;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--gray-700); font-size: 14px;">Coordinator Type *</label>
                <select name="coordinator_type" id="editCoordinatorType" style="width: 100%; padding: 12px; border: 2px solid var(--gray-200); border-radius: 8px; font-size: 14px; transition: border-color 0.3s ease; background: white;">
                    <option value="">Select Type</option>
                    <option value="faculty">Faculty</option>
                    <option value="student">Student</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 12px; margin-top: 25px;">
                <button type="button" class="btn-cancel close-edit-modal" style="flex: 1; padding: 14px; border-radius: 10px; border: none; font-size: 14px; font-weight: 600; cursor: pointer; background: var(--gray-200); color: var(--gray-700);">
                    <i class="fa fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn-confirm" style="flex: 1; padding: 14px; border-radius: 10px; border: none; font-size: 14px; font-weight: 600; cursor: pointer; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: white;">
                    <i class="fa fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Confirmation Dialog -->
<div id="confirmDialog" class="confirm-dialog">
    <div class="confirm-content">
        <div class="confirm-icon">
            <i class="fa fa-exclamation-triangle"></i>
        </div>
        <h3 class="confirm-title">Delete User?</h3>
        <p class="confirm-message" id="confirmMessage"></p>
        <div class="confirm-actions">
            <button class="btn-cancel close-confirm-dialog">
                <i class="fa fa-times"></i> Cancel
            </button>
            <button class="btn-confirm execute-delete">
                <i class="fa fa-trash"></i> Delete User
            </button>
        </div>
    </div>
</div>

<!-- Delete Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script src="usersSrcipt.js"></script>

</body>
</html>
