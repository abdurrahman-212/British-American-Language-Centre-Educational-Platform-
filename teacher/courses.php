<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$teacher_id = $_SESSION['teacher_id'];

// Get assigned courses with details
$courses_stmt = $pdo->prepare("
    SELECT DISTINCT c.*, 
           COUNT(DISTINCT ta.student_id) as student_count
    FROM teacher_assignments ta 
    JOIN courses c ON ta.course_id = c.id 
    WHERE ta.teacher_id = ? AND ta.status = 'active'
    GROUP BY c.id
    ORDER BY c.title
");
$courses_stmt->execute([$teacher_id]);
$courses = $courses_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - British American</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-book me-2"></i>My Courses</h2>
                    <span class="badge bg-primary"><?php echo count($courses); ?> Courses</span>
                </div>

                <?php if ($courses): ?>
                    <div class="row">
                        <?php foreach ($courses as $course): ?>
                            <div class="col-md-4 mb-4">
                                <div class="card h-100 shadow">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="card-title mb-0"><?php echo $course['title']; ?></h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="card-text"><?php echo substr($course['description'], 0, 150); ?>...</p>
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">
                                                <i class="fas fa-clock text-primary me-2"></i>
                                                <strong>Duration:</strong> <?php echo $course['duration']; ?>
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-users text-success me-2"></i>
                                                <strong>Students:</strong> <?php echo $course['student_count']; ?>
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-money-bill text-warning me-2"></i>
                                                <strong>Fee:</strong> ৳<?php echo number_format($course['fee'], 2); ?>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="card-footer">
                                        <a href="course-details.php?course_id=<?php echo $course['id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </a>
                                        <a href="classes.php?course_id=<?php echo $course['id']; ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-calendar me-1"></i>Classes
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book fa-4x text-muted mb-3"></i>
                        <h4>No Courses Assigned</h4>
                        <p class="text-muted">You haven't been assigned to any courses yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>