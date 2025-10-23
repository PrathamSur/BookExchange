<?php
session_start();
require_once '../config/database.php';

// Security check: Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=must_be_logged_in_to_request");
    exit;
}
$user_id = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');

try {
    // 1. Fetch all books the user WANTS (not owned by them)
    $stmt_want = $pdo->prepare("
        SELECT b.id, b.title, b.author, u.name AS owner_name
        FROM books b
        JOIN users u ON b.owner_id = u.id
        WHERE b.status = 'available' AND b.owner_id != ?
        ORDER BY b.title
    ");
    $stmt_want->execute([$user_id]);
    $books_to_request = $stmt_want->fetchAll();

    // 2. Fetch all books the user OWNS (to offer)
    $stmt_owned = $pdo->prepare("
        SELECT id, title, author 
        FROM books 
        WHERE owner_id = ? AND status = 'available'
        ORDER BY title
    ");
    $stmt_owned->execute([$user_id]);
    $owned_books = $stmt_owned->fetchAll();

} catch (PDOException $e) {
    // Handle database error
    $error = "Database error: " . $e->getMessage();
    $books_to_request = [];
    $owned_books = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Make an Exchange — Book Exchange</title>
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
                <div class="max-w-2xl mx-auto bg-white p-8 rounded-lg shadow-lg">

                    <h1 class="text-3xl font-bold text-gray-900 mb-6 text-center">Make an Exchange Request</h1>
                    
                    <?php if (isset($error)): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6" role="alert">
                            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- This form sends the data to the controller action we already built -->
                    <form action="../controllers/book_controller.php?action=request" method="POST">

                        <!-- 1. The book they WANT -->
                        <div class="mb-6">
                            <label for="requested_book_id" class="block text-gray-700 text-lg font-semibold mb-3">1. Select the book you want:</label>
                            
                            <?php if (empty($books_to_request)): ?>
                                <p class="text-gray-500">There are currently no books available from other users.</p>
                            <?php else: ?>
                                <select id="requested_book_id" name="requested_book_id"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                    <option value="" disabled selected>Select a book...</option>
                                    <?php foreach ($books_to_request as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['title']); ?> 
                                            (by <?php echo htmlspecialchars($book['author']); ?>)
                                            - Owned by <?php echo htmlspecialchars($book['owner_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <!-- 2. The book they OFFER -->
                        <div class="mb-8">
                            <label for="offered_book_id" class="block text-gray-700 text-lg font-semibold mb-3">2. Select one of your books to offer:</label>
                            
                            <?php if (empty($owned_books)): ?>
                                <p class_=("text-red-600">You have no available books to offer for a swap.</p>
                                <p class="mt-2 text-gray-600">Please <a href="add_book.php" class="text-blue-600 hover:underline">add a book</a> to your library before you can make a request.</p>
                            <?php else: ?>
                                <select id="offered_book_id" name="offered_book_id"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                    <option value="" disabled selected>Select one of your books...</option>
                                    <?php foreach ($owned_books as $book): ?>
                                        <option value="<?php echo $book['id']; ?>">
                                            <?php echo htmlspecialchars($book['title']); ?> (by <?php echo htmlspecialchars($book['author']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>

                        <!-- 3. Submit Button -->
                        <!-- Only show the button if the user can actually make a request -->
                        <?php if (!empty($books_to_request) && !empty($owned_books)): ?>
                            <button type="submit"
                                class="w-full py-3 bg-gradient-to-r from-blue-500 to-teal-400 text-white font-semibold rounded-lg shadow-md hover:opacity-90 transition-opacity">
                                Send Swap Request
                            </button>
                        <?php elseif (empty($owned_books)): ?>
                            <button type="button"
                                class="w-full py-3 bg-gray-300 text-gray-500 font-semibold rounded-lg cursor-not-allowed" disabled>
                                You must add a book to offer
                            </button>
                        <?php else: ?>
                             <button type="button"
                                class="w-full py-3 bg-gray-300 text-gray-500 font-semibold rounded-lg cursor-not-allowed" disabled>
                                No books available to request
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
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