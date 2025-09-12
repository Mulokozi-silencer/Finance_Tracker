<?php
session_start();
require '../src/config.php';

// Redirect if not logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Mark all as read
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications - Finance Tracker</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

<div class="max-w-3xl mx-auto bg-white rounded-xl shadow-lg p-6">
    <h2 class="text-2xl font-semibold mb-6">🔔 Notifications</h2>

    <?php if (empty($notifications)): ?>
        <p class="text-gray-500">No notifications yet.</p>
    <?php else: ?>
        <ul class="space-y-4">
            <?php foreach ($notifications as $notif): ?>
                <li class="p-4 rounded-lg border-l-4 
                    <?= $notif['type']=='warning' ? 'border-red-500 bg-red-50' : '' ?>
                    <?= $notif['type']=='advice' ? 'border-blue-500 bg-blue-50' : '' ?>
                    <?= $notif['type']=='info' ? 'border-gray-400 bg-gray-50' : '' ?>">
                    <p class="text-gray-800"><?= htmlspecialchars($notif['message']) ?></p>
                    <span class="text-xs text-gray-500">
                        <?= date("M d, Y H:i", strtotime($notif['created_at'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="mt-6">
        <a href="../public/index.php" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">Back to Dashboard</a>
    </div>
</div>

</body>
</html>
