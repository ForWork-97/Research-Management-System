<?php
session_start();
require 'db.php';

// Access control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin','coordinator'])) {
    header("Location: login.php");
    exit;
}
$userRole = $_SESSION['user_role'];
$userId = $_SESSION['user_id'];
$coordinatorType = $_SESSION['coordinator_type'] ?? null;

if ($userRole === 'coordinator' && $coordinatorType !== 'faculty') {
    header("Location: research.php");
    exit;
}

// Search
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if ($userRole !== 'admin') {
        die("Unauthorized");
    }
    $delId = (int) $_GET['delete'];
    
    // Get faculty name for logging
    $facultyInfo = $conn->query("SELECT CONCAT(last_name, ', ', first_name) as name FROM faculty_researchers WHERE id=$delId")->fetch_assoc();
    $facultyName = $facultyInfo['name'] ?? 'Unknown';
    
    $stmt = $conn->prepare("DELETE FROM faculty_researchers WHERE id = ?");
    $stmt->bind_param("i", $delId);
    $stmt->execute();
    
    header("Location: facultyresearcher.php");
    exit;
}

// Build WHERE clause for user access control
$accessControl = "";
$accessParams = [];
$accessTypes = "";

if ($userRole === 'coordinator') {
    // Coordinators only see their own faculty researchers
    $accessControl = " WHERE fr.created_by = ?";
    $accessParams[] = $userId;
    $accessTypes = "i";
}
// Admin sees all faculty researchers (no WHERE clause needed)

// Get statistics with user access control
if ($userRole === 'coordinator') {
    $totalFaculty = $conn->query("SELECT COUNT(*) as c FROM faculty_researchers WHERE created_by = $userId")->fetch_assoc()['c'];
    $totalProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects fp 
                                   INNER JOIN faculty_researchers fr ON fp.faculty_id = fr.id 
                                   WHERE fr.created_by = $userId")->fetch_assoc()['c'];
    $ongoingProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects fp 
                                     INNER JOIN faculty_researchers fr ON fp.faculty_id = fr.id 
                                     WHERE fr.created_by = $userId AND fp.project_status='on-going'")->fetch_assoc()['c'];
    $completedProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects fp 
                                       INNER JOIN faculty_researchers fr ON fp.faculty_id = fr.id 
                                       WHERE fr.created_by = $userId AND fp.project_status='completed'")->fetch_assoc()['c'];
} else {
    // Admin sees all statistics
    $totalFaculty = $conn->query("SELECT COUNT(*) as c FROM faculty_researchers")->fetch_assoc()['c'];
    $totalProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects")->fetch_assoc()['c'];
    $ongoingProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects WHERE project_status='on-going'")->fetch_assoc()['c'];
    $completedProjects = $conn->query("SELECT COUNT(*) as c FROM faculty_projects WHERE project_status='completed'")->fetch_assoc()['c'];
}

// Fetch list with project count and user access control
$sql = "SELECT 
    fr.id, 
    fr.faculty_number, 
    fr.last_name, 
    fr.first_name, 
    fr.middle_name, 
    fr.faculty_rank, 
    fr.employment_status, 
    fr.department,
    fr.created_by,
    COUNT(fp.id) as project_count
FROM faculty_researchers fr
LEFT JOIN faculty_projects fp ON fr.id = fp.faculty_id";

$params = [];
$types = "";

// Apply access control
if ($userRole === 'coordinator') {
    $sql .= " WHERE fr.created_by = ?";
    $params[] = $userId;
    $types = "i";
}

// Add search filter
if ($q !== '') {
    if ($userRole === 'coordinator') {
        $sql .= " AND (fr.faculty_number LIKE ? OR fr.last_name LIKE ? OR fr.first_name LIKE ? OR fr.department LIKE ? OR fr.faculty_rank LIKE ?)";
    } else {
        $sql .= " WHERE fr.faculty_number LIKE ? OR fr.last_name LIKE ? OR fr.first_name LIKE ? OR fr.department LIKE ? OR fr.faculty_rank LIKE ?";
    }
    $like = "%$q%";
    $params = array_merge($params, [$like,$like,$like,$like,$like]);
    $types .= str_repeat('s', 5);
}

$sql .= " GROUP BY fr.id ORDER BY fr.id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$faculties = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Researchers</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="facultyresearcherstyle.css">
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <img src="essu.png" alt="logo">
        <h3>Research Management</h3>
    </div>
    <div class="sidebar-nav">
        <a href="research.php"><i class="fa fa-dashboard"></i> Dashboard</a>
        <a href="facultyresearcher.php" class="active"><i class="fa fa-chalkboard-teacher"></i> Faculty</a>
        <?php if (file_exists('activity_logs.php')): ?>
            <a href="activity_logs.php"><i class="fa fa-history"></i> Activity Logs</a>
        <?php endif; ?>
        <a href="index.php"><i class="fa fa-home"></i> Homepage</a>
    </div>
</div>

<div class="main">
    <div class="header">
        <div class="header-title">
            <i class="fa-solid fa-chalkboard-teacher"></i>
            <span>Faculty Researchers <?php if($userRole === 'coordinator') echo '(My Records)'; ?></span>
        </div>
        <div class="header-search">
            <form method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="text" name="q" placeholder="Search by ID, Name, Department, Rank..." value="<?= htmlspecialchars($q) ?>">
                <button type="submit"><i class="fa fa-search"></i></button>
            </form>
        </div>
    </div>

    <div class="content">
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="number"><?= $totalFaculty ?></div>
                        <div class="label"><?= $userRole === 'coordinator' ? 'My' : 'Total' ?> Faculty Researchers</div>
                    </div>
                    <div class="icon"><i class="fa fa-users"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="number"><?= $totalProjects ?></div>
                        <div class="label"><?= $userRole === 'coordinator' ? 'My' : 'Total' ?> Research Outputs</div>
                    </div>
                    <div class="icon"><i class="fa fa-flask"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="number"><?= $ongoingProjects ?></div>
                        <div class="label">On-going Outputs</div>
                    </div>
                    <div class="icon"><i class="fa fa-spinner"></i></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="number"><?= $completedProjects ?></div>
                        <div class="label">Completed Outputs</div>
                    </div>
                    <div class="icon"><i class="fa fa-check-circle"></i></div>
                </div>
            </div>
        </div>

        <div class="toolbar">
            <div></div>
            <a class="add-btn" href="facultyresearcherform.php">
                <i class="fa fa-plus"></i> Add New Faculty Researcher
            </a>
        </div>

        <div class="table-wrapper">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Faculty No.</th>
                            <th>Name</th>
                            <th>Rank</th>
                            <th>Employment</th>
                            <th>Department</th>
                            <th>Outputs</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($faculties)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="no-data">
                                        <i class="fa fa-inbox"></i>
                                        <p>No faculty records found.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: foreach($faculties as $f): 
                            $fullname = $f['last_name'] . ', ' . $f['first_name'] . ($f['middle_name'] ? ' '.$f['middle_name'] : '');
                        ?>
                        <tr>
                            <td><?= $f['id'] ?></td>
                            <td><strong><?= htmlspecialchars($f['faculty_number']) ?></strong></td>
                            <td style="text-align:left; padding-left:16px;"><?= htmlspecialchars($fullname) ?></td>
                            <td><?= htmlspecialchars($f['faculty_rank']) ?></td>
                            <td><?= htmlspecialchars($f['employment_status']) ?></td>
                            <td><?= htmlspecialchars($f['department']) ?></td>
                            <td>
                                <span class="badge">
                                    <i class="fa fa-file-alt"></i>
                                    <?= $f['project_count'] ?> Outputs
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-view" onclick="location.href='facultyresearcherprofile.php?id=<?= $f['id'] ?>'">
                                        <i class="fa fa-eye"></i> View
                                    </button>
                                    <?php if ($userRole === 'admin'): ?>
                                        <button class="btn-delete" onclick="if(confirm('Delete this faculty and all their research records?')) location.href='facultyresearcher.php?delete=<?= $f['id'] ?>'">
                                            <i class="fa fa-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="facultyresearcherscript.js"></script>

</body>
</html>
