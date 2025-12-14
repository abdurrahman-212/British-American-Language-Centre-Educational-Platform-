<?php
include 'includes/config.php';

// সব স্টুডেন্ট সেশন ডেস্ট্রয় করুন
unset($_SESSION['student_logged_in']);
unset($_SESSION['student_id']);
unset($_SESSION['student_name']);
unset($_SESSION['student_email']);

// সাফল্য মেসেজ সেট করুন
$_SESSION['success'] = "You have been successfully logged out.";

// লগইন পেজে রিডাইরেক্ট করুন
header('Location: student-login.php');
exit;
?>