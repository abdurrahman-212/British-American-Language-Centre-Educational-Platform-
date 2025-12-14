<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Student ID check
if (!isset($_GET['id'])) {
    header('Location: students.php');
    exit;
}

$student_id = intval($_GET['id']);

// Fetch student details
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: students.php');
    exit;
}

// Fetch student's enrolled courses
$courses_stmt = $pdo->prepare("
    SELECT c.*, sc.enrolled_at, sc.status 
    FROM student_courses sc 
    JOIN courses c ON sc.course_id = c.id 
    WHERE sc.student_id = ? 
    ORDER BY sc.enrolled_at DESC
");
$courses_stmt->execute([$student_id]);
$enrolled_courses = $courses_stmt->fetchAll();

// Fetch student's enrollment requests
$enrollments_stmt = $pdo->prepare("
    SELECT e.*, c.title as course_name 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.student_id = ? 
    ORDER BY e.created_at DESC
");
$enrollments_stmt->execute([$student_id]);
$enrollments = $enrollments_stmt->fetchAll();

// Count statistics
$total_courses = count($enrolled_courses);
$active_courses = 0;
$completed_courses = 0;

foreach ($enrolled_courses as $course) {
    if ($course['status'] == 'active') $active_courses++;
    if ($course['status'] == 'completed') $completed_courses++;
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Student Details</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="students.php" class="btn btn-secondary me-2">
                <i class="fas fa-arrow-left me-1"></i>Back to Students
            </a>
            <?php if ($student['phone']): ?>
            <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>" class="btn btn-success me-2">
                <i class="fas fa-phone me-1"></i>Call Student
            </a>
            <?php endif; ?>
            <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="btn btn-primary">
                <i class="fas fa-envelope me-1"></i>Email Student
            </a>
        </div>
    </div>

    <!-- Student Information -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Student Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr>
                            <th width="30%">Student ID:</th>
                            <td><strong>#<?php echo $student['id']; ?></strong></td>
                        </tr>
                        <tr>
                            <th>Full Name:</th>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td>
                                <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>">
                                    <?php echo htmlspecialchars($student['email']); ?>
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td>
                                <?php if ($student['phone']): ?>
                                    <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>">
                                        <?php echo htmlspecialchars($student['phone']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Registered Date:</th>
                            <td><?php echo date('F j, Y g:i A', strtotime($student['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <th>Account Status:</th>
                            <td>
                                <span class="badge bg-success">Active</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Student Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body py-3">
                                    <h4><?php echo $total_courses; ?></h4>
                                    <small>Total Courses</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-success text-white">
                                <div class="card-body py-3">
                                    <h4><?php echo $active_courses; ?></h4>
                                    <small>Active Courses</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body py-3">
                                    <h4><?php echo $completed_courses; ?></h4>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <h6>Quick Actions:</h6>
                        <div class="d-grid gap-2">
                            <a href="student_courses.php?student_id=<?php echo $student_id; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-book me-1"></i>View All Courses
                            </a>
                            <button class="btn btn-outline-info" onclick="showStudentNotes()">
                                <i class="fas fa-sticky-note me-1"></i>Add Notes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enrollment Requests -->
    <?php if ($enrollments): ?>
    <div class="card shadow mb-4">
        <div class="card-header bg-warning text-white">
            <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Enrollment Requests</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Course</th>
                            <th>Request Date</th>
                            <th>Status</th>
                            <th>Approved</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $enrollment): 
                            $status_badge = match($enrollment['status']) {
                                'pending' => '<span class="badge bg-warning">Pending</span>',
                                'contacted' => '<span class="badge bg-info">Contacted</span>',
                                'completed' => '<span class="badge bg-success">Completed</span>',
                                'rejected' => '<span class="badge bg-danger">Rejected</span>',
                                default => '<span class="badge bg-secondary">Unknown</span>'
                            };
                            
                            $approved_badge = $enrollment['admin_approved'] 
                                ? '<span class="badge bg-success">Yes</span>' 
                                : '<span class="badge bg-warning">No</span>';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($enrollment['course_name']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($enrollment['created_at'])); ?></td>
                            <td><?php echo $status_badge; ?></td>
                            <td><?php echo $approved_badge; ?></td>
                            <td>
                                <a href="enrollments.php?view=<?php echo $enrollment['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Enrolled Courses -->
    <div class="card shadow">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="fas fa-book me-2"></i>Enrolled Courses (<?php echo $total_courses; ?>)</h5>
        </div>
        <div class="card-body">
            <?php if ($enrolled_courses): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Course</th>
                                <th>Enrolled Date</th>
                                <th>Status</th>
                                <th>Duration</th>
                                <th>Fee</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_courses as $course): 
                                $status_badge = $course['status'] == 'active' 
                                    ? '<span class="badge bg-success">Active</span>'
                                    : '<span class="badge bg-secondary">Completed</span>';
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($course['title']); ?></strong>
                                    <?php if ($course['description']): ?>
                                        <br><small class="text-muted"><?php echo substr($course['description'], 0, 50); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?></td>
                                <td><?php echo $status_badge; ?></td>
                                <td><?php echo $course['duration'] ?: 'Not set'; ?></td>
                                <td>৳<?php echo number_format($course['fee'], 2); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="../course-content.php?course_id=<?php echo $course['id']; ?>" target="_blank" class="btn btn-info" title="View Course">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-warning" title="Edit Course">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                    <h5>No courses enrolled</h5>
                    <p class="text-muted">This student hasn't enrolled in any courses yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Student Notes Modal -->
<div class="modal fade" id="studentNotesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Notes for <?php echo htmlspecialchars($student['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="studentNotesForm">
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="Add any notes about this student..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveStudentNotes()">Save Notes</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showStudentNotes() {
    const modal = new bootstrap.Modal(document.getElementById('studentNotesModal'));
    modal.show();
}

function saveStudentNotes() {
    const notes = document.getElementById('notes').value;
    if (notes.trim()) {
        // Here you can implement AJAX to save notes
        alert('Notes feature will be implemented soon!');
        const modal = bootstrap.Modal.getInstance(document.getElementById('studentNotesModal'));
        modal.hide();
    } else {
        alert('Please enter some notes');
    }
}
</script>
</body>
</html>