<?php
session_start();

// Security check: If the user is not logged in, redirect to the login page.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Reader');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Add a New Book — Book Exchange</title>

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
                <div class="max-w-2xl mx-auto bg-white p-8 rounded-lg shadow-lg">

                    <h1 class="text-3xl font-bold text-gray-900 mb-6 text-center">Add Your Book</h1>
                    <p class="text-gray-600 text-center mb-8">Fill in the details for the book you'd like to offer for a swap.</p>

                    <form action="../controllers/book_controller.php?action=add" method="POST">
                        
                        <div class="mb-4">
                            <label for="title" class="block text-gray-700 text-sm font-semibold mb-2">Book Title</label>
                            <input type="text" id="title" name="title"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="e.g., The Great Gatsby" required>
                        </div>

                        <div class="mb-4">
                            <label for="author" class="block text-gray-700 text-sm font-semibold mb-2">Author</label>
                            <input type="text" id="author" name="author"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="e.g., F. Scott Fitzgerald" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="image_url" class="block text-gray-700 text-sm font-semibold mb-2">Book Cover Image URL (Optional)</label>
                            <input type="url" id="image_url" name="image_url"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="https://example.com/cover.jpg">
                        </div>

                        <div class="mb-6">
                            <label for="description" class="block text-gray-700 text-sm font-semibold mb-2">Description (Optional)</label>
                            <textarea id="description" name="description" rows="4"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="e.g., Condition of the book, edition, etc."></textarea>
                        </div>

                        <button type="submit"
                            class="w-full py-3 bg-gradient-to-r from-blue-500 to-teal-400 text-white font-semibold rounded-lg shadow-md hover:opacity-90 transition-opacity">
                            Add Book to My Library
                        </button>
                    </form>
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