<?php
session_start();

// সব টিচার সেশন ডেস্ট্রয় করুন
unset($_SESSION['teacher_logged_in']);
unset($_SESSION['teacher_id']);
unset($_SESSION['teacher_name']);
unset($_SESSION['teacher_email']);
unset($_SESSION['teacher_login_id']);

// সেশন সম্পূর্ণ ডেস্ট্রয় করুন
session_destroy();

// লগইন পেজে রিডাইরেক্ট করুন
header('Location: login.php');
exit;
?>