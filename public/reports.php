<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Database connection ---
$host = 'localhost';
$db   = 'finance_tracker';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- User preferences ---
$stmt = $pdo->prepare("SELECT theme, currency FROM users WHERE id=?");
$stmt->execute([$user_id]);
$userPrefs = $stmt->fetch();
$theme = isset($userPrefs['theme']) ? $userPrefs['theme']: 'light';
$currency = isset($userPrefs['currency']) ? $userPrefs['currency'] : '$';

// --- Transaction Functions ---
function getTransactions($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// --- Fetch Transactions ---
$transactions = getTransactions($user_id);

// --- Prepare chart data ---
$labels = [];
$incomeData = [];
$expenseData = [];
$totalIncome = 0;
$totalExpense = 0;

foreach ($transactions as $t) {
    $labels[] = date("M d", strtotime($t['date']));
    if ($t['type'] == 'income') {
        $incomeData[] = $t['amount'];
        $expenseData[] = 0;
        $totalIncome += $t['amount'];
    } else {
        $incomeData[] = 0;
        $expenseData[] = $t['amount'];
        $totalExpense += $t['amount'];
    }
}

// --- Extended AI tips ---
$netBalance = $totalIncome - $totalExpense;
$allAdvice = [];

if ($netBalance < 0) {
    $allAdvice = [
        "Your expenses exceed income! Consider cutting unnecessary costs.",
        "Read: 'Rich Dad Poor Dad' by Robert Kiyosaki for smart money habits.",
        "Track every expense this month to identify leaks in your budget.",
        "Consider negotiating bills or subscriptions to reduce monthly costs.",
        "Prioritize paying off high-interest debts first."
    ];
} elseif ($totalExpense > ($totalIncome * 0.7)) {
    $allAdvice = [
        "You're spending over 70% of your income. Save more for stability.",
        "Tip: 'The Richest Man in Babylon' offers timeless saving advice.",
        "Create a weekly budget to avoid overspending.",
        "Use cash envelopes or digital budgeting apps to control spending.",
        "Review unnecessary subscriptions and cancel what you don't need."
    ];
} else {
    $allAdvice = [
        "Great! Your finances are balanced. Keep investing wisely.",
        "Explore Free Youth Independent Freedom programs for personal growth.",
        "Consider diversifying investments into stocks, bonds, or real estate.",
        "Automate savings to ensure consistent wealth building.",
        "Continue learning financial literacy to secure your future."
    ];
}

// Pick 3 random tips initially
$advice = array_rand(array_flip($allAdvice), 3);
?>

<!DOCTYPE html>
<html lang="en" class="<?= $theme === 'dark' ? 'dark' : '' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Financial Reports</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
tailwind.config = { darkMode: 'class' }
</script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 min-h-screen flex flex-col md:flex-row">

<!-- Sidebar (hidden on mobile, visible on desktop) -->
<div id="sidebar" class="fixed top-0 left-0 z-40 w-64 h-full bg-indigo-700 text-white p-6 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">
    <h2 class="text-xl font-bold mb-6">Finance Tracker</h2>
    <ul class="space-y-2">
        <li><a href="../public/index.php" class="hover:bg-indigo-600 p-2 rounded block">Dashboard</a></li>
        <li><a href="../src/reports.php" class="bg-indigo-600 p-2 rounded block">Reports</a></li>
        <li><a href="../public/settings.php" class="hover:bg-indigo-600 p-2 rounded block">Settings</a></li>
        <li><a href="../logout.php" class="hover:bg-indigo-600 p-2 rounded block">Logout</a></li>
    </ul>
    <div class="mt-4 flex items-center justify-between">
        <span class="text-white">Dark Mode</span>
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="theme-toggle" class="sr-only" <?= $theme === 'dark' ? 'checked' : '' ?>>
            <div class="w-10 h-5 bg-gray-300 rounded-full dark:bg-gray-600 relative">
                <div class="dot absolute left-0 top-0 w-5 h-5 bg-white rounded-full transition"></div>
            </div>
        </label>
    </div>
</div>

<!-- Hamburger Menu (mobile only) -->
<div class="md:hidden fixed top-4 left-4 z-50">
    <button id="menu-toggle" class="text-white focus:outline-none">
        <div class="space-y-1">
            <span class="block w-6 h-0.5 bg-white"></span>
            <span class="block w-6 h-0.5 bg-white"></span>
            <span class="block w-6 h-0.5 bg-white"></span>
        </div>
    </button>
</div>

<!-- Main Content -->
<div class="flex-1 p-4 md:p-6 ml-0 md:ml-64">

<h1 class="text-2xl md:text-3xl font-bold mb-6 text-indigo-600">Financial Dashboard</h1>

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow text-center">
        <h2 class="text-gray-500 dark:text-gray-300 font-medium">Total Income</h2>
        <p class="text-green-600 text-xl font-bold"><?= $currency ?><?= number_format($totalIncome, 2) ?></p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow text-center">
        <h2 class="text-gray-500 dark:text-gray-300 font-medium">Total Expenses</h2>
        <p class="text-red-600 text-xl font-bold"><?= $currency ?><?= number_format($totalExpense, 2) ?></p>
    </div>
    <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow text-center">
        <h2 class="text-gray-500 dark:text-gray-300 font-medium">Net Balance</h2>
        <p class="<?= $netBalance >= 0 ? 'text-green-600' : 'text-red-600' ?> text-xl font-bold"><?= $currency ?><?= number_format($netBalance, 2) ?></p>
    </div>
</div>

<!-- Income vs Expense Chart -->
<div class="bg-white dark:bg-gray-800 p-4 md:p-6 rounded-lg shadow mb-6 overflow-x-auto">
    <canvas id="incomeExpenseChart" height="170"></canvas>
</div>

<!-- AI Advice Section -->
<div id="aiTips" class="bg-white dark:bg-gray-800 p-4 md:p-6 rounded-lg shadow">
    <h2 class="text-lg md:text-xl font-bold mb-4 text-gray-700 dark:text-gray-300">Personalized Tips</h2>
    <ul id="tipsList" class="list-disc pl-5 space-y-2 text-gray-700 dark:text-gray-300">
        <?php foreach ($advice as $tip): ?>
            <li><?= $tip ?></li>
        <?php endforeach; ?>
    </ul>
</div>

</div> <!-- End Main Content -->

<script>
// --- Chart ---
const ctx = document.getElementById('incomeExpenseChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            { label: 'Income', data: <?= json_encode($incomeData) ?>, borderColor: '#4ade80', backgroundColor: 'rgba(74,222,128,0.2)', fill: true, tension: 0.3 },
            { label: 'Expenses', data: <?= json_encode($expenseData) ?>, borderColor: '#f87171', backgroundColor: 'rgba(248,113,113,0.2)', fill: true, tension: 0.3 }
        ]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

// --- AI Tips Randomizer ---
const tips = <?= json_encode($allAdvice) ?>;
const tipsList = document.getElementById('tipsList');
function changeTips() {
    tipsList.innerHTML = "";
    let shuffled = tips.sort(() => 0.5 - Math.random());
    let selected = shuffled.slice(0, 3);
    selected.forEach(tip => {
        let li = document.createElement("li");
        li.textContent = tip;
        tipsList.appendChild(li);
    });
}
setInterval(changeTips, 10000);

// --- Dark Mode Toggle ---
const toggle = document.getElementById('theme-toggle');
const htmlEl = document.documentElement;
const dot = toggle.nextElementSibling.querySelector('.dot');

toggle.addEventListener('change', () => {
    const isDark = toggle.checked;
    if(isDark) htmlEl.classList.add('dark');
    else htmlEl.classList.remove('dark');
    dot.style.transform = isDark ? 'translateX(100%)' : 'translateX(0)';
});

// --- Hamburger Menu ---
const menuBtn = document.getElementById('menu-toggle');
const sidebar = document.getElementById('sidebar');

menuBtn.addEventListener('click', () => {
    sidebar.classList.toggle('-translate-x-full');
});
</script>
</body>
</html>
