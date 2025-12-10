<?php
// --- 1. PHP setup & Data Fetching ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

// Check for unread notifications (for the header)
if (isset($_SESSION['user_id'])) {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt_count->execute([$_SESSION['user_id']]);
    $unread_count = $stmt_count->fetchColumn();
} else {
    // Not logged in, redirect
    header("Location: login.php");
    exit;
}

// Security check
$user_id = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');

// --- Dashboard Data Fetching ---
try {
    // 1. Fetch Stats: Available books count
    $stmt_stats = $pdo->prepare("SELECT COUNT(*) FROM books WHERE owner_id = ? AND status = 'available'");
    $stmt_stats->execute([$user_id]);
    $available_books_count = $stmt_stats->fetchColumn();

    // 2. Fetch recent UNREAD notifications (limit 3)
    $stmt_notifs = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND is_read = FALSE 
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    $stmt_notifs->execute([$user_id]);
    $notifications = $stmt_notifs->fetchAll();

    // 3. Fetch recent PENDING INCOMING requests (limit 3)
    $stmt_incoming = $pdo->prepare("
        SELECT r.id, u.name AS requester_name, b_off.title AS offered_title
        FROM requests r
        JOIN users u ON r.requesting_user_id = u.id
        JOIN books b_req ON r.requested_book_id = b_req.id
        JOIN books b_off ON r.offered_book_id = b_off.id
        WHERE b_req.owner_id = ? AND r.status = 'pending'
        ORDER BY r.created_at DESC
        LIMIT 3
    ");
    $stmt_incoming->execute([$user_id]);
    $incoming_requests = $stmt_incoming->fetchAll();

    // 4. (NEW) Fetch recent PENDING OUTGOING requests (limit 3)
    $stmt_outgoing = $pdo->prepare("
        SELECT r.id, r.status, b_req.title AS requested_title, u_own.name AS owner_name
        FROM requests r
        JOIN books b_req ON r.requested_book_id = b_req.id
        JOIN users u_own ON b_req.owner_id = u_own.id
        WHERE r.requesting_user_id = ? AND r.status = 'pending'
        ORDER BY r.created_at DESC
        LIMIT 3
    ");
    $stmt_outgoing->execute([$user_id]);
    $outgoing_requests = $stmt_outgoing->fetchAll();
} catch (PDOException $e) {
    $error_message = "Database Error: " . $e->getMessage();
}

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
                    <a href="notifications.php" class="relative text-sm font-semibold text-gray-600 hover:text-blue-600 transition">
                        Notifications
                        <?php if ($unread_count > 0): ?>
                            <span class="absolute -top-2 -right-3 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-xs text-white"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">

                <div class="mb-12">
                    <h1 class="text-4xl font-bold text-gray-900">Welcome back, <?php echo $userName; ?>!</h1>
                    <p class="mt-2 text-lg text-gray-600">Here's a summary of your activity.</p>
                </div>

                <?php if (isset($error_message)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6" role="alert">
                        <strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

                    <div class="space-y-8">

                        <div class="bg-white p-6 rounded-lg shadow-lg">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">Your Library</h2>
                            <div class="text-5xl font-extrabold text-blue-600 mb-2">
                                <?php echo $available_books_count; ?>
                            </div>
                            <p class="text-gray-600 mb-4">books available for swapping.</p>
                            <a href="add_book.php" class="inline-block w-full text-center px-4 py-2 bg-green-500 text-white text-sm font-semibold rounded-lg hover:bg-green-600 transition">
                                + Add a New Book
                            </a>
                        </div>

                        <div class="bg-white p-6 rounded-lg shadow-lg">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">Recent Notifications</h2>
                            <div class="space-y-4">
                                <?php if (empty($notifications)): ?>
                                    <p class="text-gray-500">You have no unread notifications.</p>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <a href="notifications.php?read_id=<?php echo $notif['id']; ?>" class="block p-3 rounded-lg hover:bg-gray-100 border border-gray-200">
                                            <p class="font-semibold text-gray-700"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <p class="text-sm text-gray-400 mt-1"><?php echo date('F j, Y, g:i a', strtotime($notif['created_at'])); ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <a href="notifications.php" class="inline-block text-sm text-blue-600 hover:underline mt-4">View all notifications &rarr;</a>
                            </div>
                        </div>

                    </div>

                    <div class="space-y-8">

                        <div class="bg-white p-6 rounded-lg shadow-lg">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">Pending Incoming Requests</h2>
                            <div class="space-y-4">
                                <?php if (empty($incoming_requests)): ?>
                                    <p class="text-gray-500">You have no pending requests for your books.</p>
                                <?php else: ?>
                                    <?php foreach ($incoming_requests as $req): ?>
                                        <div class="p-3 rounded-lg border border-gray-200 flex justify-between items-center">
                                            <div>
                                                <p class="text-gray-700">
                                                    <strong class="text-blue-600"><?php echo htmlspecialchars($req['requester_name']); ?></strong>
                                                    is offering "<?php echo htmlspecialchars($req['offered_title']); ?>"
                                                </p>
                                            </div>
                                            <a href="my_requests.php" class="px-4 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition flex-shrink-0">
                                                View
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <a href="my_requests.php" class="inline-block text-sm text-blue-600 hover:underline mt-4">Manage all incoming requests &rarr;</a>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-lg shadow-lg">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">Your Pending Outgoing Requests</h2>
                            <div class="space-y-4">
                                <?php if (empty($outgoing_requests)): ?>
                                    <p class="text-gray-500">You have no pending outgoing requests.</p>
                                <?php else: ?>
                                    <?php foreach ($outgoing_requests as $req): ?>
                                        <div class="p-3 rounded-lg border border-gray-200">
                                            <div>
                                                <p class="text-gray-700">
                                                    You requested "<?php echo htmlspecialchars($req['requested_title']); ?>"
                                                </p>
                                                <p class="text-sm text-gray-500">
                                                    from <strong class="text-gray-600"><?php echo htmlspecialchars($req['owner_name']); ?></strong>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <a href="my_requests.php?tab=outgoing" class="inline-block text-sm text-blue-600 hover:underline mt-4">
                                    View all outgoing requests →
                                </a>

                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </main>

        <footer class="bg-gray-800 text-white mt-auto">
            <div class="container mx-auto px-6 py-8 text-center text-sm">
                <p class="text-gray-400">&copy; <?php echo date("Y"); ?> Book Exchange. All Rights Reserved.</p>
            </div>
        </footer>

    </div>
</body>

</html>