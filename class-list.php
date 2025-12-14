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

// কোর্সের সব ক্লাসগুলো লোড করুন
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
                    <li class="breadcrumb-item"><a href="course-details.php?course_id=<?php echo $course_id; ?>"><?php echo htmlspecialchars($course['title']); ?></a></li>
                    <li class="breadcrumb-item active">All Classes</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        All Classes - <?php echo htmlspecialchars($course['title']); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <?php if ($classes): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Title</th>
                                        <th>Date & Time</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($classes as $index => $class): ?>
                                        <tr>
                                            <td>
                                                <strong>Class <?php echo $index + 1; ?></strong>
                                            </td>
                                            <td>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($class['title']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($class['description']); ?></small>
                                            </td>
                                            <td>
                                                <i class="fas fa-calendar text-primary me-1"></i>
                                                <?php echo date('M j, Y', strtotime($class['class_date'])); ?><br>
                                                <i class="fas fa-clock text-primary me-1"></i>
                                                <?php echo date('g:i A', strtotime($class['class_time'])); ?>
                                            </td>
                                            <td>
                                                <i class="fas fa-hourglass-half text-primary me-1"></i>
                                                <?php echo $class['duration'] ? $class['duration'] . ' mins' : '60 mins'; ?>
                                            </td>
                                            <td>
                                                <?php if ($index < 2): ?>
                                                    <span class="badge bg-success">Completed</span>
                                                <?php elseif ($index == 2): ?>
                                                    <span class="badge bg-warning">In Progress</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Upcoming</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="class-details.php?class_id=<?php echo $class['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-play me-1"></i>Start
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                            <h4>No Classes Scheduled Yet</h4>
                            <p class="text-muted mb-4">Classes will be added to this course soon. Please check back later.</p>
                            <a href="course-details.php?course_id=<?php echo $course_id; ?>" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-1"></i>Back to Course
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>