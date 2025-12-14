<?php
include 'includes/config.php';

// স্টুডেন্ট লগইন চেক
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    $_SESSION['error'] = "Please login first to enroll in a course.";
    header('Location: student-login.php');
    exit;
}

// কোর্স আইডি থাকলে সেট করুন
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// কোর্স ডিটেইলস লোড করুন
$course = null;
if ($course_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND status = 'active'");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        $_SESSION['error'] = "Course not found or not available.";
        header('Location: courses.php');
        exit;
    }
    
    // চেক করুন স্টুডেন্ট ইতিমধ্যে এই কোর্সে এনরোল করা কিনা
    $student_id = $_SESSION['student_id'];
    $stmt = $pdo->prepare("SELECT id FROM student_courses WHERE student_id = ? AND course_id = ? AND status = 'active'");
    $stmt->execute([$student_id, $course_id]);
    $existing_enrollment = $stmt->fetch();
    
    if ($existing_enrollment) {
        $_SESSION['error'] = "You are already enrolled in this course.";
        header('Location: student-dashboard.php');
        exit;
    }
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-user-plus me-2"></i>Course Enrollment
                    </h3>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($course): ?>
                    <div class="alert alert-info">
                        <div class="row">
                            <div class="col-md-3">
                                <?php if ($course['image']): ?>
                                    <img src="<?php echo $course['image']; ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="img-fluid rounded">
                                <?php else: ?>
                                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center" style="height: 120px;">
                                        <i class="fas fa-book fa-2x text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-9">
                                <h5>You are enrolling in: <strong><?php echo htmlspecialchars($course['title']); ?></strong></h5>
                                <?php if ($course['duration']): ?>
                                <p class="mb-1"><strong>Duration:</strong> <?php echo htmlspecialchars($course['duration']); ?></p>
                                <?php endif; ?>
                                <?php if ($course['fee']): ?>
                                <p class="mb-0"><strong>Course Fee:</strong> ৳<?php echo number_format($course['fee'], 2); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="student-info mb-4">
                        <h6>Your Information:</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['student_name']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['student_email']); ?></p>
                            </div>
                        </div>
                    </div>

                    <form id="enrollmentForm" action="process-enroll.php" method="POST">
                        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                        <input type="hidden" name="student_id" value="<?php echo $_SESSION['student_id']; ?>">
                        
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="message" class="form-label">Additional Message (Optional)</label>
                                <textarea class="form-control" id="message" name="message" rows="4" placeholder="Tell us about your expectations or any specific requirements..."></textarea>
                            </div>
                            
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="agree_terms" required>
                                    <label class="form-check-label" for="agree_terms">
                                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms and conditions</a>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-paper-plane me-2"></i>Confirm Enrollment
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <p>Please select a course to enroll.</p>
                            <a href="courses.php" class="btn btn-primary">Browse Courses</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>By enrolling in our courses, you agree to:</p>
                <ul>
                    <li>Attend classes regularly and complete assignments</li>
                    <li>Pay course fees on time</li>
                    <li>Follow the institute's rules and regulations</li>
                    <li>Maintain respectful behavior with teachers and fellow students</li>
                </ul>
                <p>For more details, please contact our office.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php
include 'includes/footer.php';
?>