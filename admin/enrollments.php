<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Update Enrollment Status
if ($_POST && isset($_POST['update_status'])) {
    $enrollment_id = intval($_POST['enrollment_id']);
    $status = $_POST['status'];
    $admin_notes = trim($_POST['admin_notes']);
    
    try {
        // প্রথমে চেক করুন admin_notes কলাম আছে কিনা
        $stmt = $pdo->query("SHOW COLUMNS FROM enrollments LIKE 'admin_notes'");
        $column_exists = $stmt->fetch();
        
        if ($column_exists) {
            $sql = "UPDATE enrollments SET status = ?, admin_notes = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status, $admin_notes, $enrollment_id]);
        } else {
            // যদি admin_notes কলাম না থাকে, শুধু status আপডেট করুন
            $sql = "UPDATE enrollments SET status = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$status, $enrollment_id]);
        }
        
        $success = "Enrollment status updated successfully!";
    } catch (PDOException $e) {
        $error = "Error updating enrollment: " . $e->getMessage();
    }
}

// Approve Enrollment
if (isset($_GET['approve'])) {
    $enrollment_id = intval($_GET['approve']);
    
    try {
        // Get enrollment details
        $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE id = ?");
        $stmt->execute([$enrollment_id]);
        $enrollment = $stmt->fetch();
        
        if ($enrollment) {
            // Update enrollment status to approved
            $sql = "UPDATE enrollments SET admin_approved = TRUE, status = 'completed' WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$enrollment_id]);
            
            // Add to student_courses table
            $course_sql = "INSERT INTO student_courses (student_id, course_id, enrolled_at, status) VALUES (?, ?, NOW(), 'active')";
            $course_stmt = $pdo->prepare($course_sql);
            $course_stmt->execute([$enrollment['student_id'], $enrollment['course_id']]);
            
            $success = "Enrollment approved successfully! Student has been added to the course.";
        }
    } catch (PDOException $e) {
        $error = "Error approving enrollment: " . $e->getMessage();
    }
}

// Reject Enrollment
if (isset($_GET['reject'])) {
    $enrollment_id = intval($_GET['reject']);
    
    try {
        $sql = "UPDATE enrollments SET status = 'rejected' WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$enrollment_id]);
        $success = "Enrollment rejected successfully!";
    } catch (PDOException $e) {
        $error = "Error rejecting enrollment: " . $e->getMessage();
    }
}

// Delete Enrollment
if (isset($_GET['delete'])) {
    $enrollment_id = intval($_GET['delete']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE id = ?");
        $stmt->execute([$enrollment_id]);
        $success = "Enrollment deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error deleting enrollment: " . $e->getMessage();
    }
}

// View Single Enrollment
$enrollment = null;
if (isset($_GET['view'])) {
    $enrollment_id = intval($_GET['view']);
    $stmt = $pdo->prepare("
        SELECT e.*, c.title as course_name 
        FROM enrollments e 
        LEFT JOIN courses c ON e.course_id = c.id 
        WHERE e.id = ?
    ");
    $stmt->execute([$enrollment_id]);
    $enrollment = $stmt->fetch();
}

// Fetch enrollments with search
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    $stmt = $pdo->prepare("
        SELECT e.*, c.title as course_name 
        FROM enrollments e 
        LEFT JOIN courses c ON e.course_id = c.id 
        WHERE e.student_name LIKE ? OR e.phone LIKE ? OR e.email LIKE ? OR c.title LIKE ?
        ORDER BY e.created_at DESC
    ");
    $stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT e.*, c.title as course_name 
        FROM enrollments e 
        LEFT JOIN courses c ON e.course_id = c.id 
        ORDER BY e.created_at DESC
    ");
}
$enrollments = $stmt->fetchAll();

// Count statistics
$total_enrollments = count($enrollments);
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

foreach ($enrollments as $enroll) {
    if ($enroll['admin_approved']) {
        $approved_count++;
    } elseif ($enroll['status'] == 'rejected') {
        $rejected_count++;
    } else {
        $pending_count++;
    }
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Enrollment Management</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <span class="btn btn-sm btn-outline-secondary">
                Total: <?php echo $total_enrollments; ?> Enrollments
            </span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Enrollments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_enrollments; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Approval</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Approved</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $approved_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Rejected</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $rejected_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-search me-2"></i>Search Enrollments
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <input type="text" name="search" class="form-control" placeholder="Search by student name, phone, email or course name..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i>Search
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="enrollments.php" class="btn btn-secondary w-100">
                        <i class="fas fa-redo me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['view']) && $enrollment): ?>
    <!-- Single Enrollment View -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-eye me-2"></i>Enrollment Details - ID: <?php echo $enrollment['id']; ?>
            </h6>
            <a href="enrollments.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Back to List
            </a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Student Information</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Name:</th>
                                    <td><?php echo htmlspecialchars($enrollment['student_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td>
                                        <a href="tel:<?php echo htmlspecialchars($enrollment['phone']); ?>" class="text-decoration-none">
                                            <i class="fas fa-phone me-1 text-success"></i><?php echo htmlspecialchars($enrollment['phone']); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>
                                        <?php if ($enrollment['email']): ?>
                                            <a href="mailto:<?php echo htmlspecialchars($enrollment['email']); ?>" class="text-decoration-none">
                                                <i class="fas fa-envelope me-1 text-primary"></i><?php echo htmlspecialchars($enrollment['email']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Student ID:</th>
                                    <td>
                                        <?php if ($enrollment['student_id']): ?>
                                            <span class="badge bg-info">#<?php echo $enrollment['student_id']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not available</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Course Information</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="40%">Course:</th>
                                    <td><?php echo htmlspecialchars($enrollment['course_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Enrollment Date:</th>
                                    <td><?php echo date('F j, Y g:i A', strtotime($enrollment['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        <?php
                                        $status_badge = match($enrollment['status']) {
                                            'pending' => '<span class="badge bg-warning">Pending</span>',
                                            'contacted' => '<span class="badge bg-info">Contacted</span>',
                                            'completed' => '<span class="badge bg-success">Completed</span>',
                                            'rejected' => '<span class="badge bg-danger">Rejected</span>',
                                            default => '<span class="badge bg-secondary">Unknown</span>'
                                        };
                                        echo $status_badge;
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Admin Approved:</th>
                                    <td>
                                        <?php echo $enrollment['admin_approved'] 
                                            ? '<span class="badge bg-success">Yes</span>' 
                                            : '<span class="badge bg-warning">No</span>'; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($enrollment['message']): ?>
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0">Student Message</h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-comment me-2"></i>
                        <?php echo nl2br(htmlspecialchars($enrollment['message'])); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Update Status Form -->
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="mb-0">Manage Enrollment</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <form method="POST" class="mb-3">
                                <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Update Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="pending" <?php echo $enrollment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="contacted" <?php echo $enrollment['status'] == 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                                        <option value="completed" <?php echo $enrollment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="rejected" <?php echo $enrollment['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="admin_notes" class="form-label">Admin Notes</label>
                                    <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3" placeholder="Add any notes about this enrollment..."><?php echo htmlspecialchars($enrollment['admin_notes'] ?? ''); ?></textarea>
                                </div>
                                
                                <button type="submit" name="update_status" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Status
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <div class="d-grid gap-2">
                                <?php if (!$enrollment['admin_approved'] && $enrollment['status'] != 'rejected'): ?>
                                    <a href="enrollments.php?approve=<?php echo $enrollment['id']; ?>" class="btn btn-success" onclick="return confirm('Approve this enrollment? Student will be added to the course.')">
                                        <i class="fas fa-check me-2"></i>Approve Enrollment
                                    </a>
                                    <a href="enrollments.php?reject=<?php echo $enrollment['id']; ?>" class="btn btn-danger" onclick="return confirm('Reject this enrollment?')">
                                        <i class="fas fa-times me-2"></i>Reject Enrollment
                                    </a>
                                <?php elseif ($enrollment['admin_approved']): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i>
                                        This enrollment has been approved. Student is enrolled in the course.
                                    </div>
                                <?php elseif ($enrollment['status'] == 'rejected'): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-times-circle me-2"></i>
                                        This enrollment has been rejected.
                                    </div>
                                <?php endif; ?>
                                
                                <a href="tel:<?php echo htmlspecialchars($enrollment['phone']); ?>" class="btn btn-outline-success">
                                    <i class="fas fa-phone me-2"></i>Call Student
                                </a>
                                <?php if ($enrollment['email']): ?>
                                <a href="mailto:<?php echo htmlspecialchars($enrollment['email']); ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-envelope me-2"></i>Email Student
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- All Enrollments -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list me-2"></i>All Enrollments
                <?php if ($search): ?>
                    <small class="text-muted">(Search results for: "<?php echo htmlspecialchars($search); ?>")</small>
                <?php endif; ?>
            </h6>
        </div>
        <div class="card-body">
            <?php if ($enrollments): ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Course</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Approved</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $enroll): 
                                $status_badge = match($enroll['status']) {
                                    'pending' => '<span class="badge bg-warning">Pending</span>',
                                    'contacted' => '<span class="badge bg-info">Contacted</span>',
                                    'completed' => '<span class="badge bg-success">Completed</span>',
                                    'rejected' => '<span class="badge bg-danger">Rejected</span>',
                                    default => '<span class="badge bg-secondary">Unknown</span>'
                                };
                                
                                $approved_badge = $enroll['admin_approved'] 
                                    ? '<span class="badge bg-success">Yes</span>' 
                                    : '<span class="badge bg-warning">No</span>';
                            ?>
                            <tr>
                                <td><?php echo $enroll['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($enroll['student_name']); ?></strong>
                                    <?php if ($enroll['student_id']): ?>
                                        <br><small class="text-muted">ID: #<?php echo $enroll['student_id']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="tel:<?php echo htmlspecialchars($enroll['phone']); ?>" class="text-decoration-none">
                                        <i class="fas fa-phone me-1 text-success"></i><?php echo htmlspecialchars($enroll['phone']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($enroll['email']): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($enroll['email']); ?>" class="text-decoration-none">
                                            <i class="fas fa-envelope me-1 text-primary"></i><?php echo htmlspecialchars($enroll['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($enroll['course_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($enroll['created_at'])); ?></td>
                                <td><?php echo $status_badge; ?></td>
                                <td><?php echo $approved_badge; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="enrollments.php?view=<?php echo $enroll['id']; ?>" class="btn btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (!$enroll['admin_approved'] && $enroll['status'] != 'rejected'): ?>
                                            <a href="enrollments.php?approve=<?php echo $enroll['id']; ?>" class="btn btn-success" title="Approve" onclick="return confirm('Approve this enrollment?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="enrollments.php?reject=<?php echo $enroll['id']; ?>" class="btn btn-danger" title="Reject" onclick="return confirm('Reject this enrollment?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="enrollments.php?delete=<?php echo $enroll['id']; ?>" 
                                           class="btn btn-dark" 
                                           onclick="return confirm('Are you sure you want to delete this enrollment?')"
                                           title="Delete">
                                            <i class="fas fa-trash"></i>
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
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5>No enrollments found</h5>
                    <p class="text-muted">
                        <?php if ($search): ?>
                            No enrollments match your search criteria.
                        <?php else: ?>
                            Student enrollments will appear here when they apply for courses.
                        <?php endif; ?>
                    </p>
                    <?php if ($search): ?>
                        <a href="enrollments.php" class="btn btn-primary">View All Enrollments</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>