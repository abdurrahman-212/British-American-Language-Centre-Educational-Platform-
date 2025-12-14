<?php
// ডাটাবেজ কানেকশন
$host = 'localhost';
$dbname = 'british_american';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // অ্যাডমিন টেবিল ডিলিট করুন (যদি থাকে)
    $pdo->exec("DROP TABLE IF EXISTS admins");
    
    // নতুন অ্যাডমিন টেবিল তৈরি করুন
    $pdo->exec("CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // সহজ পাসওয়ার্ড দিয়ে অ্যাডমিন যোগ করুন
    $admin_username = 'admin';
    $admin_password = 'admin123'; // Plain text password
    
    // পাসওয়ার্ড হ্যাশ করুন
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    // অ্যাডমিন ইউজার ইনসার্ট করুন
    $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute([$admin_username, $hashed_password]);
    
    echo "✅ Admin user created successfully!<br>";
    echo "Username: <strong>admin</strong><br>";
    echo "Password: <strong>admin123</strong><br>";
    echo "<br><a href='admin/login.php'>Go to Admin Login</a>";
    
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>