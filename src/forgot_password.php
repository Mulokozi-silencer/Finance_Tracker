<?php
session_start();
require '../src/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    
    if ($email) {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            if (function_exists('random_bytes')) {
    $token = bin2hex(random_bytes(32));
} elseif (function_exists('openssl_random_pseudo_bytes')) {
    $token = bin2hex(openssl_random_pseudo_bytes(32));
} else {
    // fallback for older PHP versions
    $token = bin2hex(substr(str_shuffle(md5(microtime())), 0, 32));
}

            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store token
            $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expires]);

            // Send email
            $resetLink = "http://yourdomain.com/public/reset_password.php?token=$token";
            $subject = "Reset Your Password";
            $body = "Click the link to reset your password: $resetLink \nThis link expires in 1 hour.";

            // Use mail() or PHPMailer
           $headers = "From: no-reply@yourdomain.com\r\n" .
           "Reply-To: no-reply@yourdomain.com\r\n" .
           "Content-Type: text/html; charset=UTF-8\r\n";

mail($to, $subject, $message, $headers);

            $message = "Password reset link has been sent to your email.";
        } else {
            $message = "If this email exists, a reset link has been sent.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
<div class="bg-white p-6 rounded-lg shadow w-full max-w-md">
    <h1 class="text-2xl font-bold mb-4">Forgot Password</h1>
    <?php if($message) echo "<p class='mb-4 text-green-600'>$message</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Your email" required class="w-full p-2 border rounded mb-4">
        <button type="submit" class="w-full bg-indigo-600 text-white p-2 rounded hover:bg-indigo-700">Send Reset Link</button>
    </form>
</div>
</body>
</html>
