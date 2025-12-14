<?php
include 'includes/config.php';

// Admin view check
$admin_view = false;
if (isset($_GET['admin_view']) && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    $student_id = intval($_GET['admin_view']);
    $admin_view = true;
    
    // Fetch student details for admin view
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        header('Location: admin/students.php');
        exit;
    }
} else {
    // Normal student login check
    if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
        header('Location: student-login.php');
        exit;
    }
    $student_id = $_SESSION['student_id'];
}

// Fetch courses based on view type
if ($admin_view) {
    $stmt = $pdo->prepare("
        SELECT c.*, sc.enrolled_at, sc.status 
        FROM student_courses sc 
        JOIN courses c ON sc.course_id = c.id 
        WHERE sc.student_id = ? AND sc.status = 'active'
        ORDER BY sc.enrolled_at DESC
    ");
    $stmt->execute([$student_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, sc.enrolled_at, sc.status 
        FROM student_courses sc 
        JOIN courses c ON sc.course_id = c.id 
        WHERE sc.student_id = ? AND sc.status = 'active'
        ORDER BY sc.enrolled_at DESC
    ");
    $stmt->execute([$student_id]);
}
$enrolled_courses = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>
                    <?php if ($admin_view): ?>
                        <i class="fas fa-user-shield me-2 text-primary"></i>Student Dashboard (Admin View)
                    <?php else: ?>
                        Student Dashboard
                    <?php endif; ?>
                </h1>
                <div>
                    <?php if ($admin_view): ?>
                        <span class="btn btn-outline-primary me-2">
                            <i class="fas fa-user me-1"></i>Viewing: <?php echo $student['name']; ?>
                        </span>
                        <a href="admin/student_courses.php?student_id=<?php echo $student_id; ?>" class="btn btn-primary me-2">
                            <i class="fas fa-cog me-1"></i>Manage Courses
                        </a>
                        <a href="admin/students.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Back to Admin
                        </a>
                    <?php else: ?>
                        <span class="btn btn-outline-primary me-2">
                            <i class="fas fa-user me-1"></i>Welcome, <?php echo $_SESSION['student_name']; ?>
                        </span>
                        <a href="student-logout.php" class="btn btn-danger">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Notice -->
    <?php if ($admin_view): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>
        You are viewing <strong><?php echo $student['name']; ?>'s</strong> dashboard as administrator.
        You can manage courses and view all content.
    </div>
    <?php endif; ?>

    <!-- Rest of the dashboard content remains the same -->
    <!-- ... existing dashboard content ... -->