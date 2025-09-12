<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FinanceTracker - Take Control of Your Finances</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100">

<!-- Header -->
<header class="border-b border-gray-700">
    <div class="container mx-auto px-4 py-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold">FinanceTracker</h1>
        <nav class="space-x-4">
            <!-- Replace # with actual links -->
            <a href="../public/login.php" class="hover:text-indigo-400">Sign In</a>
            <a href="../public/register.php" class="hover:text-indigo-400">Get Started</a>
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="py-20 bg-gradient-to-r from-indigo-600 to-purple-600 text-center">
    <h2 class="text-4xl font-bold mb-4">Take Control of Your Finances</h2>
    <p class="mb-6 max-w-xl mx-auto">Track expenses, monitor investments, and achieve your financial goals with FinanceTracker.</p>
    <div class="flex justify-center space-x-4">
        <a href="../public/register.php" class="px-6 py-3 rounded bg-indigo-500 hover:bg-indigo-600">Start Free Trial</a>
        <a href="../public/login.php" class="px-6 py-3 rounded border border-gray-300 hover:bg-gray-800">Sign In</a>
    </div>
</section>

<!-- Features Section -->
<section class="py-16 container mx-auto px-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
    <div class="bg-gray-800 p-6 rounded shadow">
        <h4 class="text-xl font-semibold mb-2">Expense Tracking</h4>
        <p>Monitor your spending patterns and categorize expenses automatically.</p>
    </div>
    <div class="bg-gray-800 p-6 rounded shadow">
        <h4 class="text-xl font-semibold mb-2">Savings Goals</h4>
        <p>Set and track savings goals with visual progress indicators.</p>
    </div>
    <div class="bg-gray-800 p-6 rounded shadow">
        <h4 class="text-xl font-semibold mb-2">Budget Planning</h4>
        <p>Create realistic budgets and get alerts when you're overspending.</p>
    </div>
</section>

<!-- CTA Section -->
<section class="py-16 bg-indigo-700 text-center">
    <h3 class="text-3xl font-bold mb-4">Ready to Start Your Financial Journey?</h3>
    <a href="../public/register.php" class="px-6 py-3 rounded bg-indigo-500 hover:bg-indigo-600">Get Started Today</a>
</section>

<!-- Footer -->
<footer class="border-t border-gray-700 py-6 text-center text-gray-400">
    &copy; 2025 FinanceTracker. All rights reserved.
</footer>

</body>
</html>
