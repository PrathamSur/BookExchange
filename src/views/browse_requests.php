<?php
session_start();
require_once '../config/database.php';

// Security check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');

// Check for success/error messages from accept/reject actions
$message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'request_accepted') $message = 'Swap accepted! The books are now marked as swapped.';
    if ($_GET['success'] == 'request_rejected') $message = 'Request rejected successfully.';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] == 'unauthorized') $message = 'Error: You do not have permission for that action.';
    if ($_GET['error'] == 'database_error') $message = 'A database error occurred.';
}

// Fetch all PENDING requests made FOR the logged-in user's books
try {
    $sql = "
        SELECT 
            req.id AS request_id,
            req.created_at AS request_date,
            
            -- Requesting User Info
            req_user.name AS requester_name,
            
            -- The book they are OFFERING
            offered_book.title AS offered_book_title,
            offered_book.author AS offered_book_author,
            offered_book.image_url AS offered_book_image,
            
            -- The book they WANT (which you own)
            requested_book.title AS requested_book_title,
            requested_book.author AS requested_book_author,
            requested_book.image_url AS requested_book_image
            
        FROM 
            requests AS req
        JOIN 
            users AS req_user ON req.requesting_user_id = req_user.id
        JOIN 
            books AS offered_book ON req.offered_book_id = offered_book.id
        JOIN 
            books AS requested_book ON req.requested_book_id = requested_book.id
        WHERE 
            requested_book.owner_id = ? AND req.status = 'pending'
        ORDER BY 
            req.created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $requests = $stmt->fetchAll();

} catch (PDOException $e) {
    $requests = [];
    $error_message = "Failed to fetch requests: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Incoming Requests — Book Exchange</title>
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
                    <a href="browse_requests.php" class="text-sm font-semibold text-blue-600 hover:text-blue-600 transition">Requests</a>
                    <a href="make_exchange.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Make Exchange</a>
                    <a href="my_books.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">My Books</a>
                    <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">

                <div class="mb-12">
                    <h1 class="text-4xl font-bold text-gray-900">Incoming Swap Requests</h1>
                    <p class="mt-2 text-lg text-gray-600">Review requests from other users who want your books.</p>
                </div>

                <?php if ($message): ?>
                    <div class="border px-4 py-3 rounded relative mb-6 <?php echo isset($_GET['success']) ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?>" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6" role="alert">
                        <strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>


                <div class="space-y-8">
                    
                    <?php if (empty($requests)): ?>
                        <p class="text-gray-500 text-center text-lg py-12">You have no pending requests for your books.</p>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                                <div class="p-6">
                                    <p class="text-sm text-gray-500 mb-4">
                                        <strong class="text-blue-600"><?php echo htmlspecialchars($req['requester_name']); ?></strong> 
                                        wants to make a swap (sent on <?php echo date('F j, Y', strtotime($req['request_date'])); ?>)
                                    </p>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-3 items-center gap-6">
                                        
                                        <div class="flex flex-col items-center text-center">
                                            <h3 class="font-semibold text-gray-700 mb-2">They are offering:</h3>
                                            <?php if (!empty($req['offered_book_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($req['offered_book_image']); ?>" alt="Cover" class="w-24 h-36 object-cover rounded shadow-md">
                                            <?php else: ?>
                                                <div class="w-24 h-36 bg-gray-200 rounded shadow-md flex items-center justify-center"><span class="text-gray-500 text-xs">No Image</span></div>
                                            <?php endif; ?>
                                            <p class="font-bold text-gray-800 mt-3"><?php echo htmlspecialchars($req['offered_book_title']); ?></p>
                                            <p class="text-sm text-gray-500">by <?php echo htmlspecialchars($req['offered_book_author']); ?></p>
                                        </div>
                                        
                                        <div class="flex justify-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16l-4-4m0 0l4-4m-4 4h18" />
                                            </svg>
                                        </div>

                                        <div class="flex flex-col items-center text-center">
                                            <h3 class="font-semibold text-gray-700 mb-2">For your book:</h3>
                                            <?php if (!empty($req['requested_book_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($req['requested_book_image']); ?>" alt="Cover" class="w-24 h-36 object-cover rounded shadow-md">
                                            <?php else: ?>
                                                <div class="w-24 h-36 bg-gray-200 rounded shadow-md flex items-center justify-center"><span class="text-gray-500 text-xs">No Image</span></div>
                                            <?php endif; ?>
                                            <p class="font-bold text-gray-800 mt-3"><?php echo htmlspecialchars($req['requested_book_title']); ?></p>
                                            <p class="text-sm text-gray-500">by <?php echo htmlspecialchars($req['requested_book_author']); ?></p>
                                        </div>

                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 p-4 flex justify-end gap-4">
                                    <form action="../controllers/book_controller.php?action=reject_request" method="POST" onsubmit="return confirm('Are you sure you want to reject this request?');">
                                        <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                        <button type="submit" class="px-5 py-2 text-sm bg-red-500 text-white font-semibold rounded-lg hover:bg-red-600 transition">
                                            Reject
                                        </button>
                                    </form>
                                    <form action="../controllers/book_controller.php?action=accept_request" method="POST" onsubmit="return confirm('Are you sure you want to accept this swap? This action cannot be undone.');">
                                        <input type="hidden" name="request_id" value="<?php echo $req['request_id']; ?>">
                                        <button type="submit" class="px-5 py-2 text-sm bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600 transition">
                                            Accept
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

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