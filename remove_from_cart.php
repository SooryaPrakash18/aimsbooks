<?php
session_start();
include 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Check if cart ID is provided
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $user_id = $_SESSION['user_id'];
    $cart_id = (int)$_GET['id'];

    if (isset($conn) && $conn) {
        // Verify cart item belongs to user
        $sql = "SELECT id FROM cart WHERE id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Delete the cart item
            $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("ii", $cart_id, $user_id);
            $delete_stmt->execute();
            $delete_stmt->close();
        } else {
            error_log("Attempt to delete non-existent or unauthorized cart item: cart_id=$cart_id, user_id=$user_id");
        }
        $stmt->close();
        $conn->close();
    } else {
        error_log("Database connection failed in remove_from_cart.php");
    }
}

// Redirect back to cart.php
header("Location: cart.php");
exit;
?>