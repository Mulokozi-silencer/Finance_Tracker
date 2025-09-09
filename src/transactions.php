<?php
// Start session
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

// --- Handle Form Submission ---
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $type        = isset($_POST['type']) ? $_POST['type'] : '';
    $amount      = isset($_POST['amount']) ? $_POST['amount'] : 0;
    $description = isset($_POST['description']) ? $_POST['description'] : '';
    $category    = isset($_POST['category']) ? $_POST['category'] : 'other';
    $date        = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');

    if ($type && $amount > 0) {
        addTransaction($user_id, $type, $amount, $description, $category, $date);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- Fetch Transactions ---
$transactions = getTransactions($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Transactions</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen bg-gray-100 font-sans">

<!-- Sidebar -->
<div class="w-64 bg-indigo-700 text-white flex flex-col">
    <div class="p-6 text-center font-bold text-2xl border-b border-indigo-600">
        Finance Tracker
    </div>
    <nav class="flex-1 p-4 space-y-2">
        <a href="index.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Dashboard</a>
        <a href="transactions.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Transactions</a>
        <a href="report.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Report</a>
        <a href="profile.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Profile</a>
        <a href="settings.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Setting</a>
        <a href="logout.php" class="block px-4 py-2 rounded hover:bg-indigo-600">Logout</a>
    </nav>
</div>


<!-- Main content -->
<div class="flex-1 p-6">
    <h1 class="text-2xl font-bold mb-4">Transactions</h1>

    <!-- Add Transaction Form -->
    <div class="bg-white p-6 rounded-lg shadow mb-6">
        <form method="POST">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-700">Type</label>
                    <select name="type" class="w-full px-3 py-2 border rounded-lg" required>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700">Amount</label>
                    <input type="number" step="0.01" name="amount" class="w-full px-3 py-2 border rounded-lg" required>
                </div>
                <div>
                    <label class="block text-gray-700">Description</label>
                    <input type="text" name="description" class="w-full px-3 py-2 border rounded-lg">
                </div>
                <div>
                    <label class="block text-gray-700">Category</label>
                    <select name="category" class="w-full px-3 py-2 border rounded-lg">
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
                    <label class="block text-gray-700">Date</label>
                    <input type="date" name="date" class="w-full px-3 py-2 border rounded-lg" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <button type="submit" name="add_transaction" class="mt-4 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Add Transaction</button>
        </form>
    </div>

    <!-- Transaction Table -->
    <div class="bg-white p-6 rounded-lg shadow">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if ($transactions): ?>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td class="px-6 py-4"><?= date("M d, Y", strtotime($t['date'])) ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($t['description']) ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($t['category']) ?></td>
                            <td class="px-6 py-4 <?= ($t['type']=='income')?'text-green-600':'text-red-600' ?> font-medium">
                                $<?= number_format($t['amount'],2) ?>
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
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">No transactions found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
