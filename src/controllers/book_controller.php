<?php
session_start();
require_once '../config/database.php'; // Our database connection

// Get the action from the URL
$action = $_GET['action'] ?? '';

// --- HANDLE ADDING A NEW BOOK ---
if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {

    // First, check if the user is logged in
    if (!isset($_SESSION['user_id'])) {
        // Not logged in
        header("Location: ../views/login.php?error=must_be_logged_in");
        exit;
    }

    // Get all the data from the form
    $owner_id = $_SESSION['user_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    
    // Use ternary operator for optional fields
    $description = !empty($_POST['description']) ? $_POST['description'] : null;
    $image_url = !empty($_POST['image_url']) ? $_POST['image_url'] : null;

    // --- Validation (Simple) ---
    if (empty($title) || empty($author)) {
        header("Location: ../views/add_book.php?error=missing_fields");
        exit;
    }

    // --- Save to Database ---
    try {
        $sql = "INSERT INTO books (owner_id, title, author, description, image_url) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$owner_id, $title, $author, $description, $image_url]);

        // Success! Redirect them to the 'My Books' page (which we'll build next)
        header("Location: ../views/my_books.php?success=book_added");
        exit;

    } catch (PDOException $e) {
        // Handle database errors
        header("Location: ../views/add_book.php?error=database_error");
        exit;
    }
}

// --- HANDLE DELETING A BOOK ---
elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit;
    }

    $book_id = $_POST['book_id'];
    $user_id = $_SESSION['user_id'];

    // --- !! CRITICAL SECURITY CHECK !! ---
    // First, verify the user actually OWNS this book
    try {
        $stmt = $pdo->prepare("SELECT owner_id FROM books WHERE id = ?");
        $stmt->execute([$book_id]);
        $book = $stmt->fetch();

        if ($book && $book['owner_id'] == $user_id) {
            // Ownership confirmed. Proceed with deletion.
            $delete_stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $delete_stmt->execute([$book_id]);
            
            // Redirect back with a success message
            header("Location: ../views/my_books.php?success=book_deleted");
            exit;
        } else {
            // User does not own this book or book doesn't exist
            header("Location: ../views/my_books.php?error=unauthorized");
            exit;
        }

    } catch (PDOException $e) {
        // Handle database errors
        header("Location: ../views/my_books.php?error=database_error");
        exit;
    }
}

// --- HANDLE EDITING/UPDATING A BOOK ---
elseif ($action == 'edit' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit;
    }

    // Get all the data from the form
    $book_id = $_POST['book_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $description = !empty($_POST['description']) ? $_POST['description'] : null;
    $image_url = !empty($_POST['image_url']) ? $_POST['image_url'] : null;
    $user_id = $_SESSION['user_id'];

    // --- Validation (Simple) ---
    if (empty($book_id) || empty($title) || empty($author)) {
        header("Location: ../views/edit_book.php?id=$book_id&error=missing_fields");
        exit;
    }

    // --- !! CRITICAL SECURITY CHECK !! ---
    // We must verify the user OWNS the book they are trying to edit
    // We do this by including 'owner_id = ?' in the WHERE clause of the UPDATE
    try {
        $sql = "UPDATE books 
                SET title = ?, author = ?, description = ?, image_url = ? 
                WHERE id = ? AND owner_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $author, $description, $image_url, $book_id, $user_id]);

        // Check if any row was actually updated
        if ($stmt->rowCount() > 0) {
            // Success! Redirect them to the 'My Books' page
            header("Location: ../views/my_books.php?success=book_updated");
            exit;
        } else {
            // No rows were updated. This means either the book doesn't exist
            // or (more likely) the user doesn't own it.
            header("Location: ../views/my_books.php?error=unauthorized_or_no_change");
            exit;
        }

    } catch (PDOException $e) {
        // Handle database errors
        header("Location: ../views/edit_book.php?id=$book_id&error=database_error");
        exit;
    }
}

// --- HANDLE A NEW SWAP REQUEST ---
elseif ($action == 'request' && $_SERVER['REQUEST_METHOD'] == 'POST') {

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit;
    }

    // Get all the IDs
    $requesting_user_id = $_SESSION['user_id'];
    $requested_book_id = $_POST['requested_book_id'];
    $offered_book_id = $_POST['offered_book_id'];

    // --- Validation ---
    if (empty($requested_book_id) || empty($offered_book_id)) {
        header("Location: ../views/browse_books.php?error=missing_data");
        exit;
    }
    
    // --- Security Checks ---
    try {
        // 1. Check that the offered book actually belongs to the user
        $stmt_check_owned = $pdo->prepare("SELECT id FROM books WHERE id = ? AND owner_id = ? AND status = 'available'");
        $stmt_check_owned->execute([$offered_book_id, $requesting_user_id]);
        if ($stmt_check_owned->rowCount() == 0) {
            // User is trying to offer a book that isn't theirs or isn't available
            header("Location: ../views/my_books.php?error=invalid_offer");
            exit;
        }

        // 2. Check that the requested book is not owned by the user
        $stmt_check_requested = $pdo->prepare("SELECT id FROM books WHERE id = ? AND owner_id = ?");
        $stmt_check_requested->execute([$requested_book_id, $requesting_user_id]);
        if ($stmt_check_requested->rowCount() > 0) {
            // User is trying to request their own book
            header("Location: ../views/browse_books.php?error=cannot_request_own_book");
            exit;
        }
        
        // 3. Check if a request for this already exists
        $stmt_check_duplicate = $pdo->prepare("SELECT id FROM requests WHERE requested_book_id = ? AND offered_book_id = ? AND status = 'pending'");
        $stmt_check_duplicate->execute([$requested_book_id, $offered_book_id]);
        if ($stmt_check_duplicate->rowCount() > 0) {
            // This exact request is already pending
            header("Location: ../views/dashboard.php?error=request_already_pending");
            exit;
        }

       // --- All checks passed! Insert the request ---NOTIFICATION CODE ADDED BELOW---
        $sql = "INSERT INTO requests (requesting_user_id, requested_book_id, offered_book_id) 
                VALUES (?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$requesting_user_id, $requested_book_id, $offered_book_id]);
        
        // Get the ID of the request we just inserted
        $new_request_id = $pdo->lastInsertId();

        // --- !! NEW NOTIFICATION CODE STARTS HERE !! ---

        // 1. Get the name of the requester
        $requester_name = $_SESSION['user_name'];

        // 2. Get the owner_id and title of the book being requested
        $stmt_book = $pdo->prepare("SELECT owner_id, title FROM books WHERE id = ?");
        $stmt_book->execute([$requested_book_id]);
        $book = $stmt_book->fetch();
        $owner_id = $book['owner_id'];
        $book_title = $book['title'];

        // 3. Create the notification message
        $message = htmlspecialchars($requester_name) . " has requested your book: " . htmlspecialchars($book_title);
        
        // 4. Insert the notification into the database
        $stmt_notify = $pdo->prepare("
            INSERT INTO notifications (user_id, request_id, message) 
            VALUES (?, ?, ?)
        ");
        $stmt_notify->execute([$owner_id, $new_request_id, $message]);

        // --- !! NEW NOTIFICATION CODE ENDS HERE !! ---


        // Success! Redirect them to their dashboard
        header("Location: ../views/dashboard.php?success=request_sent");
        exit;
    } catch (PDOException $e) {
        // Handle database errors
        header("Location: ../views/browse_books.php?error=database_error");
        exit;
    }
}

// --- HANDLE REJECTING A SWAP REQUEST ---
elseif ($action == 'reject_request' && $_SERVER['REQUEST_METHOD'] == 'POST') {

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit;
    }

    $request_id = $_POST['request_id'];
    $user_id = $_SESSION['user_id'];

    try {
        // --- Security Check: Verify user owns the book being requested ---
        $stmt = $pdo->prepare("
            SELECT b.owner_id 
            FROM requests r
            JOIN books b ON r.requested_book_id = b.id
            WHERE r.id = ?
        ");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if ($request && $request['owner_id'] == $user_id) {
            // User confirmed as owner. Proceed with rejection.
            $update_stmt = $pdo->prepare("UPDATE requests SET status = 'rejected' WHERE id = ?");
            $update_stmt->execute([$request_id]);
            
            header("Location: ../views/browse_requests.php?success=request_rejected");
            exit;
        } else {
            // Not the owner
            header("Location: ../views/browse_requests.php?error=unauthorized");
            exit;
        }

    } catch (PDOException $e) {
        header("Location: ../views/browse_requests.php?error=database_error");
        exit;
    }
}

// --- HANDLE ACCEPTING A SWAP REQUEST ---
elseif ($action == 'accept_request' && $_SERVER['REQUEST_METHOD'] == 'POST') {

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../views/login.php");
        exit;
    }

    $request_id = $_POST['request_id'];
    $user_id = $_SESSION['user_id'];

    try {
        // --- Security Check: Verify user owns the requested book ---
        $stmt = $pdo->prepare("
            SELECT b_req.owner_id, r.requested_book_id, r.offered_book_id
            FROM requests r
            JOIN books b_req ON r.requested_book_id = b_req.id
            WHERE r.id = ? AND r.status = 'pending'
        ");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if ($request && $request['owner_id'] == $user_id) {
            // User confirmed as owner. Proceed with acceptance in a TRANSACTION.
            
            $pdo->beginTransaction(); // Start transaction

            // 1. Update the request status to 'accepted'
            $stmt_accept = $pdo->prepare("UPDATE requests SET status = 'accepted' WHERE id = ?");
            $stmt_accept->execute([$request_id]);

            // 2. Update the REQUESTED book (their book) to 'swapped'
            $stmt_update_requested = $pdo->prepare("UPDATE books SET status = 'swapped' WHERE id = ?");
            $stmt_update_requested->execute([$request['requested_book_id']]);

            // 3. Update the OFFERED book to 'swapped'
            $stmt_update_offered = $pdo->prepare("UPDATE books SET status = 'swapped' WHERE id = ?");
            $stmt_update_offered->execute([$request['offered_book_id']]);
            
            // 4. (Optional but recommended) Reject all other pending requests for BOTH books
            $stmt_reject_other_req = $pdo->prepare("
                UPDATE requests SET status = 'rejected' 
                WHERE (requested_book_id = ? OR offered_book_id = ?) 
                AND status = 'pending'
            ");
            $stmt_reject_other_req->execute([$request['requested_book_id'], $request['offered_book_id']]);

            $stmt_reject_other_off = $pdo->prepare("
                UPDATE requests SET status = 'rejected' 
                WHERE (requested_book_id = ? OR offered_book_id = ?) 
                AND status = 'pending'
            ");
            $stmt_reject_other_off->execute([$request['offered_book_id'], $request['requested_book_id']]);


            $pdo->commit(); // Commit all changes

            header("Location: ../views/browse_requests.php?success=request_accepted");
            exit;
            
        } else {
            // Not the owner or request not pending
            header("Location: ../views/browse_requests.php?error=unauthorized_or_request_not_found");
            exit;
        }

    } catch (PDOException $e) {
        $pdo->rollBack(); // Roll back changes on error
        header("Location: ../views/browse_requests.php?error=database_error");
        exit;
    }
}

// --- HANDLE OTHER ACTIONS (like edit, delete, request) IN THE FUTURE ---
// elseif ($action == 'delete') { ... }
// elseif ($action == 'request') { ... }


// If no valid action, redirect to dashboard
else {
    header("Location: ../views/dashboard.php");
    exit;
}
?>