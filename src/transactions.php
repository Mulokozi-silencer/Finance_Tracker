<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- Database Connection ---
$host = 'localhost';
$db   = 'finance_tracker';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- Fetch user details ---
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, email, currency, theme FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$user_name  = isset($user['name']) ? $user['name'] : 'User';
$user_email = isset($user['email']) ? $user['email'] : 'user@example.com';
$currency   = isset($user['currency']) ? $user['currency'] : 'USD';
$theme      = isset($user['theme']) ? $user['theme'] : 'light';

// --- Transaction Functions ---
function addTransaction($user_id, $type, $amount, $description, $category, $date) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, description, category, date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $type, $amount, $description, $category, $date]);
}

function getTransactions($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getTotal($user_id, $type) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id=? AND type=?");
    $stmt->execute([$user_id, $type]);
    $result = $stmt->fetch();
    return isset($result['total']) ? $result['total'] : 0;
}

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $type        = isset($_POST['type']) ? $_POST['type'] : '';
    $amount      = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $description = isset($_POST['description']) ? $_POST['description'] : '';
    $category    = isset($_POST['category']) ? $_POST['category'] : 'other';
    $date        = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');

    if ($type && $amount > 0) {
        addTransaction($user_id, $type, $amount, $description, $category, $date);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// --- Fetch Data ---
$transactions   = getTransactions($user_id);
$total_income   = getTotal($user_id, 'income');
$total_expenses = getTotal($user_id, 'expense');
$total_balance  = $total_income - $total_expenses;
?>

<!DOCTYPE html>
<html lang="en" class="<?= $theme === 'dark' ? 'dark' : '' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions - Finance Tracker</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { darkMode: 'class' }
</script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 font-sans flex min-h-screen">

<!-- Sidebar -->
<div class="sidebar bg-white dark:bg-gray-800 w-64 border-r border-gray-200 dark:border-gray-700 flex flex-col">
    <div class="p-6 text-center font-bold text-2xl border-b border-indigo-600">Finance Tracker</div>
    <nav class="flex-1 p-4 space-y-2">
        <a href="../public/index.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Dashboard</a>
        <a href="../src/transactions.php" class="block px-4 py-2 rounded hover:bg-indigo-600 bg-indigo-100 dark:bg-indigo-700">Transactions</a>
        <a href="../public/reports.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Reports</a>
        <a href="../public/profile.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Profile</a>
        <a href="../public/settings.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Settings</a>
        <a href="../logout.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Logout</a>
    
    <div class="mt-6 px-4 py-2">
    <label for="theme-toggle" class="flex items-center cursor-pointer">
        <span class="mr-2 text-gray-700 dark:text-gray-300">Dark Mode</span>
        <input type="checkbox" id="theme-toggle" class="hidden" <?= $theme === 'dark' ? 'checked' : '' ?>>
        <div class="w-10 h-5 bg-gray-300 rounded-full relative dark:bg-gray-600">
            <div class="dot absolute left-0 top-0 w-5 h-5 bg-white rounded-full transition"></div>
        </div>
    </label>
    </div>

    </nav>
</div>

<!-- Main Content -->
<div class="flex-1 p-6">
    <h1 class="text-2xl font-bold mb-4 text-gray-800 dark:text-gray-200">Transactions</h1>

    <!-- Add Transaction Form -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <form method="POST">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-700 dark:text-gray-300">Type</label>
                    <select name="type" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:text-white" required>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 dark:text-gray-300">Amount</label>
                    <input type="number" step="0.01" name="amount" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:text-white" required>
                </div>
                <div>
                    <label class="block text-gray-700 dark:text-gray-300">Description</label>
                    <input type="text" name="description" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:text-white">
                </div>
                <div>
                    <label class="block text-gray-700 dark:text-gray-300">Category</label>
                    <select name="category" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:text-white">
                        <option value="salary">Salary</option>
                        <option value="freelance">Freelance</option>
                        <option value="food">Food</option>
                        <option value="transportation">Transportation</option>
                        <option value="utilities">Utilities</option>
                        <option value="entertainment">Entertainment</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 dark:text-gray-300">Date</label>
                    <input type="date" name="date" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:text-white" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <button type="submit" name="add_transaction" class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Add Transaction</button>
        </form>
    </div>

    <!-- Transaction Table -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Type</th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                <?php if ($transactions): ?>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200"><?= date("M d, Y", strtotime($t['date'])) ?></td>
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200"><?= htmlspecialchars($t['description']) ?></td>
                            <td class="px-6 py-4 text-gray-800 dark:text-gray-200"><?= htmlspecialchars($t['category']) ?></td>
                            <td class="px-6 py-4 font-medium <?= ($t['type']=='income') ? 'text-green-600' : 'text-red-600' ?>">
                                <?= htmlspecialchars($currency) ?> <?= number_format($t['amount'], 2) ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 inline-flex text-xs font-semibold rounded-full <?= ($t['type']=='income')?'bg-green-100 text-green-800':'bg-red-100 text-red-800' ?>">
                                    <?= ucfirst($t['type']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No transactions found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Totals -->
    <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-300">Total Income</p>
            <p class="text-2xl font-bold text-green-600"><?= htmlspecialchars($currency) ?> <?= number_format($total_income,2) ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-300">Total Expenses</p>
            <p class="text-2xl font-bold text-red-600"><?= htmlspecialchars($currency) ?> <?= number_format($total_expenses,2) ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow">
            <p class="text-gray-500 dark:text-gray-300">Balance</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($currency) ?> <?= number_format($total_balance,2) ?></p>
        </div>
    </div>
</div>

<script>
const toggle = document.getElementById('theme-toggle');
const htmlEl = document.documentElement;
const dot = toggle.nextElementSibling.querySelector('.dot');

toggle.addEventListener('change', () => {
    const isDark = toggle.checked;

    // Toggle class for Tailwind
    if(isDark) {
        htmlEl.classList.add('dark');
    } else {
        htmlEl.classList.remove('dark');
    }

    // Animate the dot
    dot.style.transform = isDark ? 'translateX(100%)' : 'translateX(0)';
});
</script>

</body>
</html>
