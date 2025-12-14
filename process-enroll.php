<?php
include 'includes/config.php';

// স্টুডেন্ট লগইন চেক
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    $_SESSION['error'] = "Please login first to enroll in a course.";
    header('Location: student-login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ফর্ম ডাটা সংগ্রহ করুন
    $student_id = intval($_POST['student_id']);
    $course_id = intval($_POST['course_id']);
    $message = trim($_POST['message']);
    
    // ভ্যালিডেশন
    $errors = [];
    
    if ($course_id === 0) {
        $errors[] = "Please select a course.";
    }
    
    // চেক করুন স্টুডেন্ট ইতিমধ্যে এই কোর্সে এনরোল করা কিনা
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? AND admin_approved = FALSE");
    $stmt->execute([$student_id, $course_id]);
    $existing_enrollment = $stmt->fetch();
    
    if ($existing_enrollment) {
        $errors[] = "You already have a pending enrollment request for this course.";
    }
    
    // যদি কোন error না থাকে
    if (empty($errors)) {
        try {
            // student_courses টেবিলে এনরোলমেন্ট সেভ করুন (pending status সহ)
            $sql = "INSERT INTO student_courses (student_id, course_id, enrolled_at, status) VALUES (?, ?, NOW(), 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$student_id, $course_id]);
            
            // enrollments টেবিলেও সেভ করুন (অ্যাডমিনের জন্য)
            $student_stmt = $pdo->prepare("SELECT name, email, phone FROM students WHERE id = ?");
            $student_stmt->execute([$student_id]);
            $student = $student_stmt->fetch();
            
            $course_stmt = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
            $course_stmt->execute([$course_id]);
            $course = $course_stmt->fetch();
            
            // Check if student_id column exists in enrollments table
            $check_column = $pdo->query("SHOW COLUMNS FROM enrollments LIKE 'student_id'")->fetch();
            
            if ($check_column) {
                $enroll_sql = "INSERT INTO enrollments (student_id, student_name, phone, email, course_id, message, admin_approved) VALUES (?, ?, ?, ?, ?, ?, FALSE)";
                $enroll_stmt = $pdo->prepare($enroll_sql);
                $enroll_stmt->execute([
                    $student_id,
                    $student['name'], 
                    $student['phone'] ?? '', 
                    $student['email'], 
                    $course_id, 
                    $message
                ]);
            } else {
                // If student_id column doesn't exist, use the old query
                $enroll_sql = "INSERT INTO enrollments (student_name, phone, email, course_id, message, admin_approved) VALUES (?, ?, ?, ?, ?, FALSE)";
                $enroll_stmt = $pdo->prepare($enroll_sql);
                $enroll_stmt->execute([
                    $student['name'], 
                    $student['phone'] ?? '', 
                    $student['email'], 
                    $course_id, 
                    $message
                ]);
            }
            
            // সাফল্য মেসেজ
            $_SESSION['success'] = "Enrollment request submitted successfully! Waiting for admin approval.";
            
            // ড্যাশবোর্ডে রিডাইরেক্ট করুন
            header('Location: student-dashboard.php');
            exit;
            
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            header('Location: enroll.php?course_id=' . $course_id);
            exit;
        }
    } else {
        // error গুলো সেশন এ স্টোর করুন
        $_SESSION['error'] = implode("<br>", $errors);
        header('Location: enroll.php?course_id=' . $course_id);
        exit;
    }
} else {
    // সরাসরি এক্সেস করলে হোমপেজ এ রিডাইরেক্ট করুন
    header('Location: index.php');
    exit;
}
?>