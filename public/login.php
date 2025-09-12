<?php
session_start();
require_once '../src/config.php'; // $pdo is defined here

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];

                header("Location: ../public/index.php");
                exit;
            } else {
                $message = "Incorrect password!";
            }
        } else {
            $message = "Email not found!";
        }
    } else {
        $message = "Please fill in all fields!";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Finance Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="h-screen flex items-center justify-center bg-cover bg-center <?php if ($theme === 'dark') echo 'dark'; ?>" 
      style="background-image: url('../img/moon.jpeg');">
<div class="bg-white backdrop-blur-md rounded-xl shadow-2xl overflow-hidden w-full max-w-md">
    <div class="p-8">
        <div class="flex justify-center mb-4">
            <h1 class="text-3xl font-bold text-indigo-600">Finance Tracker</h1>
        </div>

        <?php if($message): ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 rounded"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-6">
                <label class="block text-gray-700 mb-2" for="email">Email</label>
                <input type="email" name="email" id="email" required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="your@email.com">
            </div>
            <div class="mb-6">
                <label class="block text-gray-700 mb-2" for="password">Password</label>
                <input type="password" name="password" id="password" required
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="••••••••">
            </div>
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                    <label for="remember" class="ml-2 text-gray-700">Remember me</label>
                </div>
                <a href="../src/forgot_password.php" class="text-sm text-indigo-600 hover:underline">Forgot password?</a>
            </div>
            <button type="submit" class="w-full py-3 px-4 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                Sign In
            </button>
        </form>
        <div class="mt-6 text-center">
            <p class="text-gray-600">Don't have an account? <a href="register.php" class="text-indigo-600 hover:underline">Sign up</a></p>
        </div>
    </div>
    <div class="bg-gray-50 px-8 py-6 text-center">
        <p class="text-gray-600 text-sm">By signing in, you agree to our <a href="#" class="text-indigo-600 hover:underline">Terms</a> and <a href="#" class="text-indigo-600 hover:underline">Privacy Policy</a>.</p>
    </div>
</div>

<script>
    feather.replace();
</script>
</body>
</html>
