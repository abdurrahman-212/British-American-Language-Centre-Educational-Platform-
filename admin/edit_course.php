<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// কোর্স আইডি চেক করুন
if (!isset($_GET['id'])) {
    header('Location: courses.php');
    exit;
}

$course_id = intval($_GET['id']);

// কোর্স ডাটা লোড করুন
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit;
}

// কোর্স আপডেট করুন
if ($_POST && isset($_POST['update_course'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $duration = trim($_POST['duration']);
    $fee = $_POST['fee'] ?: 0;
    $status = $_POST['status'];
    
    // ইমেজ আপলোড হ্যান্ডেলিং
    $image_path = $course['image']; // পুরানো ইমেজ রাখুন
    
    if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/courses/';
        
        // ডিরেক্টরি তৈরি করুন যদি না থাকে
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'course_' . $course_id . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // অনুমোদিত ফাইল টাইপ
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['course_image']['tmp_name'], $file_path)) {
                $image_path = 'assets/images/courses/' . $file_name;
                
                // পুরানো ইমেজ ডিলিট করুন
                if ($course['image'] && file_exists('../' . $course['image'])) {
                    unlink('../' . $course['image']);
                }
            }
        }
    }
    
    try {
        $sql = "UPDATE courses SET title = ?, description = ?, duration = ?, fee = ?, status = ?, image = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $description, $duration, $fee, $status, $image_path, $course_id]);
        $success = "Course updated successfully!";
        
        // রিফ্রেশ কোর্স ডাটা
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error = "Error updating course: " . $e->getMessage();
    }
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Edit Course</h1>
        <a href="courses.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back to Courses
        </a>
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

    <!-- Edit Course Form -->
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-edit me-2"></i>Edit Course: <?php echo htmlspecialchars($course['title']); ?>
            </h6>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Course Title *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($course['title']); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="duration" class="form-label">Duration</label>
                        <input type="text" class="form-control" id="duration" name="duration" 
                               value="<?php echo htmlspecialchars($course['duration']); ?>" placeholder="e.g., 3 months">
                    </div>
                    <div class="col-md-3">
                        <label for="fee" class="form-label">Course Fee (৳)</label>
                        <input type="number" class="form-control" id="fee" name="fee" 
                               value="<?php echo $course['fee']; ?>" step="0.01" min="0">
                    </div>
                    
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo $course['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $course['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="course_image" class="form-label">Course Image</label>
                        <input type="file" class="form-control" id="course_image" name="course_image" accept="image/*">
                        <small class="text-muted">Leave empty to keep current image</small>
                        <?php if ($course['image']): ?>
                            <div class="mt-2">
                                <small>Current Image:</small><br>
                                <img src="../<?php echo $course['image']; ?>" alt="Course Image" style="max-width: 200px; max-height: 150px;" class="mt-1 border rounded">
                                <br>
                                <small class="text-muted"><?php echo $course['image']; ?></small>
                            </div>
                        <?php else: ?>
                            <div class="mt-2">
                                <small class="text-muted">No image uploaded</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-12">
                        <label for="description" class="form-label">Course Description *</label>
                        <textarea class="form-control" id="description" name="description" rows="6" required><?php echo htmlspecialchars($course['description']); ?></textarea>
                    </div>
                    
                    <div class="col-12">
                        <button type="submit" name="update_course" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Course
                        </button>
                        <a href="courses.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>