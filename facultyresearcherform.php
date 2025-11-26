<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

function s($v){ return htmlspecialchars($v ?? '', ENT_QUOTES); }

$editId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editing = !empty($editId);

// Check access rights for editing
if ($editing && $userRole === 'coordinator') {
    $checkAccess = $conn->prepare("SELECT created_by FROM faculty_researchers WHERE id = ?");
    $checkAccess->bind_param("i", $editId);
    $checkAccess->execute();
    $result = $checkAccess->get_result();
    $accessCheck = $result->fetch_assoc();
    
    if (!$accessCheck || $accessCheck['created_by'] != $userId) {
        die("<!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Access Denied</title>
            <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css'>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
                .access-denied { 
                    max-width: 500px; 
                    margin: 100px auto; 
                    background: white; 
                    padding: 40px; 
                    border-radius: 8px; 
                    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                    text-align: center;
                }
                .access-denied h2 { color: #dc3545; margin-bottom: 20px; }
                .access-denied i { font-size: 48px; margin-bottom: 20px; color: #dc3545; }
                .access-denied p { color: #666; margin-bottom: 30px; }
                .btn-back { 
                    display: inline-block; 
                    padding: 12px 24px; 
                    background: #007bff; 
                    color: white; 
                    text-decoration: none; 
                    border-radius: 4px;
                    transition: background 0.3s;
                }
                .btn-back:hover { background: #0056b3; }
            </style>
        </head>
        <body>
            <div class='access-denied'>
                <i class='fa fa-ban'></i>
                <h2>Access Denied</h2>
                <p>You can only edit faculty researchers that you created.</p>
                <a href='facultyresearcher.php' class='btn-back'>
                    <i class='fa fa-arrow-left'></i> Back to Faculty List
                </a>
            </div>
        </body>
        </html>");
    }
}

// Save form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $faculty_number = trim($_POST['faculty_number']);
        $last_name = trim($_POST['last_name']);
        $first_name = trim($_POST['first_name']);
        $middle_name = trim($_POST['middle_name']);
        $home_address = trim($_POST['home_address']);
        $telephone = trim($_POST['telephone']);
        $fax = trim($_POST['fax']);
        $email = trim($_POST['email']);
        $faculty_rank = trim($_POST['faculty_rank']);
        $employment_status = $_POST['employment_status'];
        $home_unit = trim($_POST['home_unit']);
        $department = trim($_POST['department']);

        if ($editing) {
            // Double-check access before updating
            if ($userRole === 'coordinator') {
                $checkAccess = $conn->prepare("SELECT created_by FROM faculty_researchers WHERE id = ?");
                $checkAccess->bind_param("i", $editId);
                $checkAccess->execute();
                $result = $checkAccess->get_result();
                $accessCheck = $result->fetch_assoc();
                
                if (!$accessCheck || $accessCheck['created_by'] != $userId) {
                    die("Access denied: You can only edit your own faculty researchers.");
                }
            }
            
            $stmt = $conn->prepare("UPDATE faculty_researchers 
                SET faculty_number=?, last_name=?, first_name=?, middle_name=?, home_address=?, 
                    telephone=?, fax=?, email=?, faculty_rank=?, employment_status=?, home_unit=?, department=? 
                WHERE id=?");
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("ssssssssssssi", 
                $faculty_number, $last_name, $first_name, $middle_name, $home_address, 
                $telephone, $fax, $email, $faculty_rank, $employment_status, 
                $home_unit, $department, $editId);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $faculty_id = $editId;
        } else {
            // Insert new faculty with created_by
            $stmt = $conn->prepare("INSERT INTO faculty_researchers 
                (faculty_number, last_name, first_name, middle_name, home_address, telephone, fax, email, 
                 faculty_rank, employment_status, home_unit, department, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            
            $stmt->bind_param("ssssssssssssi", 
                $faculty_number, $last_name, $first_name, $middle_name, $home_address, 
                $telephone, $fax, $email, $faculty_rank, $employment_status, 
                $home_unit, $department, $userId);
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $faculty_id = $conn->insert_id;
        }

        // Save educational background
        $conn->query("DELETE FROM faculty_education WHERE faculty_id = $faculty_id");
        
        if (!empty($_POST['edu_degree'])) {
            $stmtEdu = $conn->prepare("INSERT INTO faculty_education 
                (faculty_id, degree_program, college_university, has_thesis, year_graduated)
                VALUES (?, ?, ?, ?, ?)");
            
            if (!$stmtEdu) {
                throw new Exception("Education prepare failed: " . $conn->error);
            }
            
            foreach ($_POST['edu_degree'] as $i => $deg) {
                $deg = trim($deg);
                if ($deg === '') continue;
                
                $edu_uni = isset($_POST['edu_uni'][$i]) ? trim($_POST['edu_uni'][$i]) : '';
                $edu_thesis = isset($_POST['edu_thesis'][$i]) ? $_POST['edu_thesis'][$i] : 'No';
                $edu_year = isset($_POST['edu_year'][$i]) ? trim($_POST['edu_year'][$i]) : '';
                
                $stmtEdu->bind_param("issss", $faculty_id, $deg, $edu_uni, $edu_thesis, $edu_year);
                
                if (!$stmtEdu->execute()) {
                    throw new Exception("Education execute failed: " . $stmtEdu->error);
                }
            }
        }

        header("Location: facultyresearcherprofile.php?id=$faculty_id");
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error saving faculty researcher: " . $e->getMessage();
        error_log($error_message);
    }
}

// Load existing data
$faculty = [
    'faculty_number' => '',
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'home_address' => '',
    'telephone' => '',
    'fax' => '',
    'email' => '',
    'faculty_rank' => '',
    'employment_status' => 'Full-Time',
    'home_unit' => '',
    'department' => ''
];
$education = [];

if ($editing) {
    $stmt = $conn->prepare("SELECT * FROM faculty_researchers WHERE id=?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $faculty = $result->fetch_assoc();
    
    if (!$faculty) {
        die("Faculty researcher not found.");
    }

    $stmt = $conn->prepare("SELECT * FROM faculty_education WHERE faculty_id=? ORDER BY id");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $education = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $editing ? 'Edit' : 'Add' ?> Faculty Researcher - RMIS Form E</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="facultyresearcherformstyle.css">
</head>
<body>

<div class="container">
    <a href="facultyresearcher.php" class="back-link">
        <i class="fa fa-arrow-left"></i> Back to Faculty List
    </a>

    <div class="form-header">
        <h1><?= $editing ? 'Edit' : 'Add' ?> Faculty Researcher</h1>
        <div class="subtitle">RMIS FORM E: FACULTY RESEARCHER</div>
    </div>
    
    <?php if (isset($error_message)): ?>
        <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
            <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="facultyForm">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= $faculty['id'] ?>">
        <?php endif; ?>

        <!-- BASIC INFORMATION -->
        <div class="section-title">
            <i class="fa fa-user"></i> 1. Faculty Information
        </div>

        <div class="row">
            <div class="col">
                <label>Faculty Number <span class="required">*</span></label>
                <input type="text" name="faculty_number" value="<?= s($faculty['faculty_number']) ?>" required>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Last Name <span class="required">*</span></label>
                <input type="text" name="last_name" value="<?= s($faculty['last_name']) ?>" required>
            </div>
            <div class="col">
                <label>First Name <span class="required">*</span></label>
                <input type="text" name="first_name" value="<?= s($faculty['first_name']) ?>" required>
            </div>
            <div class="col">
                <label>Middle Initial</label>
                <input type="text" name="middle_name" value="<?= s($faculty['middle_name']) ?>" maxlength="10">
            </div>
        </div>

        <!-- CONTACT INFORMATION -->
        <div class="section-title">
            <i class="fa fa-address-book"></i> 2. Contact Information
        </div>

        <div class="row">
            <div class="col-full">
                <label>Home Address</label>
                <input type="text" name="home_address" value="<?= s($faculty['home_address']) ?>">
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Telephone</label>
                <input type="tel" name="telephone" value="<?= s($faculty['telephone']) ?>">
                <div class="info-text">Format: (XXX) XXX-XXXX</div>
            </div>
            <div class="col">
                <label>Fax Number</label>
                <input type="tel" name="fax" value="<?= s($faculty['fax']) ?>">
            </div>
            <div class="col">
                <label>Email Address <span class="required">*</span></label>
                <input type="email" name="email" value="<?= s($faculty['email']) ?>" required>
            </div>
        </div>

        <!-- EMPLOYMENT INFORMATION -->
        <div class="section-title">
            <i class="fa fa-briefcase"></i> 3. Employment Information
        </div>

        <div class="row">
            <div class="col">
                <label>Faculty Rank <span class="required">*</span></label>
                <input type="text" name="faculty_rank" value="<?= s($faculty['faculty_rank']) ?>" 
                    placeholder="e.g., Professor I, Associate Professor II" required>
            </div>
            <div class="col">
                <label>Employment Status <span class="required">*</span></label>
                <select name="employment_status" required>
                    <option value="Full-Time" <?= $faculty['employment_status'] === 'Full-Time' ? 'selected' : '' ?>>Full-Time</option>
                    <option value="Part-Time" <?= $faculty['employment_status'] === 'Part-Time' ? 'selected' : '' ?>>Part-Time</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Home Unit</label>
                <input type="text" name="home_unit" value="<?= s($faculty['home_unit']) ?>" 
                    placeholder="e.g., College of Engineering">
            </div>
            <div class="col">
                <label>Department</label>
                <input type="text" name="department" value="<?= s($faculty['department']) ?>" 
                    placeholder="e.g., Computer Science Department">
            </div>
        </div>

        <!-- EDUCATIONAL BACKGROUND -->
        <div class="section-title">
            <i class="fa fa-graduation-cap"></i> 6. Educational Background
        </div>

        <div id="eduRows">
            <?php if ($education): foreach ($education as $e): ?>
                <div class="edu-row">
                    <div class="row">
                        <div class="col">
                            <label>Degree Program / Specialization</label>
                            <input type="text" name="edu_degree[]" value="<?= s($e['degree_program']) ?>" 
                                placeholder="e.g., PhD in Computer Science">
                        </div>
                        <div class="col">
                            <label>College / University</label>
                            <input type="text" name="edu_uni[]" value="<?= s($e['college_university']) ?>" 
                                placeholder="e.g., University of the Philippines">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col">
                            <label>Has Thesis or Dissertation?</label>
                            <select name="edu_thesis[]">
                                <option value="Yes" <?= $e['has_thesis']=='Yes'?'selected':'' ?>>Yes</option>
                                <option value="No" <?= $e['has_thesis']=='No'?'selected':'' ?>>No</option>
                            </select>
                        </div>
                        <div class="col">
                            <label>Year Graduated</label>
                            <input type="text" name="edu_year[]" value="<?= s($e['year_graduated']) ?>" 
                                placeholder="e.g., 2020">
                        </div>
                        <div class="col" style="display: flex; align-items: flex-end;">
                            <button type="button" class="remove-row" onclick="this.closest('.edu-row').remove()">
                                <i class="fa fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="edu-row">
                    <div class="row">
                        <div class="col">
                            <label>Degree Program / Specialization</label>
                            <input type="text" name="edu_degree[]" placeholder="e.g., PhD in Computer Science">
                        </div>
                        <div class="col">
                            <label>College / University</label>
                            <input type="text" name="edu_uni[]" placeholder="e.g., University of the Philippines">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col">
                            <label>Has Thesis or Dissertation?</label>
                            <select name="edu_thesis[]">
                                <option value="Yes">Yes</option>
                                <option value="No" selected>No</option>
                            </select>
                        </div>
                        <div class="col">
                            <label>Year Graduated</label>
                            <input type="text" name="edu_year[]" placeholder="e.g., 2020">
                        </div>
                        <div class="col" style="display: flex; align-items: flex-end;">
                            <button type="button" class="remove-row" onclick="this.closest('.edu-row').remove()">
                                <i class="fa fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <button type="button" class="add-row-btn" onclick="addEduRow()">
            <i class="fa fa-plus"></i> Add Education Entry
        </button>

        <div class="form-actions">
            <a href="facultyresearcher.php" class="btn btn-secondary">
                <i class="fa fa-times"></i> Cancel
            </a>
            <button type="submit" class="btn" id="submitBtn">
                <i class="fa fa-save"></i> <?= $editing ? 'Save Changes' : 'Save Faculty Researcher' ?>
            </button>
        </div>
    </form>
</div>

<script>
function addEduRow() {
    const container = document.getElementById('eduRows');
    const newRow = document.createElement('div');
    newRow.className = 'edu-row';
    newRow.innerHTML = `
        <div class="row">
            <div class="col">
                <label>Degree Program / Specialization</label>
                <input type="text" name="edu_degree[]" placeholder="e.g., PhD in Computer Science">
            </div>
            <div class="col">
                <label>College / University</label>
                <input type="text" name="edu_uni[]" placeholder="e.g., University of the Philippines">
            </div>
        </div>
        <div class="row">
            <div class="col">
                <label>Has Thesis or Dissertation?</label>
                <select name="edu_thesis[]">
                    <option value="Yes">Yes</option>
                    <option value="No" selected>No</option>
                </select>
            </div>
            <div class="col">
                <label>Year Graduated</label>
                <input type="text" name="edu_year[]" placeholder="e.g., 2020">
            </div>
            <div class="col" style="display: flex; align-items: flex-end;">
                <button type="button" class="remove-row" onclick="this.closest('.edu-row').remove()">
                    <i class="fa fa-trash"></i> Remove
                </button>
            </div>
        </div>
    `;
    container.appendChild(newRow);
}

// Form submission handling
document.getElementById('facultyForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
});
</script>

</body>
</html>
