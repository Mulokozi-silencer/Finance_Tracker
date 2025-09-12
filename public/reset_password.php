<?php
session_start();
require '../src/config.php';

$token = $_GET['token'] ?? '';
$message = '';

if (!$token) {
    die("Invalid token.");
}

// Check token validity
$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token=? AND expires_at > NOW()");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    die("Token invalid or expired.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($password && $password === $confirm) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Update user password
        $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->execute([$hashed, $reset['user_id']]);

        // Delete the token
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE id=?");
        $stmt->execute([$reset['id']]);

        $message = "Password has been reset successfully. <a href='../public/login.php'>Login</a>";
    } else {
        $message = "Passwords do not match.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
<div class="bg-white p-6 rounded-lg shadow w-full max-w-md">
    <h1 class="text-2xl font-bold mb-4">Reset Password</h1>
    <?php if($message) echo "<p class='mb-4 text-red-600'>$message</p>"; ?>
    <form method="POST">
        <input type="password" name="password" placeholder="New Password" required class="w-full p-2 border rounded mb-4">
        <input type="password" name="confirm_password" placeholder="Confirm Password" required class="w-full p-2 border rounded mb-4">
        <button type="submit" class="w-full bg-green-600 text-white p-2 rounded hover:bg-green-700">Reset Password</button>
    </form>
</div>
</body>
</html>
