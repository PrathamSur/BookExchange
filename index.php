<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Use __DIR__ to make the path more reliable
require_once __DIR__ . '/src/config/database.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$unread_count = 0; // Default to 0 for guests

// Check for unread notifications ONLY if logged in
if ($isLoggedIn) {
    // Make sure the $pdo variable exists from your database.php
    if (isset($pdo)) {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt_count->execute([$_SESSION['user_id']]);
        $unread_count = $stmt_count->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Book Exchange — Swap Books You Own for Stories You Want</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        .fade-up {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }

        .fade-up.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>

<body class="bg-white text-gray-800" style="font-family: 'Inter', sans-serif;">

    <header id="site-header" class="sticky top-0 z-50 bg-white/90 backdrop-blur-lg border-b border-gray-200">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="#home" class="flex items-center gap-2 text-xl font-bold text-gray-900">
                <svg class="h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v11.494m-9-5.747h18" />
                </svg>
                Book Exchange
            </a>

            <?php if ($isLoggedIn): ?>
                <div class="hidden md:flex items-center gap-6">
                    <a href="src/views/browse_requests.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Requests</a>
                    <a href="src/views/make_exchange.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">Make Exchange</a>
                    <a href="src/views/my_books.php" class="text-sm font-semibold text-gray-600 hover:text-blue-600 transition">My Books</a>
                    <a href="src/views/notifications.php" class="relative text-sm font-semibold text-gray-600 hover:text-blue-600 transition">
                        Notifications
                        <?php if ($unread_count > 0): ?>
                            <span class="absolute -top-2 -right-3 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-xs text-white"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="src/controllers/auth_controller.php?action=logout" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Logout</a>
                </div>
            <?php else: ?>
                <div class="hidden md:flex items-center space-x-8 text-sm font-medium">
                    <a href="#features" class="text-gray-600 hover:text-blue-600 transition">Features</a>
                    <a href="#how" class="text-gray-600 hover:text-blue-600 transition">How it Works</a>
                    <a href="#testimonials" class="text-gray-600 hover:text-blue-600 transition">Testimonials</a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="src/views/login.php" class="px-5 py-2 text-sm text-gray-800 font-semibold hover:text-blue-600 transition">Sign in</a>
                    <a href="src/views/signup.php" class="px-5 py-2 text-sm bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition">Sign Up</a>
                </div>
            <?php endif; ?>
        </nav>
    </header>

    <main>

        <section id="home" class="relative">
            <div class="container mx-auto px-6 py-20 md:py-28 grid md:grid-cols-2 gap-12 items-center">
                <div class="text-center md:text-left space-y-6">
                    <h1 class="text-4xl md:text-6xl font-extrabold text-gray-900 leading-tight">Swap the books you've read for the stories you crave.</h1>
                    <p class="text-lg text-gray-600 max-w-xl mx-auto md:mx-0">Join a community of readers. List your books, discover new titles, and trade your way to an endless library. It's simple, sustainable, and free.</p>

                    <div class="mt-8 flex justify-center md:justify-start gap-4">
                        <a href="<?php echo $isLoggedIn ? 'src/views/dashboard.php' : 'src/views/signup.php'; ?>" class="px-8 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-md hover:bg-blue-700 transition-transform transform hover:scale-105">
                            Get Started for Free
                        </a>
                    </div>
                </div>

                <div>
                    <img
                        src="https://bullittcounty.librarycalendar.com/sites/default/files/styles/large/public/2023-08/calendar-Book%20Exchange_0.jpg"
                        
                        sizes="(max-width: 768px) 100vw, 50vw"
                        alt="ffasfafasfasf"
                        class="rounded-lg shadow-2xl max-w-full h-auto" />
                </div>
            </div>
        </section>

        <section id="features" class="py-20 bg-gray-50">
            <div class="container mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Why You'll Love It</h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto mb-16">Everything you need to build your dream library, one swap at a time.</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                    <div class="fade-up space-y-4">
                        <div class="flex justify-center mb-4">
                            <div class="flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 text-blue-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                </svg>
                            </div>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">List Your Library</h3>
                        <p class="text-gray-600">Easily add books you're willing to trade. Build a virtual shelf for others to discover.</p>
                    </div>

                    <div class="fade-up space-y-4">
                        <div class="flex justify-center mb-4">
                            <div class="flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 text-blue-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">Discover New Reads</h3>
                        <p class="text-gray-600">Browse thousands of books listed by readers near you or across the country.</p>
                    </div>

                    <div class="fade-up space-y-4">
                        <div class="flex justify-center mb-4">
                            <div class="flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 text-blue-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h.01M12 7h.01M16 7h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                            </div>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">Swap Securely</h3>
                        <p class="text-gray-600">Our messaging system lets you coordinate swaps safely and agree on the details.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="how" class="fade-up py-24">
            <div class="container mx-auto px-6">
                <div class="text-center mb-16">
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-900">Start Swapping in Minutes</h2>
                    <p class="mt-3 text-lg text-gray-600">Three simple steps to your next great read.</p>
                </div>

                <div class="relative max-w-2xl mx-auto">
                    <div class="absolute left-5 top-5 h-full w-0.5 bg-blue-200" aria-hidden="true"></div>
                    <div class="space-y-12">
                        <div class="relative flex items-start">
                            <div class="flex-shrink-0 z-10">
                                <div class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-600 text-white font-bold">1</div>
                            </div>
                            <div class="ml-6">
                                <h3 class="text-lg font-bold text-gray-800">Create Your Profile</h3>
                                <p class="mt-1 text-gray-600">Sign up and add the books you're ready to part with to your virtual shelf.</p>
                            </div>
                        </div>

                        <div class="relative flex items-start">
                            <div class="flex-shrink-0 z-10">
                                <div class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-600 text-white font-bold">2</div>
                            </div>
                            <div class="ml-6">
                                <h3 class="text-lg font-bold text-gray-800">Find & Request</h3>
                                <p class="mt-1 text-gray-600">Browse the community library. When you find a book you want, send a swap request.</p>
                            </div>
                        </div>

                        <div class="relative flex items-start">
                            <div class="flex-shrink-0 z-10">
                                <div class="flex items-center justify-center h-10 w-10 rounded-full bg-blue-600 text-white font-bold">3</div>
                            </div>
                            <div class="ml-6">
                                <h3 class="text-lg font-bold text-gray-800">Agree & Exchange</h3>
                                <p class="mt-1 text-gray-600">Chat with the other user to arrange the details. Swap by mail or meet up locally.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="testimonials" class="fade-up py-20 bg-gray-50">
            <div class="container mx-auto px-6">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 text-center mb-12">Loved by Readers Like You</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <p class="text-gray-600 mb-4">"I've saved so much money and discovered amazing authors I never would have tried otherwise. This platform is a game-changer for book lovers!"</p>
                        <div class="font-semibold text-gray-800">- Sarah J.</div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <p class="text-gray-600 mb-4">"The process is incredibly simple. I listed my old textbooks and swapped them for some great fiction. Highly recommend."</p>
                        <div class="font-semibold text-gray-800">- Michael B.</div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md">
                        <p class="text-gray-600 mb-4">"A fantastic way to declutter my shelves and refresh my reading list without spending a dime. The community is friendly and responsive."</p>
                        <div class="font-semibold text-gray-800">- Emily R.</div>
                    </div>
                </div>
            </div>
        </section>

        <section id="cta" class="fade-up bg-white">
            <div class="container mx-auto px-6 py-24 text-center">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900">Ready to Start Your Next Chapter?</h2>
                <p class="mt-3 text-lg text-gray-600 max-w-2xl mx-auto">Create your free account today and join a community dedicated to sharing stories.</p>
                <div class="mt-8">
                    <a href="<?php echo $isLoggedIn ? 'src/views/dashboard.php' : 'src/views/signup.php'; ?>" class="px-10 py-4 text-lg bg-blue-600 text-white font-semibold rounded-lg shadow-lg hover:bg-blue-700 transition-transform transform hover:scale-105">
                        Join the Community
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-gray-800 text-white">
        <div class="container mx-auto px-6 py-8">
            <div class="flex flex-col sm:flex-row justify-between items-center text-sm">
                <p class="text-gray-400">&copy; <span id="year"></span> Book Exchange. All Rights Reserved.</p>
                <div class="flex items-center space-x-6 mt-4 sm:mt-0 font-medium">
                    <a href="#features" class="text-gray-300 hover:text-white">Features</a>
                    <a href="#how" class="text-gray-300 hover:text-white">How it works</a>
                    <a href="#testimonials" class="text-gray-300 hover:text-white">Testimonials</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Set current year in footer
        document.getElementById('year').textContent = new Date().getFullYear();

        // Animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, {
                threshold: 0.1
            });

            document.querySelectorAll('.fade-up').forEach(elem => {
                observer.observe(elem);
            });
        });
    </script>
</body>

</html>