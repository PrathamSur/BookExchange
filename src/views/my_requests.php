<?php
session_start();
require_once '../config/database.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Check for success/error messages
$message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'request_accepted') $message = 'Swap accepted! The books are now marked as swapped.';
    if ($_GET['success'] == 'request_rejected') $message = 'Request rejected successfully.';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] == 'unauthorized') $message = 'Error: You do not have permission for that action.';
}

try {
    // 1. Fetch INCOMING requests (requests for YOUR books)
    $stmt_incoming = $pdo->prepare("
        SELECT 
            r.id AS request_id, r.status,
            u_req.name AS requester_name,
            b_off.title AS offered_title, b_off.author AS offered_author,
            b_req.title AS requested_title, b_req.author AS requested_author
        FROM requests r
        JOIN users u_req ON r.requesting_user_id = u_req.id
        JOIN books b_off ON r.offered_book_id = b_off.id
        JOIN books b_req ON r.requested_book_id = b_req.id
        WHERE b_req.owner_id = ?
        ORDER BY r.status, r.created_at DESC
    ");
    $stmt_incoming->execute([$user_id]);
    $incoming_requests = $stmt_incoming->fetchAll();

    // 2. Fetch OUTGOING requests (requests YOU made)
    $stmt_outgoing = $pdo->prepare("
        SELECT 
            r.id AS request_id, r.status,
            u_own.name AS owner_name,
            b_off.title AS offered_title, b_off.author AS offered_author,
            b_req.title AS requested_title, b_req.author AS requested_author
        FROM requests r
        JOIN books b_req ON r.requested_book_id = b_req.id
        JOIN users u_own ON b_req.owner_id = u_own.id
        JOIN books b_off ON r.offered_book_id = b_off.id
        WHERE r.requesting_user_id = ?
        ORDER BY r.status, r.created_at DESC
    ");
    $stmt_outgoing->execute([$user_id]);
    $outgoing_requests = $stmt_outgoing->fetchAll();

} catch (PDOException $e) {
    $error_message = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>My Requests — Book Exchange</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        // Simple JS for tabbing
        function showTab(tabName) {
            document.getElementById('incoming').style.display = (tabName === 'incoming') ? 'block' : 'none';
            document.getElementById('outgoing').style.display = (tabName === 'outgoing') ? 'block' : 'none';
            document.getElementById('btn-incoming').classList.toggle('bg-blue-600', tabName === 'incoming');
            document.getElementById('btn-incoming').classList.toggle('text-white', tabName === 'incoming');
            document.getElementById('btn-outgoing').classList.toggle('bg-blue-600', tabName === 'outgoing');
            document.getElementById('btn-outgoing').classList.toggle('text-white', tabName === 'outgoing');
        }
    </script>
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
                    <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">
                <h1 class="text-4xl font-bold text-gray-900 mb-8">My Requests</h1>

                <div class="mb-6">
                    <button id="btn-incoming" onclick="showTab('incoming')" class="px-6 py-2 font-semibold rounded-l-lg bg-blue-600 text-white">Incoming</button>
                    <button id="btn-outgoing" onclick="showTab('outgoing')" class="px-6 py-2 font-semibold rounded-r-lg bg-white">Outgoing</button>
                </div>

                <?php if ($message): ?>
                    <div class="border px-4 py-3 rounded relative mb-6 <?php echo isset($_GET['success']) ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?>" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <div id="incoming" class="space-y-6">
                    <?php if (empty($incoming_requests)): ?>
                        <p class="text-gray-500">You have no incoming requests.</p>
                    <?php else: ?>
                        <?php foreach ($incoming_requests as $req): ?>
                            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                                <div class="p-6">
                                    <p class="mb-4">
                                        <strong class="text-blue-600"><?php echo htmlspecialchars($req['requester_name']); ?></strong> wants your book: 
                                        <strong>"<?php echo htmlspecialchars($req['requested_title']); ?>"</strong>
                                    </p>
                                    <p>
                                        In exchange for their book: <strong>"<?php echo htmlspecialchars($req['offered_title']); ?>"</strong>
                                    </p>
                                </div>
                                <div class="bg-gray-50 p-4 flex justify-between items-center">
                                    <div>
                                        Status: <span class="font-bold uppercase text-xs px-2 py-1 rounded-full <?php
                                            if ($req['status'] == 'pending') echo 'bg-yellow-200 text-yellow-800';
                                            if ($req['status'] == 'accepted') echo 'bg-green-200 text-green-800';
                                            if ($req['status'] == 'rejected') echo 'bg-red-200 text-red-800';
                                        ?>"><?php echo htmlspecialchars($req['status']); ?></span>
                                    </div>
                                    <?php if ($req['status'] == 'pending'): ?>
                                        <div class="flex gap-4">
                                            <form action="../controllers/book_controller.php?action=reject_request" method="POST" onsubmit="return confirm('Reject this request?');">
                                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                                <button type="submit" class="px-4 py-2 text-sm bg-red-500 text-white font-semibold rounded-lg hover:bg-red-600">Reject</button>
                                            </form>
                                            <form action="../controllers/book_controller.php?action=accept_request" method="POST" onsubmit="return confirm('Accept this swap? This will mark both books as swapped.');">
                                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                                <button type="submit" class="px-4 py-2 text-sm bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600">Accept</to>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div id="outgoing" style="display: none;" class="space-y-6">
                    <?php if (empty($outgoing_requests)): ?>
                        <p class="text-gray-500">You have not made any requests.</p>
                    <?php else: ?>
                        <?php foreach ($outgoing_requests as $req): ?>
                            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                                <div class="p-6">
                                    <p class="mb-4">
                                        You requested <strong>"<?php echo htmlspecialchars($req['requested_title']); ?>"</strong> from 
                                        <strong class="text-blue-600"><?php echo htmlspecialchars($req['owner_name']); ?></strong>
                                    </p>
                                    <p>
                                        You offered: <strong>"<?php echo htmlspecialchars($req['offered_title']); ?>"</strong>
                                    </p>
                                </div>
                                <div class="bg-gray-50 p-4">
                                    Status: <span class="font-bold uppercase text-xs px-2 py-1 rounded-full <?php
                                            if ($req['status'] == 'pending') echo 'bg-yellow-200 text-yellow-800';
                                            if ($req['status'] == 'accepted') echo 'bg-green-200 text-green-800';
                                            if ($req['status'] == 'rejected') echo 'bg-red-200 text-red-800';
                                    ?>"><?php echo htmlspecialchars($req['status']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        
        <script>
            // Ensure the first tab is shown on page load
            showTab('incoming');
        </script>

        <footer class="bg-gray-800 text-white mt-auto">
             <div class="container mx-auto px-6 py-8 text-center text-sm">
                <p class="text-gray-400">&copy; <?php echo date("Y"); ?> Book Exchange. All Rights Reserved.</p>
            </div>
        </footer>

    </div>
</body>
</html>