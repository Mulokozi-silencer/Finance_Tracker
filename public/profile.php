<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require '../src/config.php';

$user_id = $_SESSION['user_id'];
$message = "";

// Handle profile update
if (isset($_POST['update'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']); // optional

    if ($name && $email) {
        if ($password) {
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
            $stmt->execute([$name, $email, $password_hashed, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?");
            $stmt->execute([$name, $email, $user_id]);
        }
        $_SESSION['name'] = $name;
        $message = "Profile updated successfully!";
        header("Location: ../public/index.php"); // redirect to dashboard
        exit;
    } else {
        $message = "Name and Email cannot be empty!";
    }
}

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-screen flex items-center justify-center bg-cover bg-center <?php if ($theme === 'dark') echo 'dark'; ?>" 
      style="background-image: url('../img/moon(1).jpeg');">

<div class="bg-white p-8 rounded-lg shadow w-full max-w-md">
    <h1 class="text-2xl font-bold mb-6 text-center">Update Profile</h1>

    <?php if ($message): ?>
        <p class="mb-4 text-green-600 text-center"><?php echo $message; ?></p>
    <?php endif; ?>

    <form method="POST" class="space-y-4" >
        <div>
            <label class="block text-gray-700 mb-1">Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>"
                   class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black placeholder-gray-700 focus:ring-2 focus:ring-indigo-400">
        </div>
        <div>
            <label class="block text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>"
                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-gray-700 mb-1">New Password</label>
            <input type="password" name="password" placeholder="Leave blank to keep current password"
                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="flex items-center justify-between mt-6">
      <!-- Back button (previous page) -->
      <button type="button" onclick="history.back()" 
              class="px-4 py-2 text-black rounded-lg">
        Back
      </button>

      <!-- Home link -->
      <a href="../public/index.php" 
         class="px-4 py-2 text-black">
        Home
      </a>
    </div>
    
        <button type="submit" name="update"
                class="w-full py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
            Update Profile
        </button>
    </form>
</div>

</body>
</html>
