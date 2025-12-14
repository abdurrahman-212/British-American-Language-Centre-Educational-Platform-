<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Add New Class
if ($_POST && isset($_POST['add_class'])) {
    $course_id = intval($_POST['course_id']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $video_url = trim($_POST['video_url']);
    $materials = trim($_POST['materials']);
    $class_date = $_POST['class_date'];
    $class_time = $_POST['class_time'];
    
    try {
        $sql = "INSERT INTO classes (course_id, title, description, video_url, materials, class_date, class_time) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$course_id, $title, $description, $video_url, $materials, $class_date, $class_time]);
        $success = "Class added successfully!";
    } catch (PDOException $e) {
        $error = "Error adding class: " . $e->getMessage();
    }
}

// Fetch all classes with course names
$stmt = $pdo->query("
    SELECT cl.*, c.title as course_name 
    FROM classes cl 
    JOIN courses c ON cl.course_id = c.id 
    ORDER BY cl.class_date DESC, cl.class_time DESC
");
$classes = $stmt->fetchAll();

// Fetch courses for dropdown
$courses_stmt = $pdo->query("SELECT id, title FROM courses WHERE status = 'active'");
$courses = $courses_stmt->fetchAll();
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Class Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClassModal">
            <i class="fas fa-plus me-1"></i>Add New Class
        </button>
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

    <!-- Classes List -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chalkboard-teacher me-2"></i>All Classes
            </h6>
        </div>
        <div class="card-body">
            <?php if ($classes): ?>
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Course</th>
                                <th>Class Title</th>
                                <th>Date & Time</th>
                                <th>Materials</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $class): ?>
                            <tr>
                                <td><?php echo $class['id']; ?></td>
                                <td><?php echo htmlspecialchars($class['course_name']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($class['title']); ?></strong>
                                    <?php if ($class['description']): ?>
                                        <br><small class="text-muted"><?php echo substr($class['description'], 0, 50); ?>...</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($class['class_date'])); ?><br>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($class['class_time'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($class['video_url']): ?>
                                        <span class="badge bg-success me-1">Video</span>
                                    <?php endif; ?>
                                    <?php if ($class['materials']): ?>
                                        <span class="badge bg-info">Materials</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit_class.php?id=<?php echo $class['id']; ?>" class="btn btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="class_attendance.php?class_id=<?php echo $class['id']; ?>" class="btn btn-info">
                                            <i class="fas fa-users"></i>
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
                    <i class="fas fa-chalkboard-teacher fa-3x text-muted mb-3"></i>
                    <h5>No classes found</h5>
                    <p class="text-muted">Add your first class to get started.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add Class Modal -->
<div class="modal fade" id="addClassModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="course_id" class="form-label">Course *</label>
                            <select class="form-select" id="course_id" name="course_id" required>
                                <option value="">Select Course</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="title" class="form-label">Class Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="col-md-6">
                            <label for="class_date" class="form-label">Class Date *</label>
                            <input type="date" class="form-control" id="class_date" name="class_date" required>
                        </div>
                        <div class="col-md-6">
                            <label for="class_time" class="form-label">Class Time *</label>
                            <input type="time" class="form-control" id="class_time" name="class_time" required>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label for="video_url" class="form-label">Video URL</label>
                            <input type="url" class="form-control" id="video_url" name="video_url" placeholder="https://youtube.com/...">
                        </div>
                        <div class="col-12">
                            <label for="materials" class="form-label">Study Materials</label>
                            <textarea class="form-control" id="materials" name="materials" rows="3" placeholder="PDF links, notes, etc..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_class" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Add Class
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>