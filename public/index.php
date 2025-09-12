<?php
session_start();
require '../src/config.php'; // must define $pdo (PDO connection)

// Debugging (disable on production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Fetch user details ---
$stmt = $pdo->prepare("SELECT profile_pic, name, email, currency, theme FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// safe fallbacks (no null-coalescing operator)
$user_name  = (!empty($user['name'])) ? $user['name'] : (isset($_SESSION['name']) ? $_SESSION['name'] : "User");
$user_email = (!empty($user['email'])) ? $user['email'] : (isset($_SESSION['email']) ? $_SESSION['email'] : "user@example.com");
$currency   = (!empty($user['currency'])) ? $user['currency'] : "USD";
$theme      = (!empty($user['theme'])) ? $user['theme'] : (isset($_SESSION['theme']) ? $_SESSION['theme'] : "light");

$user_photo = (!empty($user['profile_pic'])) ? "../uploads/profile_pics/" . $user['profile_pic'] : "../img/default.png";

// --- Count unread notifications ---
$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$notif = $stmt->fetch(PDO::FETCH_ASSOC);
$notif_count = isset($notif['total']) ? (int)$notif['total'] : 0;

// --- Get latest 10 transactions ---
function getTransactions($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY date DESC LIMIT 10");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Get total income or expenses (COALESCE to avoid NULL) ---
function getTotal($user_id, $type) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE user_id = ? AND type = ?");
    $stmt->execute([$user_id, $type]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (float)$result['total'];
}

// --- Dynamic AI financial tips ---
function getDynamicAITips($total_income, $total_expenses, $total_balance) {
    $tips = array();
    $tips[] = array("title" => "Track Your Expenses", "description" => "Recording daily expenses helps you understand your spending patterns.");
    if ($total_expenses > $total_income) {
        $tips[] = array("title" => "Overspending Alert", "description" => "Your expenses exceed your income. Cut discretionary costs.");
        $tips[] = array("title" => "Debt Management", "description" => "Avoid taking new debt until your spending is under control.");
    } elseif ($total_expenses > ($total_income * 0.7)) {
        $tips[] = array("title" => "High Spending Warning", "description" => "You're spending over 70% of your income. Try saving at least 20%.");
    } else {
        $tips[] = array("title" => "Good Spending Habits", "description" => "Your spending is within a safe range. Consider investing part of your savings.");
    }

    if ($total_income < 500) {
        $tips[] = array("title" => "Increase Income", "description" => "Try freelancing or side jobs to increase income.");
    }

    if ($total_balance > 0) {
        $tips[] = array("title" => "Invest Your Surplus", "description" => "Put surplus into savings accounts, stocks, or mutual funds.");
    } else {
        $tips[] = array("title" => "Emergency Fund Needed", "description" => "Start building an emergency fund for stability.");
    }

    $tips[] = array("title" => "Automate Savings", "description" => "Set up automatic transfers to save consistently.");
    $tips[] = array("title" => "Avoid Impulse Purchases", "description" => "Plan purchases instead of buying on impulse.");

    return $tips;
}

// --- Fetch data ---
$transactions   = getTransactions($user_id);
$total_income   = getTotal($user_id, 'income');
$total_expenses = getTotal($user_id, 'expense');
$total_balance  = $total_income - $total_expenses;
$ai_tips        = getDynamicAITips($total_income, $total_expenses, $total_balance);
?>
<!DOCTYPE html>
<html lang="en" <?php if ($theme == 'dark') echo 'class="dark"'; ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Finance Tracker</title>

<!-- Tailwind -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { darkMode: 'class' }
</script>

<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://unpkg.com/feather-icons"></script>

<style>
.sidebar { transition: all 0.3s; }
@media (max-width: 768px) { 
    .sidebar { transform: translateX(-100%); position: absolute; z-index: 10; }
    .sidebar.active { transform: translateX(0); }
}
</style>
</head>
<body class="bg-gray-100 dark:bg-gray-950 font-sans">
<div class="flex h-screen overflow-hidden">

  <!-- Sidebar -->
  <div class="sidebar bg-white dark:bg-gray-900 w-64 border-r border-gray-200 dark:border-gray-700 flex flex-col">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700">
      <h1 class="text-2xl font-bold text-indigo-600">Finance Tracker</h1>
    </div>

    <nav class="flex-1 p-4">
      <ul>
        <?php
          $pages = array(
            "Dashboard" => array("icon"=>"home", "url"=>"../public/index.php"),
            "Transactions" => array("icon"=>"dollar-sign", "url"=>"../src/transactions.php"),
            "Reports" => array("icon"=>"pie-chart", "url"=>"../public/reports.php"),
            "Advisor" => array("icon"=>"user", "url"=>"../public/advisor.php"),
            "Settings" => array("icon"=>"settings", "url"=>"../public/settings.php")
          );
          $currentPage = basename($_SERVER['PHP_SELF']);
          foreach($pages as $name => $data):
            $isActive = (strpos($data['url'], $currentPage) !== false) ? 'bg-indigo-50 dark:bg-indigo-800 text-indigo-600' : '';
        ?>
        <li class="mb-2">
          <a href="<?php echo $data['url']; ?>" class="flex items-center p-2 rounded-lg <?php echo $isActive; ?> hover:bg-indigo-100 dark:hover:bg-gray-800">
            <i data-feather="<?php echo $data['icon']; ?>" class="w-5 h-5 mr-3"></i>
            <span><?php echo $name; ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="p-4 border-t border-gray-200 dark:border-gray-700">
      <div class="flex items-center">
        <img src="<?php echo htmlspecialchars($user_photo); ?>" alt="User" class="w-12 h-12 rounded-full mr-3 object-cover" onerror="this.src='../img/default.png'">
        <div>
          <p class="font-medium text-gray-900 dark:text-gray-100"><?php echo htmlspecialchars($user_name); ?></p>
          <p class="text-sm text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($user_email); ?></p>
        </div>
      </div>
      <a href="../public/welc.php" class="mt-4 block w-full text-center py-2 px-4 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 overflow-auto">
    <header class="bg-white dark:bg-gray-800 shadow-sm p-4 flex justify-between items-center">
      <button id="menu-toggle" class="md:hidden">
        <i data-feather="menu" class="w-6 h-6"></i>
      </button>

      <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Dashboard</h2>

      <div class="flex items-center space-x-3">
        <!-- Notifications -->
        <a href="../src/notifications.php" class="relative p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700">
          <i data-feather="bell" class="w-5 h-5"></i>
          <?php if ($notif_count > 0): ?>
            <span class="absolute -top-1 -right-1 bg-red-600 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">
              <?php echo (int)$notif_count; ?>
            </span>
          <?php endif; ?>
        </a>

        <!-- Theme toggle -->
        <button id="theme-toggle" title="Toggle theme" class="p-2 rounded bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
          <span id="theme-icon">🌙</span>
        </button>
      </div>
    </header>

    <main class="p-6">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 flex justify-between items-center">
          <div>
            <p class="text-gray-500 dark:text-gray-400">Total Balance</p>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo htmlspecialchars($currency); ?> <?php echo number_format($total_balance,2); ?></h3>
          </div>
          <div class="p-3 rounded-full bg-green-100 text-green-600">
            <i data-feather="dollar-sign" class="w-6 h-6"></i>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 flex justify-between items-center">
          <div>
            <p class="text-gray-500 dark:text-gray-400">Income</p>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo htmlspecialchars($currency); ?> <?php echo number_format($total_income,2); ?></h3>
          </div>
          <div class="p-3 rounded-full bg-blue-100 text-blue-600">
            <i data-feather="trending-up" class="w-6 h-6"></i>
          </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 flex justify-between items-center">
          <div>
            <p class="text-gray-500 dark:text-gray-400">Expenses</p>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white"><?php echo htmlspecialchars($currency); ?> <?php echo number_format($total_expenses,2); ?></h3>
          </div>
          <div class="p-3 rounded-full bg-red-100 text-red-600">
            <i data-feather="trending-down" class="w-6 h-6"></i>
          </div>
        </div>
      </div>

      <!-- Recent Transactions -->
      <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden mb-6">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Recent Transactions</h3>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
              </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
              <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $t): ?>
                <tr>
                  <td class="px-6 py-4 text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($t['date']); ?></td>
                  <td class="px-6 py-4 text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($t['description']); ?></td>
                  <td class="px-6 py-4 text-gray-700 dark:text-gray-200"><?php echo htmlspecialchars($t['category']); ?></td>
                  <td class="px-6 py-4 font-medium <?php echo ($t['type']=='income') ? 'text-green-600' : 'text-red-600'; ?>">
                    <?php echo htmlspecialchars($currency); ?> <?php echo number_format($t['amount'],2); ?>
                  </td>
                  <td class="px-6 py-4">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo ($t['type']=='income') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                      <?php echo ucfirst($t['type']); ?>
                    </span>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="5" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No transactions yet</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- AI Financial Tips -->
      <div id="aiTipsContainer" class="p-6 bg-white dark:bg-gray-800 rounded-lg shadow">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-3">AI Financial Tips</h3>
        <ul id="aiTipsList" class="list-disc pl-5 space-y-2 text-gray-700 dark:text-gray-300">
          <?php foreach(array_slice($ai_tips, 0, 3) as $tip): ?>
            <li><strong><?php echo htmlspecialchars($tip['title']); ?>:</strong> <?php echo htmlspecialchars($tip['description']); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </main>
  </div>
</div>

<script>
AOS.init();
feather.replace();

// sidebar menu toggle
document.getElementById('menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

// rotate AI tips
const tips = <?php echo json_encode($ai_tips); ?>;
const tipsList = document.getElementById('aiTipsList');
function rotateTips() {
  tipsList.innerHTML = '';
  const shuffled = tips.sort(() => 0.5 - Math.random()).slice(0, 3);
  shuffled.forEach(function(tip){
    const li = document.createElement('li');
    li.innerHTML = '<strong>' + tip.title + ':</strong> ' + tip.description;
    tipsList.appendChild(li);
  });
}
setInterval(rotateTips, 10000);

// Theme toggle behavior
const themeToggle = document.getElementById('theme-toggle');
const themeIcon = document.getElementById('theme-icon');

function setIcon() {
  if (document.documentElement.classList.contains('dark')) {
    themeIcon.textContent = '☀️';
  } else {
    themeIcon.textContent = '🌙';
  }
}
setIcon();

themeToggle.addEventListener('click', function() {
  const isDark = document.documentElement.classList.toggle('dark');
  setIcon();
});
</script>
</body>
</html>
