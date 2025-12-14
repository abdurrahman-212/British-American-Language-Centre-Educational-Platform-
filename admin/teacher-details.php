<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Check if teacher ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: teachers.php');
    exit;
}

$teacher_id = intval($_GET['id']);
$success = $error = '';

// Fetch teacher basic information
try {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
    
    if (!$teacher) {
        header('Location: teachers.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Error fetching teacher data: " . $e->getMessage();
}

// Fetch assigned courses for this teacher
try {
    $courses_stmt = $pdo->prepare("
        SELECT c.*, COUNT(DISTINCT ta.student_id) as student_count
        FROM teacher_assignments ta 
        JOIN courses c ON ta.course_id = c.id 
        WHERE ta.teacher_id = ? AND ta.status = 'active'
        GROUP BY c.id
        ORDER BY c.title
    ");
    $courses_stmt->execute([$teacher_id]);
    $assigned_courses = $courses_stmt->fetchAll();
} catch (PDOException $e) {
    $assigned_courses = [];
}

// Fetch assigned students for this teacher
try {
    $students_stmt = $pdo->prepare("
        SELECT DISTINCT s.*, c.title as course_name
        FROM teacher_assignments ta 
        JOIN students s ON ta.student_id = s.id 
        JOIN courses c ON ta.course_id = c.id 
        WHERE ta.teacher_id = ? AND ta.status = 'active'
        ORDER BY s.name
    ");
    $students_stmt->execute([$teacher_id]);
    $assigned_students = $students_stmt->fetchAll();
} catch (PDOException $e) {
    $assigned_students = [];
}

// Get statistics
$total_courses = count($assigned_courses);
$total_students = count($assigned_students);
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Teacher Details</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="teachers.php" class="btn btn-secondary me-2">
                <i class="fas fa-arrow-left me-2"></i>Back to Teachers
            </a>
            <a href="edit-teacher.php?id=<?php echo $teacher_id; ?>" class="btn btn-warning">
                <i class="fas fa-edit me-2"></i>Edit Teacher
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Teacher Information -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-tie me-2"></i>Teacher Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                             style="width: 80px; height: 80px;">
                            <i class="fas fa-chalkboard-teacher text-white fa-2x"></i>
                        </div>
                        <h4><?php echo htmlspecialchars($teacher['name']); ?></h4>
                        <span class="badge bg-<?php echo $teacher['status'] == 'active' ? 'success' : 'secondary'; ?>">
                            <?php echo ucfirst($teacher['status']); ?>
                        </span>
                    </div>

                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Teacher ID:</th>
                            <td>#<?php echo $teacher['id']; ?></td>
                        </tr>
                        <tr>
                            <th>Login ID:</th>
                            <td><?php echo htmlspecialchars($teacher['login_id']); ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td>
                                <?php if ($teacher['email']): ?>
                                    <i class="fas fa-envelope text-primary me-1"></i>
                                    <?php echo htmlspecialchars($teacher['email']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td>
                                <?php if ($teacher['phone']): ?>
                                    <i class="fas fa-phone text-success me-1"></i>
                                    <?php echo htmlspecialchars($teacher['phone']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Member Since:</th>
                            <td><?php echo date('F j, Y', strtotime($teacher['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Last Updated:</th>
                            <td><?php echo date('F j, Y g:i A', strtotime($teacher['updated_at'])); ?></td>
                        </tr>
                    </table>

                    <?php if ($teacher['qualifications']): ?>
                        <div class="mt-3">
                            <h6>Qualifications:</h6>
                            <p class="text-muted"><?php echo nl2br(htmlspecialchars($teacher['qualifications'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Teaching Statistics
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border rounded p-3 bg-light">
                                <h3 class="text-primary mb-1"><?php echo $total_courses; ?></h3>
                                <small class="text-muted">Courses</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="border rounded p-3 bg-light">
                                <h3 class="text-success mb-1"><?php echo $total_students; ?></h3>
                                <small class="text-muted">Students</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assigned Courses and Students -->
        <div class="col-lg-8">
            <!-- Assigned Courses -->
            <div class="card shadow mb-4">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-book me-2"></i>Assigned Courses
                    </h5>
                    <span class="badge bg-light text-dark"><?php echo $total_courses; ?> courses</span>
                </div>
                <div class="card-body">
                    <?php if ($assigned_courses): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Course Title</th>
                                        <th>Duration</th>
                                        <th>Fee</th>
                                        <th>Students</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assigned_courses as $course): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($course['title']); ?></strong>
                                                <?php if ($course['description']): ?>
                                                    <br><small class="text-muted"><?php echo substr($course['description'], 0, 100); ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($course['duration']); ?></td>
                                            <td>৳<?php echo number_format($course['fee'], 2); ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $course['student_count']; ?> students</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $course['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($course['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <h5>No Courses Assigned</h5>
                            <p class="text-muted">This teacher hasn't been assigned to any courses yet.</p>
                            <a href="teachers.php" class="btn btn-primary">
                                <i class="fas fa-link me-2"></i>Assign Courses
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Assigned Students -->
            <div class="card shadow">
                <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Assigned Students
                    </h5>
                    <span class="badge bg-light text-dark"><?php echo $total_students; ?> students</span>
                </div>
                <div class="card-body">
                    <?php if ($assigned_students): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Course</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assigned_students as $student): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                         style="width: 35px; height: 35px;">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($student['email']): ?>
                                                    <i class="fas fa-envelope text-primary me-1"></i>
                                                    <?php echo htmlspecialchars($student['email']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($student['phone']): ?>
                                                    <i class="fas fa-phone text-success me-1"></i>
                                                    <?php echo htmlspecialchars($student['phone']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($student['course_name']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $student['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($student['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5>No Students Assigned</h5>
                            <p class="text-muted">No students have been assigned to this teacher yet.</p>
                            <a href="teachers.php" class="btn btn-primary">
                                <i class="fas fa-link me-2"></i>Assign Students
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-body text-center">
                    <div class="btn-group">
                        <a href="edit-teacher.php?id=<?php echo $teacher_id; ?>" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>Edit Teacher
                        </a>
                        <a href="?reset_password=<?php echo $teacher_id; ?>" class="btn btn-secondary" 
                           onclick="return confirm('Reset password to default (teacher123)?')">
                            <i class="fas fa-key me-2"></i>Reset Password
                        </a>
                        <a href="teachers.php?delete_teacher=<?php echo $teacher_id; ?>" class="btn btn-danger" 
                           onclick="return confirm('Are you sure you want to delete this teacher? This will remove all their assignments.')">
                            <i class="fas fa-trash me-2"></i>Delete Teacher
                        </a>
                        <a href="teachers.php" class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>All Teachers
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Add some interactive features
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effects to cards
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.transition = 'transform 0.2s ease';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>