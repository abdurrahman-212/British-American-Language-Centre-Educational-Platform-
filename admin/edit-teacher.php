<?php
include 'includes/header.php';
include 'includes/sidebar.php';

// Check if teacher ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: teachers.php');
    exit;
}

$teacher_id = intval($_GET['id']);
$success = $error = '';

// Fetch teacher data
try {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
    
    if (!$teacher) {
        header('Location: teachers.php');
        exit;
    }
} catch (PDOException $e) {
    $error = "Error fetching teacher data: " . $e->getMessage();
}

// Update teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_teacher'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $qualifications = trim($_POST['qualifications']);
    $status = $_POST['status'];

    if (empty($name)) {
        $error = "Teacher name is required!";
    } else {
        try {
            $sql = "UPDATE teachers SET name = ?, email = ?, phone = ?, qualifications = ?, status = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $email, $phone, $qualifications, $status, $teacher_id]);
            
            $success = "Teacher updated successfully!";
            
            // Refresh teacher data
            $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
            $stmt->execute([$teacher_id]);
            $teacher = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = "Error updating teacher: " . $e->getMessage();
        }
    }
}
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Edit Teacher</h1>
        <a href="teachers.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Teachers
        </a>
    </div>

    <!-- Messages -->
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Edit Teacher Information
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" required 
                                   value="<?php echo htmlspecialchars($teacher['name']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($teacher['email']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($teacher['phone']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Qualifications</label>
                            <textarea name="qualifications" class="form-control" rows="4"><?php echo htmlspecialchars($teacher['qualifications']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="active" <?php echo $teacher['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $teacher['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Login ID:</strong> <?php echo htmlspecialchars($teacher['login_id']); ?><br>
                            <strong>Teacher ID:</strong> #<?php echo $teacher['id']; ?>
                        </div>
                        
                        <button type="submit" name="update_teacher" class="btn btn-warning">
                            <i class="fas fa-save me-2"></i>Update Teacher
                        </button>
                        <a href="teachers.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cogs me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="?reset_password=<?php echo $teacher['id']; ?>" 
                           class="btn btn-outline-secondary" 
                           onclick="return confirm('Reset password to default (teacher123)?')">
                            <i class="fas fa-key me-2"></i>Reset Password
                        </a>
                        <a href="teacher-details.php?id=<?php echo $teacher['id']; ?>" 
                           class="btn btn-outline-info">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>