<?php
session_start();
require_once '../config/database.php';

// Security check: If the user is not logged in, redirect to the login page.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');

// Check for any success messages from the URL (e.g., after adding a book)
$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'book_added') {
        $success_message = "Your book has been added successfully!";
    }
    if ($_GET['success'] == 'book_deleted') {
        $success_message = "Your book has been deleted.";
    }
    
    if ($_GET['success'] == 'book_updated') {
        $success_message = "Your book has been updated successfully!";
    }
}

// Fetch all books owned by the currently logged-in user
try {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE owner_id = ? ORDER BY added_at DESC");
    $stmt->execute([$user_id]);
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $books = [];
    $error = "Error fetching books: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>My Books — Book Exchange</title>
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
                    <a href="../controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            </nav>
        </header>

        <main class="flex-grow">
            <div class="container mx-auto px-6 py-12">
                
                <div class="flex justify-between items-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-900">My Book Library</h1>
                    <a href="add_book.php" class="px-5 py-2 bg-green-500 text-white font-semibold rounded-lg hover:bg-green-600 transition">
                        + Add New Book
                    </a>
                </div>

                <?php if ($success_message): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                        <span class="block sm:inline"><?php echo $success_message; ?></span>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-lg shadow-lg p-6">
                    <?php if (empty($books)): ?>
                        <div class="text-center py-12">
                            <p class="text-gray-500 text-lg">You haven't added any books to your library yet.</p>
                            <a href="add_book.php" class="mt-4 inline-block text-blue-600 hover:underline font-semibold">Add your first book!</a>
                        </div>
                    <?php else: ?>
                        <ul class="divide-y divide-gray-200">
                            <?php foreach ($books as $book): ?>
                                <li class="py-6 flex flex-col md:flex-row gap-6 items-start">
                                    
                                    <?php if (!empty($book['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($book['image_url']); ?>" alt="Cover of <?php echo htmlspecialchars($book['title']); ?>" class="w-32 h-48 object-cover rounded shadow-md flex-shrink-0">
                                    <?php else: ?>
                                        <div class="w-32 h-48 bg-gray-200 rounded shadow-md flex-shrink-0 flex items-center justify-center">
                                            <span class="text-gray-500 text-sm">No Image</span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-grow">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($book['title']); ?></h2>
                                                <p class="text-md text-gray-600 mb-2">by <?php echo htmlspecialchars($book['author']); ?></p>
                                            </div>
                                            <span class="px-3 py-1 text-xs font-bold uppercase rounded-full <?php echo $book['status'] == 'available' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                <?php echo htmlspecialchars($book['status']); ?>
                                            </span>
                                        </div>
                                        <p class="text-gray-600 mt-2 text-sm"><?php echo nl2br(htmlspecialchars($book['description'] ?? 'No description provided.')); ?></p>
                                    </div>

                                    <div class="flex flex-shrink-0 gap-3 mt-4 md:mt-0">
                                        <a href="edit_book.php?id=<?php echo $book['id']; ?>" class="px-4 py-2 text-sm bg-gray-200 text-gray-800 font-semibold rounded-lg hover:bg-gray-300">Edit</a>
                                        
                                        <form action="../controllers/book_controller.php?action=delete" method="POST" onsubmit="return confirm('Are you sure you want to delete this book?');">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <button type="submit" class="px-4 py-2 text-sm bg-red-500 text-white font-semibold rounded-lg hover:bg-red-600">Delete</button>
                                        </form>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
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