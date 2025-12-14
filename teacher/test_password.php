<?php
// test_password.php
$password = 'arafat123';
$hash_from_db = '$2y$10$6V9c8zRbZQbLxYhN2mKvPeOVj5wW7aSdF8gHjJqLnMeRtUvXyZAbC';

echo "Password: " . $password . "<br>";
echo "Hash from DB: " . $hash_from_db . "<br>";

if (password_verify($password, $hash_from_db)) {
    echo "✅ Password verification: SUCCESS!";
} else {
    echo "❌ Password verification: FAILED!";
}

// নতুন hash generate করুন
echo "<br><br>New hash for 'arafat123':<br>";
echo password_hash('arafat123', PASSWORD_DEFAULT);
?>