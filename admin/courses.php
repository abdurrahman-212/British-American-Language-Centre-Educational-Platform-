<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Add New Course with Image
if ($_POST && isset($_POST['add_course'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $duration = trim($_POST['duration']);
    $fee = $_POST['fee'] ?: 0;
    $image_path = null;
    
    // Handle image upload
    if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/courses/';
        
        // Create directory if not exists
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'course_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // Allowed file types
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['course_image']['tmp_name'], $file_path)) {
                $image_path = 'assets/images/courses/' . $file_name;
            }
        }
    }
    
    try {
        $sql = "INSERT INTO courses (title, description, duration, fee, image) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $description, $duration, $fee, $image_path]);
        $success = "Course added successfully!";
        
        // Refresh the page to show new course
        header('Location: courses.php?success=1');
        exit;
        
    } catch (PDOException $e) {
        $error = "Error adding course: " . $e->getMessage();
    }
}

// Delete Course
if (isset($_GET['delete'])) {
    $course_id = intval($_GET['delete']);
    
    try {
        // First check if there are enrollments for this course
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = ?");
        $stmt->execute([$course_id]);
        $enrollment_count = $stmt->fetchColumn();
        
        if ($enrollment_count > 0) {
            $error = "Cannot delete course. There are enrollments associated with this course.";
        } else {
            // Get course image path before deleting
            $stmt = $pdo->prepare("SELECT image FROM courses WHERE id = ?");
            $stmt->execute([$course_id]);
            $course = $stmt->fetch();
            
            // Delete course
            $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$course_id]);
            
            // Delete course image file if exists
            if ($course['image'] && file_exists('../' . $course['image'])) {
                unlink('../' . $course['image']);
            }
            
            $success = "Course deleted successfully!";
            header('Location: courses.php?success=2');
            exit;
        }
    } catch (PDOException $e) {
        $error = "Error deleting course: " . $e->getMessage();
    }
}

// Fetch all courses
$stmt = $pdo->query("SELECT * FROM courses ORDER BY created_at DESC");
$courses = $stmt->fetchAll();

// Count statistics
$total_courses = count($courses);
$active_courses = 0;
$inactive_courses = 0;

foreach ($courses as $course) {
    if ($course['status'] == 'active') {
        $active_courses++;
    } else {
        $inactive_courses++;
    }
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Course Management</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                <i class="fas fa-plus me-1"></i>Add New Course
            </button>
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
                                Total Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_courses; ?></div>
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
                                Active Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $active_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                Inactive Courses</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $inactive_courses; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-pause-circle fa-2x text-gray-300"></i>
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
                                With Images</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php
                                $with_images = 0;
                                foreach ($courses as $course) {
                                    if ($course['image']) $with_images++;
                                }
                                echo $with_images;
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-image fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if (isset($_GET['success'])): ?>
        <?php if ($_GET['success'] == 1): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Course added successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['success'] == 2): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Course deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-bolt me-2"></i>Quick Actions
            </h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                        <i class="fas fa-plus me-1"></i>Add Course
                    </button>
                </div>
                <div class="col-md-3">
                    <a href="classes.php" class="btn btn-success w-100">
                        <i class="fas fa-chalkboard-teacher me-1"></i>Manage Classes
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="enrollments.php" class="btn btn-info w-100">
                        <i class="fas fa-users me-1"></i>View Enrollments
                    </a>
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-warning w-100" onclick="exportCourses()">
                        <i class="fas fa-download me-1"></i>Export Courses
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses List -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list me-2"></i>All Courses (<?php echo $total_courses; ?>)
            </h6>
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                    <i class="fas fa-plus me-1"></i>Add New
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
                    <i class="fas fa-redo me-1"></i>Refresh
                </button>
            </div>
        </div>
        <div class="card-body">
            <?php if ($courses): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Duration</th>
                                <th>Fee</th>
                                <th>Created</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): 
                                $status_badge = $course['status'] == 'active' 
                                    ? '<span class="badge bg-success">Active</span>' 
                                    : '<span class="badge bg-secondary">Inactive</span>';
                            ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo $course['id']; ?></strong>
                                </td>
                                <td>
                                    <?php if ($course['image']): ?>
                                        <img src="../<?php echo $course['image']; ?>" 
                                             alt="Course Image" 
                                             style="width: 60px; height: 45px; object-fit: cover;" 
                                             class="border rounded"
                                             data-bs-toggle="tooltip" 
                                             data-bs-title="<?php echo htmlspecialchars($course['title']); ?>">
                                    <?php else: ?>
                                        <div class="text-center text-muted" 
                                             style="width: 60px; height: 45px; background: #f8f9fa; display: flex; align-items: center; justify-content: center;"
                                             data-bs-toggle="tooltip" 
                                             data-bs-title="No image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($course['title']); ?></strong>
                                </td>
                                <td>
                                    <div class="course-description">
                                        <?php 
                                        $description = htmlspecialchars($course['description']);
                                        if (strlen($description) > 80) {
                                            echo '<span class="short-desc">' . substr($description, 0, 80) . '...</span>';
                                            echo '<span class="full-desc d-none">' . $description . '</span>';
                                            echo '<br><small><a href="javascript:void(0)" class="toggle-desc" data-bs-toggle="tooltip" data-bs-title="Show more">Read more</a></small>';
                                        } else {
                                            echo $description;
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($course['duration']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($course['duration']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($course['fee'] > 0): ?>
                                        <span class="fw-bold text-success">৳<?php echo number_format($course['fee'], 2); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Free</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($course['created_at'])); ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('g:i A', strtotime($course['created_at'])); ?>
                                    </small>
                                </td>
                                <td><?php echo $status_badge; ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit_course.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-warning" 
                                           data-bs-toggle="tooltip" 
                                           data-bs-title="Edit Course">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="courses.php?delete=<?php echo $course['id']; ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this course?\n\nCourse: <?php echo addslashes($course['title']); ?>\nThis action cannot be undone!')"
                                           data-bs-toggle="tooltip" 
                                           data-bs-title="Delete Course">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="../courses.php" 
                                           target="_blank" 
                                           class="btn btn-info"
                                           data-bs-toggle="tooltip" 
                                           data-bs-title="View on Website">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-book fa-4x text-muted mb-4"></i>
                    <h3 class="text-muted">No Courses Found</h3>
                    <p class="text-muted mb-4">Get started by adding your first course to the system.</p>
                    <button type="button" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                        <i class="fas fa-plus me-2"></i>Add Your First Course
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addCourseModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>Add New Course
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data" id="addCourseForm">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="title" class="form-label">Course Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" required 
                                   placeholder="e.g., IELTS Preparation Course">
                            <div class="form-text">Enter a clear and descriptive course title</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="duration" class="form-label">Duration</label>
                            <input type="text" class="form-control" id="duration" name="duration" 
                                   placeholder="e.g., 3 months, 6 weeks, 40 hours">
                            <div class="form-text">Course duration or timeline</div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="fee" class="form-label">Course Fee (৳)</label>
                            <input type="number" class="form-control" id="fee" name="fee" 
                                   step="0.01" min="0" placeholder="0.00">
                            <div class="form-text">Set 0 for free courses</div>
                        </div>
                        
                        <div class="col-12">
                            <label for="course_image" class="form-label">Course Image</label>
                            <input type="file" class="form-control" id="course_image" name="course_image" accept="image/*">
                            <div class="form-text">
                                Recommended size: 400x300 pixels. Supported formats: JPG, PNG, GIF. Max size: 2MB
                            </div>
                            <div class="mt-2" id="imagePreview"></div>
                        </div>
                        
                        <div class="col-12">
                            <label for="description" class="form-label">Course Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="5" required 
                                      placeholder="Describe the course content, objectives, and what students will learn..."></textarea>
                            <div class="form-text">
                                Provide detailed information about the course. Minimum 50 characters.
                            </div>
                            <div class="mt-1">
                                <small class="text-muted">
                                    <span id="charCount">0</span> characters
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                        <button type="submit" name="add_course" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Add Course
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Toggle description text
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('toggle-desc')) {
        e.preventDefault();
        var descContainer = e.target.closest('.course-description');
        var shortDesc = descContainer.querySelector('.short-desc');
        var fullDesc = descContainer.querySelector('.full-desc');
        var link = e.target;
        
        if (shortDesc.classList.contains('d-none')) {
            shortDesc.classList.remove('d-none');
            fullDesc.classList.add('d-none');
            link.textContent = 'Read more';
            link.setAttribute('data-bs-title', 'Show more');
        } else {
            shortDesc.classList.add('d-none');
            fullDesc.classList.remove('d-none');
            link.textContent = 'Show less';
            link.setAttribute('data-bs-title', 'Show less');
        }
        
        // Update tooltip
        var tooltip = bootstrap.Tooltip.getInstance(link);
        if (tooltip) {
            tooltip.hide();
            tooltip.dispose();
            new bootstrap.Tooltip(link);
        }
    }
});

// Character count for description
const descriptionTextarea = document.getElementById('description');
const charCount = document.getElementById('charCount');

if (descriptionTextarea && charCount) {
    descriptionTextarea.addEventListener('input', function() {
        charCount.textContent = this.value.length;
        
        if (this.value.length < 50) {
            charCount.classList.add('text-danger');
            charCount.classList.remove('text-success');
        } else {
            charCount.classList.remove('text-danger');
            charCount.classList.add('text-success');
        }
    });
}

// Image preview
const courseImageInput = document.getElementById('course_image');
const imagePreview = document.getElementById('imagePreview');

if (courseImageInput && imagePreview) {
    courseImageInput.addEventListener('change', function() {
        imagePreview.innerHTML = '';
        
        if (this.files && this.files[0]) {
            const file = this.files[0];
            
            // Check file size (2MB max)
            if (file.size > 2 * 1024 * 1024) {
                alert('File size must be less than 2MB');
                this.value = '';
                return;
            }
            
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.style.maxWidth = '200px';
                img.style.maxHeight = '150px';
                img.className = 'img-thumbnail mt-2';
                imagePreview.appendChild(img);
            }
            
            reader.readAsDataURL(file);
        }
    });
}

// Export courses to CSV
function exportCourses() {
    let csv = [];
    // Add headers
    csv.push(['Course ID', 'Title', 'Description', 'Duration', 'Fee', 'Status', 'Created Date']);
    
    // Add data
    <?php foreach ($courses as $course): ?>
    csv.push([
        '<?php echo $course['id']; ?>',
        '<?php echo addslashes($course['title']); ?>',
        '<?php echo addslashes($course['description']); ?>',
        '<?php echo $course['duration'] ?? 'N/A'; ?>',
        '<?php echo $course['fee']; ?>',
        '<?php echo $course['status']; ?>',
        '<?php echo date('Y-m-d', strtotime($course['created_at'])); ?>'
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
    link.setAttribute("download", "courses_<?php echo date('Y-m-d'); ?>.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Form validation
document.getElementById('addCourseForm')?.addEventListener('submit', function(e) {
    const title = document.getElementById('title').value.trim();
    const description = document.getElementById('description').value.trim();
    
    if (title.length < 3) {
        e.preventDefault();
        alert('Course title must be at least 3 characters long');
        document.getElementById('title').focus();
        return;
    }
    
    if (description.length < 50) {
        e.preventDefault();
        alert('Course description must be at least 50 characters long');
        document.getElementById('description').focus();
        return;
    }
});

// Auto-focus on modal show
document.getElementById('addCourseModal')?.addEventListener('shown.bs.modal', function() {
    document.getElementById('title').focus();
});
</script>
</body>
</html>