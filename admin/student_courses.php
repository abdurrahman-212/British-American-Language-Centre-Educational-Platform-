<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Student ID check
if (!isset($_GET['student_id'])) {
    header('Location: students.php');
    exit;
}

$student_id = intval($_GET['student_id']);

// Fetch student details
$student_stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$student_stmt->execute([$student_id]);
$student = $student_stmt->fetch();

if (!$student) {
    header('Location: students.php');
    exit;
}

// Add Course to Student
if ($_POST && isset($_POST['add_course_to_student'])) {
    $course_id = intval($_POST['course_id']);
    
    try {
        // Check if already enrolled
        $check_stmt = $pdo->prepare("SELECT id FROM student_courses WHERE student_id = ? AND course_id = ?");
        $check_stmt->execute([$student_id, $course_id]);
        
        if (!$check_stmt->fetch()) {
            // Add to student_courses
            $sql = "INSERT INTO student_courses (student_id, course_id, enrolled_at, status) VALUES (?, ?, NOW(), 'active')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$student_id, $course_id]);
            
            // Also add to enrollments table for record
            $enroll_sql = "INSERT INTO enrollments (student_id, student_name, phone, email, course_id, admin_approved) VALUES (?, ?, ?, ?, ?, TRUE)";
            $enroll_stmt = $pdo->prepare($enroll_sql);
            $enroll_stmt->execute([
                $student_id,
                $student['name'],
                $student['phone'] ?? '',
                $student['email'],
                $course_id
            ]);
            
            $success = "Course added to student successfully!";
        } else {
            $error = "Student is already enrolled in this course!";
        }
    } catch (PDOException $e) {
        $error = "Error adding course: " . $e->getMessage();
    }
}

// Remove Course from Student
if (isset($_GET['remove_course'])) {
    $course_id = intval($_GET['remove_course']);
    
    try {
        $sql = "DELETE FROM student_courses WHERE student_id = ? AND course_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$student_id, $course_id]);
        $success = "Course removed from student successfully!";
    } catch (PDOException $e) {
        $error = "Error removing course: " . $e->getMessage();
    }
}

// Update Course Status
if ($_POST && isset($_POST['update_course_status'])) {
    $course_id = intval($_POST['course_id']);
    $status = $_POST['status'];
    
    try {
        $sql = "UPDATE student_courses SET status = ? WHERE student_id = ? AND course_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$status, $student_id, $course_id]);
        $success = "Course status updated successfully!";
    } catch (PDOException $e) {
        $error = "Error updating course status: " . $e->getMessage();
    }
}

// Fetch student's enrolled courses
$courses_stmt = $pdo->prepare("
    SELECT c.*, sc.enrolled_at, sc.status 
    FROM student_courses sc 
    JOIN courses c ON sc.course_id = c.id 
    WHERE sc.student_id = ? 
    ORDER BY sc.enrolled_at DESC
");
$courses_stmt->execute([$student_id]);
$enrolled_courses = $courses_stmt->fetchAll();

// Fetch all available courses for dropdown
$all_courses_stmt = $pdo->query("SELECT id, title FROM courses WHERE status = 'active' ORDER BY title");
$all_courses = $all_courses_stmt->fetchAll();

// Count statistics
$total_courses = count($enrolled_courses);
$active_courses = 0;
$completed_courses = 0;
$pending_courses = 0;

foreach ($enrolled_courses as $course) {
    if ($course['status'] == 'active') $active_courses++;
    if ($course['status'] == 'completed') $completed_courses++;
    if ($course['status'] == 'pending') $pending_courses++;
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Student Courses Management</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="student_details.php?id=<?php echo $student_id; ?>" class="btn btn-secondary me-2">
                <i class="fas fa-arrow-left me-1"></i>Back to Student
            </a>
            <a href="../student-dashboard.php?admin_view=<?php echo $student_id; ?>" target="_blank" class="btn btn-primary">
                <i class="fas fa-external-link-alt me-1"></i>View Student Dashboard
            </a>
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

    <!-- Student Info Header -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h4><?php echo htmlspecialchars($student['name']); ?></h4>
                    <p class="text-muted mb-1">
                        <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($student['email']); ?>
                        <?php if ($student['phone']): ?>
                            | <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($student['phone']); ?>
                        <?php endif; ?>
                    </p>
                    <p class="text-muted mb-0">
                        Student ID: <strong>#<?php echo $student['id']; ?></strong> | 
                        Registered: <?php echo date('M j, Y', strtotime($student['created_at'])); ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="btn-group">
                        <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="btn btn-primary">
                            <i class="fas fa-envelope me-1"></i>Email
                        </a>
                        <?php if ($student['phone']): ?>
                        <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>" class="btn btn-success">
                            <i class="fas fa-phone me-1"></i>Call
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <button type="button" class="btn btn-light w-100" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                        <i class="fas fa-plus-circle me-2"></i>Add Course to Student
                    </button>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <a href="../student-dashboard.php?admin_view=<?php echo $student_id; ?>" target="_blank" class="btn btn-light w-100">
                        <i class="fas fa-tachometer-alt me-2"></i>View Student Dashboard
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <a href="enrollments.php?search=<?php echo urlencode($student['email']); ?>" class="btn btn-light w-100">
                        <i class="fas fa-history me-2"></i>View Enrollment History
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $active_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-play-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Completed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $completed_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses List -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Enrolled Courses (<?php echo $total_courses; ?>)</h5>
            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                <i class="fas fa-plus me-1"></i>Add Course
            </button>
        </div>
        <div class="card-body">
            <?php if ($enrolled_courses): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Course Image</th>
                                <th>Course Details</th>
                                <th>Enrollment Info</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_courses as $course): 
                                $status_badge = match($course['status']) {
                                    'active' => '<span class="badge bg-success">Active</span>',
                                    'completed' => '<span class="badge bg-secondary">Completed</span>',
                                    'pending' => '<span class="badge bg-warning">Pending</span>',
                                    'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
                                    default => '<span class="badge bg-secondary">Unknown</span>'
                                };
                            ?>
                            <tr>
                                <td>
                                    <?php if ($course['image']): ?>
                                        <img src="../<?php echo $course['image']; ?>" 
                                             alt="Course Image" 
                                             style="width: 80px; height: 60px; object-fit: cover;" 
                                             class="border rounded">
                                    <?php else: ?>
                                        <div class="text-center text-muted" 
                                             style="width: 80px; height: 60px; background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-book"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                    <p class="mb-1 text-muted small">
                                        <?php echo substr(htmlspecialchars($course['description']), 0, 80); ?>...
                                    </p>
                                    <div class="mt-2">
                                        <?php if ($course['duration']): ?>
                                            <span class="badge bg-info me-1"><?php echo htmlspecialchars($course['duration']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($course['fee'] > 0): ?>
                                            <span class="badge bg-success">৳<?php echo number_format($course['fee'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Free</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">Enrolled:</small><br>
                                    <strong><?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('g:i A', strtotime($course['enrolled_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $course['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="active" <?php echo $course['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="completed" <?php echo $course['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $course['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <input type="hidden" name="update_course_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="../course-content.php?course_id=<?php echo $course['id']; ?>&admin_view=<?php echo $student_id; ?>" 
                                           target="_blank" 
                                           class="btn btn-info" 
                                           title="View Course Content">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_course.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-warning" 
                                           title="Edit Course">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="student_courses.php?student_id=<?php echo $student_id; ?>&remove_course=<?php echo $course['id']; ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('Are you sure you want to remove this course from the student?')"
                                           title="Remove Course">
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
                    <i class="fas fa-book fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">No Courses Enrolled</h4>
                    <p class="text-muted">This student hasn't enrolled in any courses yet.</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                        <i class="fas fa-plus me-1"></i>Add First Course
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Course to Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="course_id" class="form-label">Select Course</label>
                        <select class="form-select" id="course_id" name="course_id" required>
                            <option value="">Choose a course...</option>
                            <?php foreach ($all_courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_course_to_student" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Add Course
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>