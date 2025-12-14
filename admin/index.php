<?php
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Dashboard</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <span class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-calendar me-1"></i><?php echo date('F j, Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM courses WHERE status = 'active'");
                                echo $stmt->fetch()['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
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
                                Total Enrollments</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM enrollments");
                                echo $stmt->fetch()['total'];
                                ?>
                            </div>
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
                                Pending Requests</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM enrollments WHERE status = 'pending'");
                                echo $stmt->fetch()['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Completed</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM enrollments WHERE status = 'completed'");
                                echo $stmt->fetch()['total'];
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Enrollments & Courses -->
    <div class="row">
        <!-- Recent Enrollments -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>Recent Enrollments
                    </h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Course</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("
                                    SELECT e.*, c.title as course_name 
                                    FROM enrollments e 
                                    LEFT JOIN courses c ON e.course_id = c.id 
                                    ORDER BY e.created_at DESC 
                                    LIMIT 8
                                ");
                                $enrollments = $stmt->fetchAll();
                                
                                if ($enrollments) {
                                    foreach ($enrollments as $enrollment) {
                                        $status_badge = match($enrollment['status']) {
                                            'pending' => '<span class="badge bg-warning">Pending</span>',
                                            'contacted' => '<span class="badge bg-info">Contacted</span>',
                                            'completed' => '<span class="badge bg-success">Completed</span>',
                                            default => '<span class="badge bg-secondary">Unknown</span>'
                                        };
                                ?>
                                <tr>
                                    <td><?php echo $enrollment['id']; ?></td>
                                    <td><?php echo htmlspecialchars($enrollment['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($enrollment['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($enrollment['course_name']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($enrollment['created_at'])); ?></td>
                                    <td><?php echo $status_badge; ?></td>
                                    <td>
                                        <a href="enrollments.php?view=<?php echo $enrollment['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                    }
                                } else {
                                    echo '<tr><td colspan="7" class="text-center">No enrollments found.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="enrollments.php" class="btn btn-primary">View All Enrollments</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Courses -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-book me-2"></i>Recent Courses
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    $stmt = $pdo->query("SELECT * FROM courses ORDER BY created_at DESC LIMIT 5");
                    $courses = $stmt->fetchAll();
                    
                    if ($courses) {
                        foreach ($courses as $course) {
                    ?>
                    <div class="mb-3 pb-2 border-bottom">
                        <h6 class="font-weight-bold"><?php echo htmlspecialchars($course['title']); ?></h6>
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i><?php echo $course['duration'] ?: 'Self-paced'; ?>
                            <br>
                            <i class="fas fa-tag me-1"></i>৳<?php echo number_format($course['fee'], 2); ?>
                        </small>
                    </div>
                    <?php
                        }
                    } else {
                        echo '<p class="text-center">No courses found.</p>';
                    }
                    ?>
                    <div class="text-center mt-3">
                        <a href="courses.php" class="btn btn-outline-primary">View All Courses</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
include 'includes/footer.php';
?>