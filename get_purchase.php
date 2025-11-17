<?php
session_start();
include 'db.php';

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    echo '<div class="alert alert-danger text-center">Invalid user ID.</div>';
    exit;
}

$user_id = intval($_GET['user_id']);

// Fetch user details to display username
$sql = "SELECT username FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo '<div class="alert alert-danger text-center">User not found.</div>';
    exit;
}

// Fetch orders for the user
$sql = "SELECT id, total_price, shipping_address, contact_number, order_date 
        FROM orders 
        WHERE user_id = ? 
        ORDER BY order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$output = '<h4 class="mb-3">Purchase History for ' . htmlspecialchars($user['username']) . '</h4>';

if ($orders_result->num_rows === 0) {
    $output .= '<p class="text-center text-muted">No purchases found for this user.</p>';
    $stmt->close();
    $conn->close();
    echo $output;
    exit;
}

while ($order = $orders_result->fetch_assoc()) {
    $output .= '<div class="mb-4">';
    $output .= '<h5 class="text-primary">Order #' . htmlspecialchars($order['id']) . ' - ' . date('M j, Y H:i', strtotime($order['order_date'])) . '</h5>';
    $output .= '<p><strong>Total:</strong> ₹' . number_format($order['total_price'], 2) . '</p>';
    $output .= '<p><strong>Shipping Address:</strong> ' . htmlspecialchars($order['shipping_address']) . '</p>';
    $output .= '<p><strong>Contact Number:</strong> ' . htmlspecialchars($order['contact_number']) . '</p>';
    
    // Fetch order items
    $items_sql = "SELECT oi.book_title, oi.price, oi.quantity, b.image_url 
                  FROM order_items oi 
                  JOIN books b ON oi.book_id = b.id 
                  WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param("i", $order['id']);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    $output .= '<table class="table table-bordered table-striped purchases-table">';
    $output .= '<thead class="table-primary"><tr><th>Image</th><th>Book Title</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead>';
    $output .= '<tbody>';
    
    while ($item = $items_result->fetch_assoc()) {
        $imagePath = isset($item['image_url']) ? basename($item['image_url']) : 'default-book.png';
        $fullImagePath = 'image/' . $imagePath;
        $output .= '<tr>';
        $output .= '<td><img src="' . htmlspecialchars($fullImagePath) . '" alt="' . htmlspecialchars($item['book_title']) . '" class="img-fluid" style="max-width: 100px; height: auto;" onerror="this.onerror=null;this.src=\'image/default-book.png\';"></td>';
        $output .= '<td>' . htmlspecialchars($item['book_title']) . '</td>';
        $output .= '<td>₹' . number_format($item['price'], 2) . '</td>';
        $output .= '<td>' . htmlspecialchars($item['quantity']) . '</td>';
        $output .= '<td>₹' . number_format($item['price'] * $item['quantity'], 2) . '</td>';
        $output .= '</tr>';
    }
    
    $output .= '</tbody></table>';
    $output .= '</div>';
    
    $items_stmt->close();
}

echo $output;

$stmt->close();
$conn->close();
?>