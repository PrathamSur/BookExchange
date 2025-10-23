<?php
session_start();

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$userId = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');

// Example: Database queries (replace with actual queries)
$booksCount = 8;            // Fetch count of books listed by user
$swapsCompleted = 3;        // Fetch count of completed swaps
$newSwapRequests = 2;       // Fetch count of incoming swap requests
$swapRequestsList = [       // Fetch incoming swap request list (book/user)
    ['book' => 'Atomic Habits', 'from' => 'alice'],
    ['book' => 'Sapiens', 'from' => 'bob']
];
$recentBooks = [            // Fetch recent books for discovery (show covers, etc.)
    ['title' => 'Ego is the Enemy', 'cover' => 'cover1.jpg'],
    ['title' => '1984', 'cover' => 'cover2.jpg'],
    ['title' => 'The Alchemist', 'cover' => 'cover3.jpg']
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Dashboard — Book Exchange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800" style="font-family: 'Inter', sans-serif;">
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-lg border-b border-gray-200">
            <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
                <a href="../../index.php" class="flex items-center gap-2 text-xl font-bold text-gray-900">
                    <svg class="h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v11.494m-9-5.747h18" />
                    </svg>
                    Book Exchange
                </a>
                <div class="flex items-center gap-6">
                    <a href="browse_requests.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Requests</a>
                    <a href="make_exchange.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Make Exchange</a>
                    <a href="my_books.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">My Books</a>
                    <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <!-- Main Content -->
        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">

                <!-- Welcome -->
                <div class="mb-10">
                    <h1 class="text-4xl font-bold text-gray-900">Welcome <?php echo $userName; ?>!</h1>
                    <p class="mt-2 text-lg text-gray-600">Here's your book swap hub at a glance.</p>
                </div>

                <!-- Top Row: Requests & Stats -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">

                    <!-- Active Swap Requests Card -->
                    <div class="bg-white p-6 rounded-lg shadow-lg flex flex-col justify-between">
                        <?php if ($newSwapRequests > 0): ?>
                            <h2 class="text-2xl font-bold text-gray-800 mb-2">You have <?php echo $newSwapRequests; ?> new swap requests!</h2>
                            <ul class="mb-4">
                            <?php foreach ($swapRequestsList as $req): ?>
                                <li class="text-gray-700 text-base mb-1">
                                    <span class="font-medium"><?php echo htmlspecialchars($req['from']); ?></span> requests <span class="italic"><?php echo htmlspecialchars($req['book']); ?></span>
                                </li>
                            <?php endforeach; ?>
                            </ul>
                            <a href="browse_requests.php" class="inline-block mt-auto px-4 py-2 rounded bg-blue-600 text-white font-semibold hover:bg-blue-700 transition">View All</a>
                        <?php else: ?>
                            <h2 class="text-2xl font-bold text-gray-800 mb-2">No new swap requests 📭</h2>
                            <p class="text-gray-500">You'll see new requests here as soon as someone wants to exchange books with you!</p>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Stats Card -->
                    <div class="bg-white p-6 rounded-lg shadow-lg flex flex-col justify-center items-start">
                        <div class="text-gray-800 text-xl mb-2 font-bold">Quick Stats</div>
                        <p class="text-gray-700 mb-2">You have <span class="font-semibold"><?php echo $booksCount; ?></span> books listed for swap.</p>
                        <p class="text-gray-700">You've completed <span class="font-semibold"><?php echo $swapsCompleted; ?></span> swaps so far.</p>
                    </div>

                    <!-- Discover Books Card -->
                    <div class="bg-white p-6 rounded-lg shadow-lg flex flex-col">
                        <div class="text-xl text-gray-800 font-bold mb-2">Recently Added Books</div>
                        <div class="flex gap-2 mb-3 overflow-auto">
                            <?php foreach ($recentBooks as $book): ?>
                                <div class="w-16 h-24 bg-gray-200 rounded overflow-hidden flex-shrink-0 flex items-center justify-center">
                                   <span class="text-xs text-gray-700"><?php echo htmlspecialchars($book['title']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="make_exchange.php" class="inline-block px-4 py-2 rounded bg-blue-600 text-white font-semibold hover:bg-blue-700 transition self-start">Discover More</a>
                    </div>
                </div>

                <!-- Actions -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                    <a href="add_book.php" class="bg-blue-50 border border-blue-200 p-8 rounded-lg shadow hover:shadow-lg transition-shadow text-center">
                        <h2 class="text-2xl font-bold text-blue-700 mb-1">Add a New Book</h2>
                        <p class="text-gray-600">Grow your library by adding a book you're willing to swap.</p>
                    </a>
                    <a href="make_exchange.php" class="bg-gray-50 border border-gray-200 p-8 rounded-lg shadow hover:shadow-lg transition-shadow text-center">
                        <h2 class="text-2xl font-bold text-gray-800 mb-1">Make an Exchange</h2>
                        <p class="text-gray-600">Find books to swap and start a new exchange.</p>
                    </a>
                </div>

                <!-- Unified Empty State (if needed) -->
                <?php if ($booksCount == 0 && $newSwapRequests == 0 && $swapsCompleted == 0): ?>
                    <div class="bg-white p-8 rounded-lg shadow flex flex-col items-center text-center max-w-xl mx-auto">
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Your dashboard is empty</h3>
                        <p class="mb-4 text-gray-600">Start by adding a book to share, discover new reads, or wait for swap requests to appear here as you interact with the community.</p>
                        <a href="add_book.php" class="inline-block px-5 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition mt-2">Add Your First Book</a>
                    </div>
                <?php endif; ?>

            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-800 text-white mt-auto">
            <div class="container mx-auto px-6 py-8 text-center text-sm">
                <p class="text-gray-400">&copy; <?php echo date("Y"); ?> Book Exchange. All Rights Reserved.</p>
            </div>
        </footer>
    </div>
</body>
</html>
