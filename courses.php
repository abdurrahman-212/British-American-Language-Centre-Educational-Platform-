<?php
include 'includes/config.php';
include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row mb-5">
        <div class="col text-center">
            <h1 class="display-4 fw-bold text-primary">Our Courses</h1>
            <p class="lead">Explore our comprehensive English language courses</p>
        </div>
    </div>

    <div class="row g-4">
        <?php
        try {
            $stmt = $pdo->query("SELECT * FROM courses WHERE status = 'active' ORDER BY created_at DESC");
            $courses = $stmt->fetchAll();
            
            if ($courses) {
                foreach ($courses as $course) {
        ?>
        <div class="col-lg-6">
            <div class="card course-card h-100">
                <div class="row g-0">
                    <div class="col-md-4">
                        <?php if ($course['image']): ?>
                            <img src="<?php echo $course['image']; ?>" class="img-fluid h-100 w-100" alt="<?php echo htmlspecialchars($course['title']); ?>" style="object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary h-100 d-flex align-items-center justify-content-center">
                                <i class="fas fa-book fa-2x text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <div class="card-body d-flex flex-column h-100">
                            <h4 class="card-title text-primary"><?php echo htmlspecialchars($course['title']); ?></h4>
                            <p class="card-text flex-grow-1"><?php echo htmlspecialchars($course['description']); ?></p>
                            
                            <div class="course-meta mb-3">
                                <?php if ($course['duration']): ?>
                                <span class="badge bg-secondary me-2">
                                    <i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($course['duration']); ?>
                                </span>
                                <?php endif; ?>
                                
                                <?php if ($course['fee']): ?>
                                <span class="badge bg-success">
                                    <i class="fas fa-tag me-1"></i>৳<?php echo number_format($course['fee'], 2); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-auto">
                                <?php if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true): ?>
                                    <a href="enroll.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-1"></i>Enroll in this Course
                                    </a>
                                <?php else: ?>
                                    <a href="student-login.php" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt me-1"></i>Login to Enroll
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
                }
            } else {
                echo '<div class="col-12 text-center"><div class="alert alert-info">No courses available at the moment. Please check back later.</div></div>';
            }
        } catch (PDOException $e) {
            echo '<div class="col-12 text-center"><div class="alert alert-danger">Error loading courses. Please try again later.</div></div>';
        }
        ?>
    </div>
</div>

<?php
include 'includes/footer.php';
?>