<?php
include 'includes/config.php';
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="display-4 fw-bold mb-4">Welcome to British American Language Centre</h1>
                <p class="lead mb-4">Master English with confidence through our comprehensive courses designed for all levels. Join thousands of successful students today!</p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <?php if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true): ?>
                        <a href="student-dashboard.php" class="btn btn-light btn-lg">
                            <i class="fas fa-tachometer-alt me-2"></i>My Dashboard
                        </a>
                    <?php else: ?>
                        <a href="student-register.php" class="btn btn-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Register Now
                        </a>
                        <a href="student-login.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Student Login
                        </a>
                    <?php endif; ?>
                    <a href="courses.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-book me-2"></i>View Courses
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Courses Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row mb-5">
            <div class="col text-center">
                <h2 class="display-5 fw-bold">Our Popular Courses</h2>
                <p class="lead">Choose from our wide range of English language courses</p>
            </div>
        </div>
        
        <div class="row g-4">
            <?php
            // ফিচার্ড কোর্সগুলো ডাটাবেজ থেকে লোড করব
            try {
                $stmt = $pdo->query("SELECT * FROM courses WHERE status = 'active' LIMIT 6");
                $courses = $stmt->fetchAll();
                
                if ($courses) {
                    foreach ($courses as $course) {
            ?>
            <div class="col-lg-4 col-md-6">
                <div class="card course-card h-100">
                    <?php if ($course['image']): ?>
                    <img src="<?php echo $course['image']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($course['title']); ?>" style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                    <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="fas fa-book fa-3x text-white"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <h5 class="card-title text-primary"><?php echo htmlspecialchars($course['title']); ?></h5>
                        <p class="card-text"><?php echo substr(htmlspecialchars($course['description']), 0, 100); ?>...</p>
                        
                        <div class="course-meta">
                            <?php if ($course['duration']): ?>
                            <p class="mb-1"><i class="fas fa-clock me-2 text-muted"></i><?php echo htmlspecialchars($course['duration']); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($course['fee']): ?>
                            <p class="mb-3"><i class="fas fa-tag me-2 text-muted"></i>৳<?php echo number_format($course['fee'], 2); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent">
                        <?php if (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true): ?>
                            <a href="enroll.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary w-100">
                                <i class="fas fa-arrow-right me-1"></i>Enroll Now
                            </a>
                        <?php else: ?>
                            <a href="student-login.php" class="btn btn-primary w-100">
                                <i class="fas fa-sign-in-alt me-1"></i>Login to Enroll
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
                    }
                } else {
                    echo '<div class="col-12 text-center"><p>No courses available at the moment.</p></div>';
                }
            } catch (PDOException $e) {
                echo '<div class="col-12 text-center"><p>Error loading courses.</p></div>';
            }
            ?>
        </div>
        
        <div class="row mt-5">
            <div class="col text-center">
                <a href="courses.php" class="btn btn-outline-primary btn-lg">
                    View All Courses <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us Section -->
<section class="py-5">
    <div class="container">
        <div class="row mb-5">
            <div class="col text-center">
                <h2 class="display-5 fw-bold">Why Choose Us?</h2>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="feature-icon mb-3">
                    <i class="fas fa-chalkboard-teacher fa-3x text-primary"></i>
                </div>
                <h4>Expert Teachers</h4>
                <p>Learn from experienced and certified English language instructors.</p>
            </div>
            
            <div class="col-md-4 text-center">
                <div class="feature-icon mb-3">
                    <i class="fas fa-book-open fa-3x text-primary"></i>
                </div>
                <h4>Comprehensive Curriculum</h4>
                <p>Well-structured courses designed for practical language use.</p>
            </div>
            
            <div class="col-md-4 text-center">
                <div class="feature-icon mb-3">
                    <i class="fas fa-users fa-3x text-primary"></i>
                </div>
                <h4>Interactive Classes</h4>
                <p>Engaging and interactive learning environment.</p>
            </div>
        </div>
    </div>
</section>

<?php
include 'includes/footer.php';
?>