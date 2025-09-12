<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if(!isset($_SESSION['user_id'])) header("Location: login.php");

require '../src/config.php';

$user_id = $_SESSION['user_id'];
$message = "";
$updated = false; // ✅ define $updated before using

// Fetch current user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Assign current values safely
$name = isset($user['name']) ? $user['name'] : "";
$email = isset($user['email']) ? $user['email'] : "";
$currency = isset($user['currency']) ? $user['currency'] : "USD";
$theme = isset($user['theme']) ? $user['theme'] : "light";
$profile_pic = isset($user['profile_pic']) ? $user['profile_pic'] : "default.png";

// Folder for profile pictures
$upload_dir = "../uploads/profile_pics/";
if(!file_exists($upload_dir)) mkdir($upload_dir, 0755, true);

// Handle form submission
if(isset($_POST['update_settings'])){

    // ✅ Update name and email
    $new_name  = isset($_POST['name']) ? trim($_POST['name']) : $name;
    $new_email = isset($_POST['email']) ? trim($_POST['email']) : $email;

    if($new_name !== $name || $new_email !== $email){
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?");
        $stmt->execute([$new_name, $new_email, $user_id]);
        $name = $new_name;
        $email = $new_email;
        $message .= "Profile info updated! ";
        $updated = true;
    }

    // Password change
    if(!empty($_POST['current_password']) && !empty($_POST['new_password'])){
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch();
        if(password_verify($_POST['current_password'], $current_user['password'])){
            $newHash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->execute([$newHash, $user_id]);
            $message .= "Password updated successfully! ";
            $updated = true;
        } else {
            $message .= "Current password incorrect! ";
        }
    }

    // Profile picture upload
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0){
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $new_name = "user_".$user_id.".".$ext;
        $target = $upload_dir.$new_name;
        if(move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target)){
            $stmt = $pdo->prepare("UPDATE users SET profile_pic=? WHERE id=?");
            $stmt->execute([$new_name, $user_id]);
            $profile_pic = $new_name;
            $message .= "Profile picture updated! ";
            $updated = true;
        } else {
            $message .= "Failed to upload picture! ";
        }
    }

    // Update currency & theme
    $new_currency = isset($_POST['currency']) ? $_POST['currency'] : $currency;
    $new_theme = isset($_POST['theme']) ? $_POST['theme'] : $theme;
    if($new_currency != $currency || $new_theme != $theme){
        $stmt = $pdo->prepare("UPDATE users SET currency=?, theme=? WHERE id=?");
        $stmt->execute([$new_currency, $new_theme, $user_id]);
        $currency = $new_currency;
        $theme = $new_theme;
        $message .= "Settings saved! ";
        $updated = true;
    }

    // Redirect if updated
    if($updated){
        $_SESSION['message'] = $message;
        echo "<pre>DEBUG: Redirecting... Message: $message</pre>";
        header("Location: ../public/index.php");
        exit;
    } else {
        $message = "No changes made.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Settings - Finance Tracker</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-screen flex items-center justify-center bg-cover bg-center" 
      style="background-image: url('../img/moon(1).jpeg');">

<div class="bg-white/30 backdrop-blur-md p-8 rounded-xl shadow-lg w-full max-w-lg <?php if ($theme === 'dark') echo 'dark'; ?></div>">
    <h2 class="text-2xl font-semibold mb-6 text-center text-white">User Settings</h2>

    <?php if($message): ?>
    <p class="mb-4 text-green-600"><?= $message ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <!-- Profile Picture -->
        <div class="mb-4 text-center">
            <img src="<?= $profile_pic ? "../uploads/profile_pics/".$profile_pic : '../img/default.png' ?>" 
                 alt="Profile" class="w-24 h-24 rounded-full mx-auto mb-2 border border-white">
            <input type="file" name="profile_pic" accept="image/*" class="w-full text-black">
        </div>

        <!-- Name & Email -->
        <div class="mb-4">
            <label class="block text-white">Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" 
                   class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
        </div>
        <div class="mb-4">
            <label class="block text-white">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" 
                   class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
        </div>

        <!-- Currency & Theme -->
        <div class="mb-4">
            <label class="block text-white">Currency</label>
            <select name="currency" class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
                <option value="USD" <?= $currency=="USD"?"selected":"" ?>>USD</option>
                <option value="TZS" <?= $currency=="TZS"?"selected":"" ?>>TZS</option>
                <option value="EUR" <?= $currency=="EUR"?"selected":"" ?>>EUR</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="block text-white">Theme</label>
            <select name="theme" class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
                <option value="light" <?= $theme=="light"?"selected":"" ?>>Light</option>
                <option value="dark" <?= $theme=="dark"?"selected":"" ?>>Dark</option>
            </select>
        </div>

        <!-- Password Change -->
        <div class="mb-4">
            <label class="block text-white">Current Password</label>
            <input type="password" name="current_password" 
                   class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
        </div>
        <div class="mb-4">
            <label class="block text-white">New Password</label>
            <input type="password" name="new_password" 
                   class="w-full px-3 py-2 border rounded-lg bg-white/40 backdrop-blur-sm text-black">
        </div>

        <!-- Buttons -->
        <div class="flex justify-between items-center mb-4">
            <button type="button" onclick="history.back()" class="px-4 py-2 text-black rounded-lg bg-gray-200">Back</button>
            <a href="../public/index.php" class="px-4 py-2 text-black rounded-lg bg-gray-200">Home</a>
        </div>
        <button type="submit" name="update_settings" class="w-full px-4 py-2 bg-indigo-600/80 text-white rounded-lg hover:bg-indigo-700/80 transition">
            Save Settings
        </button>
    </form>
</div>
</body>
</html>
