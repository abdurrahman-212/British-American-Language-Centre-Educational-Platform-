<?php
include 'includes/config.php';

// স্টুডেন্ট লগইন চেক
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header('Location: student-login.php');
    exit;
}

// স্টুডেন্ট এর approved courses লোড করুন - student_courses টেবিল থেকে
$student_id = $_SESSION['student_id'];
$stmt = $pdo->prepare("
    SELECT c.*, sc.enrolled_at, sc.status 
    FROM student_courses sc 
    JOIN courses c ON sc.course_id = c.id 
    WHERE sc.student_id = ? AND sc.status = 'active'
    ORDER BY sc.enrolled_at DESC
");
$stmt->execute([$student_id]);
$enrolled_courses = $stmt->fetchAll();

// Pending enrollments - enrollments টেবিল থেকে
$pending_stmt = $pdo->prepare("
    SELECT c.*, e.created_at 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.student_id = ? AND e.admin_approved = FALSE
    ORDER BY e.created_at DESC
");
$pending_stmt->execute([$student_id]);
$pending_courses = $pending_stmt->fetchAll();

// যদি student_id কলাম না থাকে, তাহলে alternative query ব্যবহার করুন
if (empty($pending_courses)) {
    $pending_stmt = $pdo->prepare("
        SELECT c.*, e.created_at 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.id 
        WHERE e.email = ? AND e.admin_approved = FALSE
        ORDER BY e.created_at DESC
    ");
    $pending_stmt->execute([$_SESSION['student_email']]);
    $pending_courses = $pending_stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Student Dashboard</h1>
                <div>
                    <span class="btn btn-outline-primary me-2">
                        <i class="fas fa-user me-1"></i>Welcome, <?php echo $_SESSION['student_name']; ?>
                    </span>
                    <a href="student-logout.php" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Active Courses</h5>
                            <h2><?php echo count($enrolled_courses); ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-book fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Pending</h5>
                            <h2><?php echo count($pending_courses); ?></h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Classes</h5>
                            <h2>
                                <?php
                                // Safe query for class count
                                $class_count = 0;
                                if (!empty($enrolled_courses)) {
                                    $course_ids = array_column($enrolled_courses, 'id');
                                    $placeholders = str_repeat('?,', count($course_ids) - 1) . '?';
                                    $class_stmt = $pdo->prepare("
                                        SELECT COUNT(*) as class_count 
                                        FROM classes 
                                        WHERE course_id IN ($placeholders)
                                    ");
                                    $class_stmt->execute($course_ids);
                                    $class_count = $class_stmt->fetch()['class_count'];
                                }
                                echo $class_count;
                                ?>
                            </h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chalkboard-teacher fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Completed</h5>
                            <h2>
                                <?php
                                $completed_stmt = $pdo->prepare("
                                    SELECT COUNT(*) as completed_count 
                                    FROM student_courses 
                                    WHERE student_id = ? AND status = 'completed'
                                ");
                                $completed_stmt->execute([$student_id]);
                                echo $completed_stmt->fetch()['completed_count'];
                                ?>
                            </h2>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Enrollments -->
    <?php if ($pending_courses): ?>
    <div class="card shadow mb-4">
        <div class="card-header bg-warning text-white">
            <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Pending Enrollment Requests</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($pending_courses as $course): ?>
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo $course['title']; ?></h6>
                            <p class="card-text text-muted">Waiting for admin approval</p>
                            <small class="text-muted">
                                Requested: <?php echo date('M j, Y', strtotime($course['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Approved Courses -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-book me-2"></i>My Approved Courses</h5>
        </div>
        <div class="card-body">
            <?php if ($enrolled_courses): ?>
                <div class="row">
                    <?php foreach ($enrolled_courses as $course): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card h-100 course-card">
                            <?php if ($course['image']): ?>
                                <img src="<?php echo $course['image']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-book fa-3x text-white"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $course['title']; ?></h5>
                                <p class="card-text"><?php echo substr($course['description'], 0, 100); ?>...</p>
                                
                                <!-- Class List -->
                                <?php
                                $class_stmt = $pdo->prepare("
                                    SELECT * FROM classes 
                                    WHERE course_id = ? 
                                    ORDER BY class_date DESC, class_time DESC
                                    LIMIT 3
                                ");
                                $class_stmt->execute([$course['id']]);
                                $classes = $class_stmt->fetchAll();
                                ?>
                                
                                <?php if ($classes): ?>
                                <div class="mt-3">
                                    <h6>Recent Classes:</h6>
                                    <?php foreach ($classes as $class): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                        <div>
                                            <small class="fw-bold"><?php echo $class['title']; ?></small><br>
                                            <small class="text-muted">
                                                <?php echo date('M j, Y', strtotime($class['class_date'])); ?> 
                                                at <?php echo date('g:i A', strtotime($class['class_time'])); ?>
                                            </small>
                                        </div>
                                        <a href="class-details.php?class_id=<?php echo $class['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            View
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <small class="text-muted">
                                        Enrolled: <?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?>
                                    </small>
                                    <span class="badge bg-success">Active</span>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="course-details.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-play me-1"></i>Start Learning
                                </a>
                                <a href="class-list.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-list me-1"></i>All Classes
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                    <h5>No approved courses yet</h5>
                    <p>Your enrollment requests are pending admin approval. Once approved, your courses will appear here.</p>
                    <a href="courses.php" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i>Browse Courses
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>