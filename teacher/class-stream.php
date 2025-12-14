<?php
session_start();
include '../includes/config.php';

// Teacher login check
if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Class ID check
if (!isset($_GET['class_id'])) {
    header('Location: classes.php');
    exit;
}

$class_id = intval($_GET['class_id']);
$teacher_id = $_SESSION['teacher_id'];

// Get class details and verify teacher access
$stmt = $pdo->prepare("
    SELECT c.*, crs.title as course_name 
    FROM classes c 
    JOIN courses crs ON c.course_id = crs.id 
    WHERE c.id = ? AND c.teacher_id = ?
");
$stmt->execute([$class_id, $teacher_id]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: classes.php');
    exit;
}

// Get assigned students for this class
$students_stmt = $pdo->prepare("
    SELECT s.* 
    FROM teacher_assignments ta 
    JOIN students s ON ta.student_id = s.id 
    WHERE ta.teacher_id = ? AND ta.course_id = ? AND ta.status = 'active'
");
$students_stmt->execute([$teacher_id, $class['course_id']]);
$students = $students_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Stream - British American</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-chalkboard-teacher me-2"></i>
                Class Stream - <?php echo $class['course_name']; ?>
            </a>
            <div>
                <span class="text-white me-3"><?php echo $_SESSION['teacher_name']; ?></span>
                <a href="dashboard.php" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Video Stream Section -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-video me-2"></i>
                            <?php echo $class['title']; ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- Video Player -->
                        <div class="ratio ratio-16x9 bg-dark rounded mb-3">
                            <div class="d-flex justify-content-center align-items-center h-100 text-white">
                                <div class="text-center">
                                    <i class="fas fa-video fa-4x mb-3"></i>
                                    <h4>Live Class Stream</h4>
                                    <p>Stream your class using your preferred video conferencing tool</p>
                                    <div class="mt-3">
                                        <button class="btn btn-success me-2">
                                            <i class="fas fa-play me-1"></i>Start Stream
                                        </button>
                                        <button class="btn btn-warning">
                                            <i class="fas fa-stop me-1"></i>Stop Stream
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Class Details -->
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Class Information</h6>
                                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($class['class_date'])); ?></p>
                                <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($class['class_time'])); ?></p>
                                <p><strong>Duration:</strong> <?php echo $class['duration']; ?> minutes</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Class Description</h6>
                                <p><?php echo nl2br(htmlspecialchars($class['description'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students and Chat Section -->
            <div class="col-lg-4">
                <!-- Students List -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-users me-2"></i>
                            Students (<?php echo count($students); ?>)
                        </h6>
                    </div>
                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                        <?php foreach ($students as $student): ?>
                            <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                                <i class="fas fa-user-circle text-primary me-3 fa-lg"></i>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0"><?php echo $student['name']; ?></h6>
                                    <small class="text-muted"><?php echo $student['email']; ?></small>
                                </div>
                                <span class="badge bg-success">Present</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-primary">
                                <i class="fas fa-share me-2"></i>Share Screen
                            </button>
                            <button class="btn btn-outline-success">
                                <i class="fas fa-file-upload me-2"></i>Upload Material
                            </button>
                            <button class="btn btn-outline-info">
                                <i class="fas fa-question-circle me-2"></i>Q&A Session
                            </button>
                            <button class="btn btn-outline-warning">
                                <i class="fas fa-poll me-2"></i>Start Poll
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>