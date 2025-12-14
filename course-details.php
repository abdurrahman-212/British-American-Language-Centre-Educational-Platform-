<?php
include 'includes/config.php';

// স্টুডেন্ট লগইন চেক
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header('Location: student-login.php');
    exit;
}

// কোর্স আইডি চেক
if (!isset($_GET['course_id'])) {
    header('Location: student-dashboard.php');
    exit;
}

$course_id = intval($_GET['course_id']);
$student_id = $_SESSION['student_id'];

// চেক করুন স্টুডেন্ট এই কোর্স এ এনরোল করা কিনা
$stmt = $pdo->prepare("
    SELECT c.*, sc.enrolled_at, sc.status 
    FROM student_courses sc 
    JOIN courses c ON sc.course_id = c.id 
    WHERE sc.student_id = ? AND sc.course_id = ? AND sc.status = 'active'
");
$stmt->execute([$student_id, $course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: student-dashboard.php');
    exit;
}

// কোর্সের ক্লাসগুলো লোড করুন
$class_stmt = $pdo->prepare("
    SELECT * FROM classes 
    WHERE course_id = ? 
    ORDER BY class_date ASC, class_time ASC
");
$class_stmt->execute([$course_id]);
$classes = $class_stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="student-dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($course['title']); ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Course Header -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">
                        <i class="fas fa-play-circle me-2"></i>
                        <?php echo htmlspecialchars($course['title']); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Course Image -->
                    <?php if ($course['image']): ?>
                        <img src="<?php echo $course['image']; ?>" class="img-fluid rounded mb-4" alt="<?php echo htmlspecialchars($course['title']); ?>">
                    <?php endif; ?>

                    <!-- Course Description -->
                    <h5>Course Description</h5>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>

                    <!-- Course Details -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-clock text-primary me-3 fa-lg"></i>
                                <div>
                                    <h6 class="mb-0">Duration</h6>
                                    <p class="text-muted mb-0"><?php echo $course['duration'] ? htmlspecialchars($course['duration']) : 'Self-paced'; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-tag text-primary me-3 fa-lg"></i>
                                <div>
                                    <h6 class="mb-0">Course Fee</h6>
                                    <p class="text-muted mb-0">৳<?php echo number_format($course['fee'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Classes List -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list-ol me-2"></i>
                        Course Classes
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($classes): ?>
                        <div class="list-group">
                            <?php foreach ($classes as $index => $class): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">
                                                <span class="badge bg-primary me-2">Class <?php echo $index + 1; ?></span>
                                                <?php echo htmlspecialchars($class['title']); ?>
                                            </h6>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($class['description']); ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('F j, Y', strtotime($class['class_date'])); ?>
                                                <i class="fas fa-clock ms-3 me-1"></i>
                                                <?php echo date('g:i A', strtotime($class['class_time'])); ?>
                                            </small>
                                        </div>
                                        <a href="class-details.php?class_id=<?php echo $class['id']; ?>" class="btn btn-primary btn-sm ms-3">
                                            <i class="fas fa-play me-1"></i>Start
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5>No Classes Scheduled</h5>
                            <p class="text-muted">Classes will be added soon. Please check back later.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="class-list.php?course_id=<?php echo $course_id; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-list me-2"></i>View All Classes
                        </a>
                        <a href="#" class="btn btn-outline-success">
                            <i class="fas fa-download me-2"></i>Download Materials
                        </a>
                        <a href="#" class="btn btn-outline-info">
                            <i class="fas fa-question-circle me-2"></i>Ask Question
                        </a>
                    </div>
                </div>
            </div>

            <!-- Course Progress -->
            <div class="card shadow-sm">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Your Progress
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <div class="mb-3">
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: 25%;" 
                                     aria-valuenow="25" aria-valuemin="0" aria-valuemax="100">25%</div>
                            </div>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i>
                            2 of 8 classes completed
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>