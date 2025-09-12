<?php
session_start();
require '../src/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Generate new AI advice if button clicked
if (isset($_POST['generate_tips'])) {
    require '../src/tips.php'; // This script generates tips and inserts into notifications table
    header("Location: ../public/advisor.php");
    exit;
}

// Fetch notifications/advice from DB
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user theme for dark mode
$stmt = $pdo->prepare("SELECT theme FROM users WHERE id=?");
$stmt->execute([$user_id]);
$userPrefs = $stmt->fetch();
$theme = isset($userPrefs['theme']) ? $userPrefs['theme'] : 'light';
?>

<!DOCTYPE html>
<html lang="en" class="<?= $theme === 'dark' ? 'dark' : '' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Financial Advisor</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { darkMode: 'class' }
</script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 min-h-screen font-sans">

<!-- Header -->
<header class="bg-indigo-600 dark:bg-indigo-800 text-white p-4 shadow flex justify-between items-center">
    <h1 class="text-xl md:text-2xl font-bold">💡 AI Financial Advisor</h1>
    <a href="../public/index.php" class="px-3 py-1 bg-white text-indigo-600 rounded hover:bg-gray-100">Back</a>
</header>

<!-- Main Container -->
<main class="max-w-5xl mx-auto p-4 md:p-6">

    <!-- Generate Advice Button -->
    <div class="flex justify-center md:justify-end mb-6">
        <form method="POST">
            <button type="submit" name="generate_tips" 
                class="px-5 py-3 bg-green-600 text-white rounded-lg shadow hover:bg-green-700 transition">
                🔄 Generate New AI Advice
            </button>
        </form>
    </div>

    <!-- Advice Cards -->
    <?php if(count($notifications) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach($notifications as $note): 
                $bgClass = 'bg-green-50 border-green-200';
                $textClass = 'text-green-700';
                if($note['type']=='warning'){ $bgClass='bg-red-50 border-red-200'; $textClass='text-red-700'; }
                elseif($note['type']=='advice'){ $bgClass='bg-blue-50 border-blue-200'; $textClass='text-blue-700'; }
            ?>
            <div class="<?= $bgClass ?> border p-5 rounded-xl shadow hover:shadow-lg transition">
                <p class="<?= $textClass ?> font-medium mb-2"><?= htmlspecialchars($note['message']) ?></p>
                <span class="text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($note['created_at']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-gray-500 dark:text-gray-400 text-center mt-10">No advice available yet. Add transactions to get AI suggestions.</p>
    <?php endif; ?>

</main>

<!-- Footer -->
<footer class="text-center text-gray-500 dark:text-gray-400 py-4 mt-10">
    &copy; <?= date('Y') ?> Finance Tracker - Powered by AI
</footer>

</body>
</html>
