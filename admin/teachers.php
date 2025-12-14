<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Reset Password Functionality
if (isset($_GET['reset_password'])) {
    $teacher_id = intval($_GET['reset_password']);
    $new_password = password_hash('teacher123', PASSWORD_DEFAULT);
    
    try {
        $sql = "UPDATE teachers SET password = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$new_password, $teacher_id]);
        $success = "Password reset successfully! New password: <strong>teacher123</strong>";
    } catch (PDOException $e) {
        $error = "Error resetting password: " . $e->getMessage();
    }
}

// Delete Teacher Functionality
if (isset($_GET['delete_teacher'])) {
    $teacher_id = intval($_GET['delete_teacher']);
    
    try {
        // First delete assignments
        $delete_assignments = "DELETE FROM teacher_assignments WHERE teacher_id = ?";
        $stmt1 = $pdo->prepare($delete_assignments);
        $stmt1->execute([$teacher_id]);
        
        // Then delete teacher
        $delete_teacher = "DELETE FROM teachers WHERE id = ?";
        $stmt2 = $pdo->prepare($delete_teacher);
        $stmt2->execute([$teacher_id]);
        
        $success = "Teacher deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error deleting teacher: " . $e->getMessage();
    }
}

// Add New Teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_teacher'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $qualifications = trim($_POST['qualifications']);
    $login_id = trim($_POST['login_id']);
    $password = password_hash('teacher123', PASSWORD_DEFAULT);

    // Basic validation
    if (empty($name) || empty($login_id)) {
        $error = "Name and Login ID are required!";
    } else {
        try {
            // Check if login_id already exists
            $check_sql = "SELECT id FROM teachers WHERE login_id = ?";
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$login_id]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = "Login ID already exists! Please choose a different one.";
            } else {
                $sql = "INSERT INTO teachers (name, email, phone, qualifications, login_id, password, admin_id, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $email, $phone, $qualifications, $login_id, $password, $_SESSION['admin_id']]);
                
                if ($stmt->rowCount() > 0) {
                    $success = "Teacher added successfully!<br>
                               <strong>Login ID:</strong> " . $login_id . "<br>
                               <strong>Default Password:</strong> teacher123<br>
                               <strong>Login URL:</strong> /teacher/login.php";
                    
                    // Clear form fields using JavaScript redirect
                    echo '<script>window.location.href = "teachers.php?success=1";</script>';
                    exit();
                } else {
                    $error = "Failed to add teacher!";
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Error: Login ID '<strong>" . $login_id . "</strong>' already exists! Please choose a different Login ID.";
            } else {
                $error = "Error adding teacher: " . $e->getMessage();
            }
        }
    }
}

// Assign Course to Teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_course'])) {
    $teacher_id = intval($_POST['teacher_id']);
    $course_id = intval($_POST['course_id']);
    $student_ids = isset($_POST['student_ids']) ? $_POST['student_ids'] : [];

    // Validation
    if (empty($teacher_id) || empty($course_id)) {
        $error = "Please select both teacher and course!";
    } else {
        try {
            // First remove existing assignments for this teacher and course
            $delete_sql = "DELETE FROM teacher_assignments WHERE teacher_id = ? AND course_id = ?";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->execute([$teacher_id, $course_id]);

            // Assign course to teacher with selected students
            $assigned_count = 0;
            if (!empty($student_ids)) {
                foreach ($student_ids as $student_id) {
                    $student_id = intval($student_id);
                    if ($student_id > 0) {
                        $sql = "INSERT INTO teacher_assignments (teacher_id, course_id, student_id, assigned_by, assigned_at) 
                                VALUES (?, ?, ?, ?, NOW())";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$teacher_id, $course_id, $student_id, $_SESSION['admin_id']]);
                        $assigned_count++;
                    }
                }
            }
            
            // JavaScript redirect ব্যবহার করুন
            echo '<script>window.location.href = "teachers.php?success=2";</script>';
            exit();
            
        } catch (PDOException $e) {
            $error = "Error assigning course: " . $e->getMessage();
        }
    }
}

// Success messages from redirect
if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $success = "Teacher added successfully!<br>
                   <strong>Default Password:</strong> teacher123<br>
                   <strong>Login URL:</strong> /teacher/login.php";
    } elseif ($_GET['success'] == 2) {
        $success = "Course assigned to teacher successfully!";
    }
}

// Fetch all teachers
$teachers_stmt = $pdo->query("SELECT * FROM teachers ORDER BY created_at DESC");
$teachers = $teachers_stmt->fetchAll();

// Fetch all courses
$courses_stmt = $pdo->query("SELECT * FROM courses WHERE status = 'active'");
$courses = $courses_stmt->fetchAll();

// Fetch enrolled students for course selection
$enrolled_students_stmt = $pdo->query("
    SELECT DISTINCT s.* 
    FROM student_courses sc 
    JOIN students s ON sc.student_id = s.id 
    WHERE sc.status = 'active'
");
$enrolled_students = $enrolled_students_stmt->fetchAll();
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Teacher Management</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <span class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
            </span>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Add Teacher Form -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-plus me-2"></i>Add New Teacher
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="addTeacherForm">
                        <input type="hidden" name="add_teacher" value="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="name" class="form-control" required 
                                       placeholder="Enter full name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Login ID *</label>
                                <input type="text" name="login_id" class="form-control" required 
                                       placeholder="Unique login ID" value="<?php echo isset($_POST['login_id']) ? htmlspecialchars($_POST['login_id']) : ''; ?>">
                                <small class="text-muted">Teacher will use this to login</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       placeholder="teacher@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       placeholder="01XXXXXXXXX" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Qualifications</label>
                                <textarea name="qualifications" class="form-control" rows="3" 
                                          placeholder="Teacher qualifications and experience"><?php echo isset($_POST['qualifications']) ? htmlspecialchars($_POST['qualifications']) : ''; ?></textarea>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Default Password:</strong> teacher123<br>
                                    <small>Teacher will login at: <code>/teacher/login.php</code></small>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="add_teacher" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Add Teacher
                                </button>
                                <button type="reset" class="btn btn-secondary">
                                    <i class="fas fa-undo me-2"></i>Reset Form
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Assign Course to Teacher -->
        <div class="col-md-6">
            <div class="card shadow mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-link me-2"></i>Assign Course to Teacher
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="assignCourseForm">
                        <input type="hidden" name="assign_course" value="1">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Select Teacher *</label>
                                <select name="teacher_id" class="form-select" required id="teacherSelect">
                                    <option value="">Choose teacher...</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                        <option value="<?php echo $teacher['id']; ?>" <?php echo (isset($_POST['teacher_id']) && $_POST['teacher_id'] == $teacher['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($teacher['name']); ?> (<?php echo htmlspecialchars($teacher['login_id']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Select Course *</label>
                                <select name="course_id" class="form-select" required id="courseSelect">
                                    <option value="">Choose course...</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>" data-duration="<?php echo htmlspecialchars($course['duration']); ?>" data-fee="<?php echo $course['fee']; ?>" <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($course['title']); ?> - <?php echo htmlspecialchars($course['duration']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Course Info Display -->
                            <div class="col-12" id="courseInfo" style="display: none;">
                                <div class="alert alert-info">
                                    <h6>Course Information:</h6>
                                    <p class="mb-1" id="courseDuration"></p>
                                    <p class="mb-0" id="courseFee"></p>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Select Students (Optional)</label>
                                <div class="border rounded p-3 bg-light" style="max-height: 200px; overflow-y: auto;">
                                    <?php if ($enrolled_students): ?>
                                        <?php foreach ($enrolled_students as $student): ?>
                                            <div class="form-check">
                                                <input class="form-check-input student-checkbox" type="checkbox" 
                                                       name="student_ids[]" value="<?php echo $student['id']; ?>" 
                                                       id="student_<?php echo $student['id']; ?>"
                                                       <?php echo (isset($_POST['student_ids']) && in_array($student['id'], $_POST['student_ids'])) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="student_<?php echo $student['id']; ?>">
                                                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted">No enrolled students found.</p>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">Select specific students for this teacher (optional)</small>
                                
                                <!-- Quick Selection Buttons -->
                                <div class="mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllStudents">
                                        <i class="fas fa-check-double me-1"></i>Select All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllStudents">
                                        <i class="fas fa-times me-1"></i>Deselect All
                                    </button>
                                    <span class="badge bg-info ms-2" id="selectedCount">0 selected</span>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" name="assign_course" class="btn btn-success">
                                    <i class="fas fa-link me-2"></i>Assign Course
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Teachers List -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="fas fa-list me-2"></i>All Teachers (<?php echo count($teachers); ?>)
            </h5>
            <?php if ($teachers): ?>
                <span class="badge bg-light text-dark">
                    <i class="fas fa-users me-1"></i><?php echo count($teachers); ?> Teachers
                </span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($teachers): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Teacher Details</th>
                                <th>Login Information</th>
                                <th>Contact Info</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><strong>#<?php echo $teacher['id']; ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-chalkboard-teacher text-white"></i>
                                            </div>
                                            <div>
                                                <strong class="d-block"><?php echo htmlspecialchars($teacher['name']); ?></strong>
                                                <?php if ($teacher['qualifications']): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($teacher['qualifications']); ?></small>
                                                <?php else: ?>
                                                    <small class="text-muted">No qualifications added</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>Login ID:</strong> <?php echo htmlspecialchars($teacher['login_id']); ?><br>
                                        <small class="text-muted">
                                            <i class="fas fa-key me-1"></i>Password: teacher123
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($teacher['email']): ?>
                                            <i class="fas fa-envelope text-primary me-1"></i><?php echo htmlspecialchars($teacher['email']); ?><br>
                                        <?php endif; ?>
                                        <?php if ($teacher['phone']): ?>
                                            <i class="fas fa-phone text-success me-1"></i><?php echo htmlspecialchars($teacher['phone']); ?>
                                        <?php else: ?>
                                            <small class="text-muted">No phone number</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $teacher['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                            <?php echo ucfirst($teacher['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="teacher-details.php?id=<?php echo $teacher['id']; ?>" class="btn btn-info" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit-teacher.php?id=<?php echo $teacher['id']; ?>" class="btn btn-warning" title="Edit Teacher">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?reset_password=<?php echo $teacher['id']; ?>" class="btn btn-secondary" title="Reset Password" onclick="return confirm('Reset password to default (teacher123)?')">
                                                <i class="fas fa-key"></i>
                                            </a>
                                            <a href="?delete_teacher=<?php echo $teacher['id']; ?>" class="btn btn-danger" title="Delete Teacher" onclick="return confirm('Are you sure you want to delete this teacher? This action cannot be undone!')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-chalkboard-teacher fa-4x text-muted mb-3"></i>
                    <h4>No Teachers Found</h4>
                    <p class="text-muted mb-4">You haven't added any teachers yet. Use the form above to add your first teacher.</p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Default Password:</strong> teacher123<br>
                        <strong>Login URL:</strong> /teacher/login.php
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
// Course information display
document.getElementById('courseSelect').addEventListener('change', function() {
    const courseInfo = document.getElementById('courseInfo');
    const courseDuration = document.getElementById('courseDuration');
    const courseFee = document.getElementById('courseFee');
    
    if (this.value) {
        const selectedOption = this.options[this.selectedIndex];
        const duration = selectedOption.getAttribute('data-duration');
        const fee = selectedOption.getAttribute('data-fee');
        
        courseDuration.innerHTML = '<strong>Duration:</strong> ' + (duration || 'Not specified');
        courseFee.innerHTML = '<strong>Fee:</strong> ৳' + (fee ? parseFloat(fee).toFixed(2) : '0.00');
        courseInfo.style.display = 'block';
    } else {
        courseInfo.style.display = 'none';
    }
});

// Initialize course info if course is already selected
document.addEventListener('DOMContentLoaded', function() {
    const courseSelect = document.getElementById('courseSelect');
    if (courseSelect.value) {
        courseSelect.dispatchEvent(new Event('change'));
    }
    updateSelectedCount();
});

// Student selection functionality
function updateSelectedCount() {
    const selected = document.querySelectorAll('.student-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = selected + ' selected';
}

// Select all students
document.getElementById('selectAllStudents').addEventListener('click', function() {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    updateSelectedCount();
});

// Deselect all students
document.getElementById('deselectAllStudents').addEventListener('click', function() {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    updateSelectedCount();
});

// Update count when checkboxes change
document.querySelectorAll('.student-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateSelectedCount);
});
</script>

<?php include 'includes/footer.php'; ?>