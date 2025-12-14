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
    SELECT c.* FROM student_courses sc 
    JOIN courses c ON sc.course_id = c.id 
    WHERE sc.student_id = ? AND sc.course_id = ? AND sc.status = 'active'
");
$stmt->execute([$student_id, $course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: student-dashboard.php');
    exit;
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="student-dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active"><?php echo $course['title']; ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><?php echo $course['title']; ?></h4>
                </div>
                <div class="card-body">
                    <div class="ratio ratio-16x9 mb-4">
                        <iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" 
                                title="Course Video" allowfullscreen></iframe>
                    </div>
                    
                    <h5>Course Description</h5>
                    <p><?php echo nl2br($course['description']); ?></p>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h6><i class="fas fa-clock me-2"></i>Duration</h6>
                            <p><?php echo $course['duration'] ?: 'Self-paced'; ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-tag me-2"></i>Course Fee</h6>
                            <p>৳<?php echo number_format($course['fee'], 2); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Course Materials</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-pdf me-2 text-danger"></i>Course Syllabus
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-word me-2 text-primary"></i>Assignment 1
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-video me-2 text-success"></i>Lecture Notes
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="#" class="btn btn-outline-primary">
                            <i class="fas fa-download me-2"></i>Download Materials
                        </a>
                        <a href="#" class="btn btn-outline-success">
                            <i class="fas fa-tasks me-2"></i>Submit Assignment
                        </a>
                        <a href="#" class="btn btn-outline-info">
                            <i class="fas fa-question-circle me-2"></i>Ask Question
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>