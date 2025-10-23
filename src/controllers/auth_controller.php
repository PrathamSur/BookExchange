<?php
session_start();
require_once '../config/database.php';
// We will create the User model in the next step
// require_once '../models/User.php';

// Get the action from the URL (e.g., ?action=register)
$action = $_GET['action'] ?? '';

// 1. --- HANDLE REGISTRATION ---
if ($action == 'register' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // --- !! TO-DO: VALIDATION !! ---
    // 1. Check if passwords match
    if ($password !== $confirm_password) {
        // Handle error - redirect back with a message
        header("Location: ../views/signup.php?error=passwords_do_not_match");
        exit;
    }
    
    // 2. Check if email already exists (you'll need a model for this)
    
    // 3. Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // --- !! TO-DO: SAVE TO DATABASE !! ---
    // Here, you would call a function from your User model:
    // User::create($pdo, $name, $email, $hashed_password);

    // For now, let's just use a prepared statement:
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashed_password]);

        // Redirect to login page after successful registration
        header("Location: ../views/login.php?success=registration_complete");
        exit;

    } catch (PDOException $e) {
        // Handle error (e.g., email already exists)
        header("Location: ../views/signup.php?error=email_taken");
        exit;
    }

}

// 2. --- HANDLE LOGIN ---
elseif ($action == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $email = $_POST['email'];
    $password = $_POST['password'];

    // --- !! TO-DO: FIND USER IN DATABASE !! ---
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Check if user exists AND if password is correct
    if ($user && password_verify($password, $user['password'])) {
        
        // Password is correct! Start the session.
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];

        // Redirect to a new "dashboard" page (or back to homepage)
        header("Location: ../views/dashboard.php");// Redirect to main landing page
        exit;

    } else {
        // Invalid credentials
        header("Location: ../views/login.php?error=invalid_credentials");
        exit;
    }

}

// 3. --- HANDLE LOGOUT ---
elseif ($action == 'logout') {
    session_unset();
    session_destroy();
    header("Location: ../../index.php"); // Redirect to main landing page
    exit;
}

// If no valid action is given, just redirect to home
else {
    header("Location: ../../index.php");
    exit;
}
?>