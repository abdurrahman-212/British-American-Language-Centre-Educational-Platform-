<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Fetch students with search
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    $stmt = $pdo->prepare("
        SELECT s.*, COUNT(sc.id) as course_count 
        FROM students s 
        LEFT JOIN student_courses sc ON s.id = sc.student_id 
        WHERE s.name LIKE ? OR s.email LIKE ? OR s.phone LIKE ? OR s.id = ?
        GROUP BY s.id 
        ORDER BY s.created_at DESC
    ");
    
    // Check if search is numeric for ID search
    if (is_numeric($search)) {
        $stmt->execute(["%$search%", "%$search%", "%$search%", $search]);
    } else {
        $stmt->execute(["%$search%", "%$search%", "%$search%", 0]);
    }
} else {
    $stmt = $pdo->query("
        SELECT s.*, COUNT(sc.id) as course_count 
        FROM students s 
        LEFT JOIN student_courses sc ON s.id = sc.student_id 
        GROUP BY s.id 
        ORDER BY s.created_at DESC
    ");
}
$students = $stmt->fetchAll();

// Count total students
$total_students = count($students);

// Count students with courses
$students_with_courses = 0;
foreach ($students as $student) {
    if ($student['course_count'] > 0) {
        $students_with_courses++;
    }
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Student Management</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <span class="btn btn-sm btn-outline-secondary">
                Total: <?php echo $total_students; ?> Students
            </span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Students</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_students; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                With Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $students_with_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Without Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_students - $students_with_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-clock fa-2x text-gray-300"></i>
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
                <i class="fas fa-search me-2"></i>Search Students
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search by student ID, name, email, or phone number..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <small class="text-muted">
                        You can search by: Student ID, Name, Email, or Phone Number
                    </small>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i>Search
                    </button>
                </div>
                <div class="col-md-2">
                    <a href="students.php" class="btn btn-secondary w-100">
                        <i class="fas fa-redo me-1"></i>Reset
                    </a>
                </div>
            </form>
            
            <!-- Quick Search Examples -->
            <div class="mt-3">
                <small class="text-muted">
                    <strong>Quick search examples:</strong><br>
                    • By ID: <code>1</code>, <code>5</code>, <code>10</code><br>
                    • By Name: <code>john</code>, <code>smith</code><br>
                    • By Phone: <code>017</code>, <code>018</code><br>
                    • By Email: <code>@gmail.com</code>, <code>@example.com</code>
                </small>
            </div>
        </div>
    </div>

    <!-- Students List -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-user-graduate me-2"></i>Registered Students
                <?php if ($search): ?>
                    <small class="text-muted">(Search results for: "<?php echo htmlspecialchars($search); ?>")</small>
                <?php endif; ?>
            </h6>
        </div>
        <div class="card-body">
            <?php if ($students): ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Courses</th>
                                <th>Registered</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): 
                                $course_badge = $student['course_count'] > 0 
                                    ? '<span class="badge bg-success">' . $student['course_count'] . ' courses</span>'
                                    : '<span class="badge bg-secondary">No courses</span>';
                                
                                $status_badge = $student['course_count'] > 0 
                                    ? '<span class="badge bg-success">Active</span>'
                                    : '<span class="badge bg-warning">Inactive</span>';
                            ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo $student['id']; ?></strong>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['name']); ?></strong>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="text-decoration-none">
                                        <i class="fas fa-envelope me-1 text-primary"></i><?php echo htmlspecialchars($student['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($student['phone']): ?>
                                        <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>" class="text-decoration-none">
                                            <i class="fas fa-phone me-1 text-success"></i><?php echo htmlspecialchars($student['phone']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Not provided</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $course_badge; ?>
                                    <?php if ($student['course_count'] > 0): ?>
                                        <br>
                                        <small>
                                            <a href="student_courses.php?student_id=<?php echo $student['id']; ?>" class="text-decoration-none">
                                                View Courses
                                            </a>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($student['created_at'])); ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('g:i A', strtotime($student['created_at'])); ?>
                                    </small>
                                </td>
                                <td><?php echo $status_badge; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="student_details.php?id=<?php echo $student['id']; ?>" class="btn btn-info" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="btn btn-warning" title="Send Email">
                                            <i class="fas fa-envelope"></i>
                                        </a>
                                        <?php if ($student['phone']): ?>
                                        <a href="tel:<?php echo htmlspecialchars($student['phone']); ?>" class="btn btn-success" title="Call Student">
                                            <i class="fas fa-phone"></i>
                                        </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary" 
                                                onclick="showStudentInfo(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>', '<?php echo htmlspecialchars($student['email']); ?>', '<?php echo htmlspecialchars($student['phone'] ?? 'Not provided'); ?>')"
                                                title="Quick Info">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Export Options -->
                <div class="mt-4 border-top pt-3">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                Showing <?php echo count($students); ?> student(s)
                                <?php if ($search): ?>
                                    matching your search criteria
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="exportToCSV()">
                                    <i class="fas fa-download me-1"></i>Export CSV
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="printStudentList()">
                                    <i class="fas fa-print me-1"></i>Print List
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                    <h5>No students found</h5>
                    <p class="text-muted">
                        <?php if ($search): ?>
                            No students match your search criteria "<?php echo htmlspecialchars($search); ?>".
                        <?php else: ?>
                            No students have registered yet.
                        <?php endif; ?>
                    </p>
                    <?php if ($search): ?>
                        <a href="students.php" class="btn btn-primary">
                            <i class="fas fa-users me-1"></i>View All Students
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Student Info Modal -->
<div class="modal fade" id="studentInfoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">Student ID:</th>
                                <td id="modalStudentId"></td>
                            </tr>
                            <tr>
                                <th>Name:</th>
                                <td id="modalStudentName"></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td id="modalStudentEmail"></td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td id="modalStudentPhone"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="modalEmailLink" class="btn btn-primary">
                    <i class="fas fa-envelope me-1"></i>Send Email
                </a>
                <a href="#" id="modalCallLink" class="btn btn-success">
                    <i class="fas fa-phone me-1"></i>Call Student
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Show student info in modal
function showStudentInfo(id, name, email, phone) {
    document.getElementById('modalStudentId').textContent = '#' + id;
    document.getElementById('modalStudentName').textContent = name;
    document.getElementById('modalStudentEmail').textContent = email;
    document.getElementById('modalStudentPhone').textContent = phone;
    
    // Set email link
    document.getElementById('modalEmailLink').href = 'mailto:' + email;
    
    // Set call link if phone is provided
    if (phone !== 'Not provided') {
        document.getElementById('modalCallLink').href = 'tel:' + phone;
        document.getElementById('modalCallLink').style.display = 'inline-block';
    } else {
        document.getElementById('modalCallLink').style.display = 'none';
    }
    
    // Show modal
    var modal = new bootstrap.Modal(document.getElementById('studentInfoModal'));
    modal.show();
}

// Export to CSV function
function exportToCSV() {
    let csv = [];
    // Add headers
    csv.push(['Student ID', 'Name', 'Email', 'Phone', 'Courses', 'Registered Date']);
    
    // Add data
    <?php foreach ($students as $student): ?>
    csv.push([
        '<?php echo $student['id']; ?>',
        '<?php echo addslashes($student['name']); ?>',
        '<?php echo $student['email']; ?>',
        '<?php echo $student['phone'] ?? ''; ?>',
        '<?php echo $student['course_count']; ?>',
        '<?php echo date('Y-m-d', strtotime($student['created_at'])); ?>'
    ]);
    <?php endforeach; ?>
    
    // Convert to CSV string
    let csvContent = "data:text/csv;charset=utf-8,";
    csv.forEach(function(rowArray) {
        let row = rowArray.map(field => `"${field}"`).join(",");
        csvContent += row + "\r\n";
    });
    
    // Create download link
    let encodedUri = encodeURI(csvContent);
    let link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "students_<?php echo date('Y-m-d'); ?>.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Print student list
function printStudentList() {
    let printContent = `
        <html>
        <head>
            <title>Student List - <?php echo date('Y-m-d'); ?></title>
            <style>
                body { font-family: Arial, sans-serif; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f8f9fa; }
                .header { text-align: center; margin-bottom: 20px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h2>Student List</h2>
                <p>Generated on: <?php echo date('F j, Y g:i A'); ?></p>
                <?php if ($search): ?>
                <p>Search: "<?php echo htmlspecialchars($search); ?>"</p>
                <?php endif; ?>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Courses</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td>#<?php echo $student['id']; ?></td>
                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td><?php echo $student['phone'] ?? 'Not provided'; ?></td>
                        <td><?php echo $student['course_count']; ?> courses</td>
                        <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </body>
        </html>
    `;
    
    let printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
}

// Quick search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="search"]');
    
    // Focus on search input
    searchInput.focus();
    
    // Add keyboard shortcut
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'k') {
            e.preventDefault();
            searchInput.focus();
        }
    });
});
</script>
</body>
</html>