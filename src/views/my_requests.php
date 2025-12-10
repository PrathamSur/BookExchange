<?php
session_start();
require_once '../config/database.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Which tab to open?
$defaultTab = isset($_GET['tab']) && $_GET['tab'] === 'outgoing' ? 'outgoing' : 'incoming';

// Success/Error Messages
$message = '';
if (!empty($_GET['success'])) {
    $message = match ($_GET['success']) {
        'request_accepted' => 'Swap accepted! The books are now marked as swapped.',
        'request_rejected' => 'Request rejected successfully.',
        default => ''
    };
}
if (!empty($_GET['error'])) {
    $message = ($_GET['error'] === 'unauthorized')
        ? 'Error: You do not have permission for that action.' : '';
}

// Fetch requests
try {
    // Incoming requests
    $stmt_incoming = $pdo->prepare("
        SELECT 
            r.id AS request_id, r.status,
            u_req.name AS requester_name,
            b_off.title AS offered_title,
            b_req.title AS requested_title
        FROM requests r
        JOIN users u_req ON r.requesting_user_id = u_req.id
        JOIN books b_off ON r.offered_book_id = b_off.id
        JOIN books b_req ON r.requested_book_id = b_req.id
        WHERE b_req.owner_id = ?
        ORDER BY r.status, r.created_at DESC
    ");
    $stmt_incoming->execute([$user_id]);
    $incoming_requests = $stmt_incoming->fetchAll();

    // Outgoing requests
    $stmt_outgoing = $pdo->prepare("
        SELECT 
            r.id AS request_id, r.status,
            u_own.name AS owner_name,
            b_off.title AS offered_title,
            b_req.title AS requested_title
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- TAB SWITCH SCRIPT -->
    <script>
        function showTab(tab) {
            const tabs = ["incoming", "outgoing"];

            tabs.forEach(t => {
                document.getElementById(t).classList.toggle("hidden", t !== tab);
                document.getElementById(`btn-${t}`).classList.toggle("bg-blue-600", t === tab);
                document.getElementById(`btn-${t}`).classList.toggle("text-white", t === tab);
                document.getElementById(`btn-${t}`).classList.toggle("bg-white", t !== tab);
            });
        }

        document.addEventListener("DOMContentLoaded", () => {
            const params = new URLSearchParams(window.location.search);
            const tab = params.get("tab") || "incoming";
            showTab(tab);
        });
    </script>

    <style>
        .nav-link {
            @apply text-sm font-semibold text-gray-600 hover:text-blue-600 transition;
        }
        .status-pill {
            @apply font-bold uppercase text-xs px-3 py-1 rounded-full;
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-800" style="font-family: 'Inter', sans-serif;">

    <div class="min-h-screen flex flex-col">

        <!-- HEADER -->
        <header class="sticky top-0 bg-white/90 backdrop-blur-xl border-b border-gray-200 z-50">
            <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
                <a href="../../index.php" class="text-xl font-bold flex items-center gap-2">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24"><path d="M12 6v12m-6-6h12" /></svg>
                    Book Exchange
                </a>

                <div class="flex items-center gap-6">
                    <a href="browse_requests.php" class="nav-link">Requests</a>
                    <a href="make_exchange.php" class="nav-link">Make Exchange</a>
                    <a href="my_books.php" class="nav-link">My Books</a>

                    <a href="../controllers/auth_controller.php?action=logout"
                        class="px-5 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                        Logout
                    </a>
                </div>
            </nav>
        </header>

        <!-- MAIN -->
        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">

                <h1 class="text-4xl font-bold mb-8">My Requests</h1>

                <!-- TABS -->
                <div class="flex mb-6">
                    <button id="btn-incoming" onclick="showTab('incoming')"
                        class="px-6 py-2 rounded-l-lg bg-blue-600 text-white font-semibold shadow">
                        Incoming
                    </button>

                    <button id="btn-outgoing" onclick="showTab('outgoing')"
                        class="px-6 py-2 rounded-r-lg bg-white border font-semibold">
                        Outgoing
                    </button>
                </div>

                <!-- ALERT MESSAGE -->
                <?php if (!empty($message)): ?>
                    <div class="p-4 mb-6 rounded-lg border 
                        <?php echo isset($_GET['success'])
                            ? 'bg-green-100 border-green-400 text-green-700'
                            : 'bg-red-100 border-red-400 text-red-700'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- INCOMING TAB CONTENT -->
                <div id="incoming" class="space-y-6">

                    <?php if (!$incoming_requests): ?>
                        <div class="p-6 bg-white rounded-lg shadow text-center text-gray-500">
                            No incoming requests yet.
                        </div>
                    <?php else: ?>

                        <?php foreach ($incoming_requests as $req): ?>
                            <div class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition">

                                <p class="text-lg mb-2">
                                    <span class="font-bold text-blue-600"><?php echo htmlspecialchars($req['requester_name']); ?></span>
                                    wants your book:
                                    <strong>"<?php echo htmlspecialchars($req['requested_title']); ?>"</strong>
                                </p>

                                <p class="text-gray-600 mb-4">
                                    Offered in exchange:
                                    <strong><?php echo htmlspecialchars($req['offered_title']); ?></strong>
                                </p>

                                <div class="flex justify-between items-center bg-gray-50 p-4 rounded-lg">

                                    <span class="status-pill 
                                        <?php echo match ($req['status']) {
                                            'pending' => 'bg-yellow-200 text-yellow-800',
                                            'accepted' => 'bg-green-200 text-green-800',
                                            'rejected' => 'bg-red-200 text-red-800',
                                        }; ?>">
                                        <?php echo htmlspecialchars($req['status']); ?>
                                    </span>

                                    <?php if ($req['status'] === 'pending'): ?>
                                        <div class="flex gap-4">

                                            <form method="POST" action="../controllers/book_controller.php?action=reject_request"
                                                  onsubmit="return confirm('Reject this request?');">
                                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                                <button class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600">
                                                    Reject
                                                </button>
                                            </form>

                                            <form method="POST" action="../controllers/book_controller.php?action=accept_request"
                                                  onsubmit="return confirm('Accept this swap?');">
                                                <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                                <button class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600">
                                                    Accept
                                                </button>
                                            </form>

                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </div>

                <!-- OUTGOING TAB CONTENT -->
                <div id="outgoing" class="space-y-6 hidden">

                    <?php if (!$outgoing_requests): ?>
                        <div class="p-6 bg-white rounded-lg shadow text-center text-gray-500">
                            You haven't made any requests yet.
                        </div>
                    <?php else: ?>

                        <?php foreach ($outgoing_requests as $req): ?>
                            <div class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition">

                                <p class="text-lg mb-2">
                                    You requested:
                                    <strong>"<?php echo htmlspecialchars($req['requested_title']); ?>"</strong>
                                </p>

                                <p class="text-gray-600">
                                    From:
                                    <span class="font-bold text-blue-600"><?php echo htmlspecialchars($req['owner_name']); ?></span>
                                </p>

                                <p class="text-gray-600 mt-2">
                                    You offered:
                                    <strong><?php echo htmlspecialchars($req['offered_title']); ?></strong>
                                </p>

                                <div class="bg-gray-50 p-4 mt-4 rounded-lg">
                                    <span class="status-pill 
                                        <?php echo match ($req['status']) {
                                            'pending' => 'bg-yellow-200 text-yellow-800',
                                            'accepted' => 'bg-green-200 text-green-800',
                                            'rejected' => 'bg-red-200 text-red-800',
                                        }; ?>">
                                        <?php echo htmlspecialchars($req['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>
        </main>

        <!-- FOOTER -->
        <footer class="bg-gray-800 text-white mt-auto">
            <div class="container mx-auto px-6 py-8 text-center text-sm text-gray-400">
                © <?php echo date("Y"); ?> Book Exchange. All Rights Reserved.
            </div>
        </footer>

    </div>

</body>
</html>
