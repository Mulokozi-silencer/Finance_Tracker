<?php
session_start();
require '../src/config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Fetch user's total income and expenses ---
$stmt = $pdo->prepare("SELECT SUM(amount) as total, type FROM transactions WHERE user_id=? GROUP BY type");
$stmt->execute([$user_id]);
$totals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_income = 0;
$total_expense = 0;
foreach ($totals as $t) {
    if ($t['type'] == 'income') $total_income = $t['total'];
    if ($t['type'] == 'expense') $total_expense = $t['total'];
}
$total_balance = $total_income - $total_expense;

// --- Clear old tips ---
$pdo->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$user_id]);

$tips = [];

// --- 50/30/20 Rule ---
$needs = $total_income * 0.5;
$wants = $total_income * 0.3;
$savings = $total_income * 0.2;
$tips[] = [
    'message' => "💡 50/30/20 Rule: Allocate $".number_format($needs,2)." to needs, $".number_format($wants,2)." to wants, and $".number_format($savings,2)." to savings.",
    'type' => 'advice'
];

// --- Overspending alerts ---
if ($total_expense > $total_income) {
    $tips[] = [
        'message' => "⚠️ You are spending more than your income! Reduce discretionary spending immediately.",
        'type' => 'warning'
    ];
} elseif ($total_expense > ($total_income * 0.7)) {
    $tips[] = [
        'message' => "⚠️ High spending alert: Your expenses exceed 70% of income. Consider saving more.",
        'type' => 'warning'
    ];
}

// --- Rule of 72 for investments ---
$expected_interest_rate = 7; // annual percentage
$years_to_double = 72 / $expected_interest_rate;
$tips[] = [
    'message' => "📈 Rule of 72: At a $expected_interest_rate% annual return, your investments could double in about ".round($years_to_double)." years.",
    'type' => 'advice'
];

// --- Surplus/deficit advice ---
if ($total_balance > 0) {
    $tips[] = [
        'message' => "💰 Surplus detected: You have $".number_format($total_balance,2)." left after expenses. Consider investing or saving it.",
        'type' => 'advice'
    ];
} else {
    $tips[] = [
        'message' => "⚠️ Deficit: You are short by $".number_format(abs($total_balance),2).". Reduce expenses and review your budget.",
        'type' => 'warning'
    ];
}

// --- Emergency fund suggestion ---
$emergency_fund_goal = $total_income * 3; // 3 months of income
$tips[] = [
    'message' => "🚨 Emergency Fund: Aim to save $".number_format($emergency_fund_goal,2)." (3 months of income) for unexpected expenses.",
    'type' => 'advice'
];

// --- Insert tips into notifications ---
$stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, created_at) VALUES (?, ?, ?, NOW())");
foreach ($tips as $tip) {
    $stmt->execute([$user_id, $tip['message'], $tip['type']]);
}

// Redirect back to advisor page
header("Location: ../public/advisor.php");
exit;
