<?php
session_start();
require_once '../config/database.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// --- Handle marking as read ---
if (isset($_GET['read_id'])) {
    $notification_id = $_GET['read_id'];
    
    // Mark as read in DB
    $stmt_read = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt_read->execute([$notification_id, $user_id]);
    
    // Redirect to the "My Requests" page
    header("Location: my_requests.php");
    exit;
}

// --- Fetch all notifications for the user ---
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();

} catch (PDOException $e) {
    $error_message = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Notifications — Book Exchange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 text-gray-800" style="font-family: 'Inter', sans-serif;">

    <div class="min-h-screen flex flex-col">

        <header class="sticky top-0 z-50 bg-white/90 backdrop-blur-lg border-b border-gray-200">
            <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
                <a href="../../index.php" class="flex items-center gap-2 text-xl font-bold text-gray-900">
                    <svg class="h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v11.494m-9-5.747h18" /></svg>
                    Book Exchange
                </a>
                <div class="flex items-center gap-6">
                    <a href="browse_requests.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Requests</a>
                    <a href="make_exchange.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Make Exchange</a>
                    <a href="my_books.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">My Books</a>
                    <a href="notifications.php" class="text-sm font-semibold text-blue-600">Notifications</a> <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">
                <h1 class="text-4xl font-bold text-gray-900 mb-8">Notifications</h1>

                <div class="bg-white rounded-lg shadow-lg max-w-3xl mx-auto">
                    <ul class="divide-y divide-gray-200">
                        <?php if (empty($notifications)): ?>
                            <li class="p-6 text-center text-gray-500">You have no notifications.</li>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <li class="<?php echo $notif['is_read'] ? 'bg-gray-50' : 'bg-white font-semibold'; ?>">
                                    <a href="notifications.php?read_id=<?php echo $notif['id']; ?>" class="block p-6 hover:bg-gray-100">
                                        <div class="flex justify-between items-center">
                                            <p class="<?php echo $notif['is_read'] ? 'text-gray-600' : 'text-gray-900'; ?>">
                                                <?php echo htmlspecialchars($notif['message']); ?>
                                            </p>
                                            <?php if (!$notif['is_read']): ?>
                                                <span class="w-3 h-3 bg-blue-500 rounded-full flex-shrink-0"></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-sm text-gray-400 mt-2"><?php echo date('F j, Y, g:i a', strtotime($notif['created_at'])); ?></p>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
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