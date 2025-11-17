<?php
session_start();
include 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Initialize variables
$user_id = $_SESSION['user_id'];
$cart_items = [];
$total_price = 0;
$user = null;
$success_message = null;
$error_message = null;

// Fetch user details
if (isset($conn) && $conn) {
    $sql = "SELECT username, email, age, contactno, address, role FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Fetch cart items and validate book_id
    $sql = "SELECT c.id, c.book_id, c.book_title, c.price, c.quantity, b.image_url, b.quantity as book_quantity 
            FROM cart c 
            JOIN books b ON c.book_id = b.id 
            WHERE c.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
        $total_price += $row['price'] * $row['quantity'];
    }
    $stmt->close();

    // Check for invalid book_ids (additional safety)
    $invalid_books = [];
    foreach ($cart_items as $item) {
        $sql = "SELECT id FROM books WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item['book_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            $invalid_books[] = htmlspecialchars($item['book_title']);
        }
        $stmt->close();
    }

    // Handle order submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
        $shipping_address = trim($_POST['shipping_address']);
        $contact_number = trim($_POST['contact_number']);

        // Validate input
        if (!empty($invalid_books)) {
            $error_message = "The following books are no longer available: " . implode(", ", $invalid_books) . ". Please remove them from your cart.";
        } elseif (empty($shipping_address) || empty($contact_number)) {
            $error_message = "Please provide both shipping address and contact number.";
        } elseif (empty($cart_items)) {
            $error_message = "Your cart is empty. Please add items to place an order.";
        } else {
            // Start transaction
            $conn->begin_transaction();
            try {
                // Insert order into orders table
                $sql = "INSERT INTO orders (user_id, total_price, shipping_address, contact_number, order_date) 
                        VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("idss", $user_id, $total_price, $shipping_address, $contact_number);
                $stmt->execute();
                $order_id = $conn->insert_id;
                $stmt->close();

                // Insert order items and update book quantities
                foreach ($cart_items as $item) {
                    // Check stock availability
                    if ($item['quantity'] > $item['book_quantity']) {
                        throw new Exception("Insufficient stock for " . htmlspecialchars($item['book_title']) . ". Available: " . $item['book_quantity']);
                    }

                    // Insert into order_items
                    $sql = "INSERT INTO order_items (order_id, book_id, book_title, price, quantity) 
                            VALUES (?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iisdi", $order_id, $item['book_id'], $item['book_title'], $item['price'], $item['quantity']);
                    $stmt->execute();
                    $stmt->close();

                    // Update book quantity
                    $sql = "UPDATE books SET quantity = quantity - ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ii", $item['quantity'], $item['book_id']);
                    $stmt->execute();
                    $stmt->close();
                }

                // Clear cart
                $sql = "DELETE FROM cart WHERE user_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();

                // Commit transaction
                $conn->commit();
                $success_message = "Order placed successfully! Thank you for shopping with AIMS Publications.";
                $cart_items = []; // Clear cart items for display
                $total_price = 0;
            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Error placing order: " . $e->getMessage();
            }
        }
    }
} else {
    $error_message = "Database connection failed.";
    error_log("Database connection failed in checkout.php");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - AIMS Publications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: #f5f5f5;
            line-height: 1.6;
        }

        /* Header Section */
        .header {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-1 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: rgba(255,255,255,0.1);
            flex-wrap: wrap;
        }

        .logo {
            text-decoration: none;
            transition: transform 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo svg {
            height: 60px;
            vertical-align: middle;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .icons {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .icons > * {
            color: rgb(164, 206, 26);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .icons > *:hover {
            background: rgba(46, 204, 113, 0.3);
            color: #2ecc71;
            transform: translateY(-2px);
        }

        /* Checkout Container */
        .checkout-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
        }

        .checkout-container h1 {
            text-align: center;
            color: #1e8449;
            margin-bottom: 2rem;
            font-size: 2rem;
            width: 100%;
        }

        .order-summary, .shipping-form {
            flex: 1;
            min-width: 300px;
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .order-summary h2, .shipping-form h2 {
            color: #1e8449;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        /* Cart Table */
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2rem 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .cart-table th, .cart-table td {
            padding: 1rem;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        .cart-table th {
            background: #2ecc71;
            color: white;
            font-weight: 600;
        }

        .cart-table img {
            max-width: 80px;
            height: auto;
            object-fit: contain;
        }

        .total-price {
            text-align: right;
            font-size: 1.5rem;
            color: #1e8449;
            margin: 1rem 0;
            padding: 1rem;
            background: white;
            border-radius: 5px;
        }

        .empty-cart {
            text-align: center;
            font-size: 1.2rem;
            color: #555;
            margin: 2rem 0;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        /* Shipping Form */
        .shipping-form label {
            display: block;
            margin: 0.5rem 0;
            font-weight: bold;
            color: #333;
        }

        .shipping-form input, .shipping-form textarea {
            width: 100%;
            padding: 0.5rem;
            margin-bottom: 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .shipping-form .btn {
            background: #27ae60;
            color: white;
            padding: 0.8rem;
            border-radius: 5px;
            width: 100%;
            text-align: center;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .shipping-form .btn:hover {
            background: #1e8449;
        }

        /* Success and Error Messages */
        .success-message, .error-message {
            text-align: center;
            font-size: 1.2rem;
            margin: 2rem 0;
            padding: 1rem;
            border-radius: 5px;
            width: 100%;
        }

        .success-message {
            background: #dff0d8;
            color: #3c763d;
        }

        .error-message {
            background: #f2dede;
            color: #a94442;
        }

        .continue-shopping {
            text-align: center;
            margin: 2rem 0;
        }

        .continue-shopping .btn {
            background: #27ae60;
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
            margin: 0 0.5rem;
        }

        .continue-shopping .btn:hover {
            background: #1e8449;
        }

        /* Footer Section */
        .footer {
            background: #333;
            color: white;
            padding: 2rem 5%;
        }

        .footer .box-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .footer .box h3 {
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .footer .box a {
            display: block;
            color: #ddd;
            margin-bottom: 0.5rem;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer .box a:hover {
            color: #2ecc71;
        }

        .footer .map {
            width: 100%;
            max-height: 150px;
            object-fit: cover;
            border-radius: 5px;
        }

        /* Mobile Responsive Styles */
        @media (max-width: 768px) {
            .header-1 {
                padding: 1rem 3%;
            }

            .logo svg {
                height: 50px;
            }

            .icons > * {
                font-size: 1rem;
            }

            .checkout-container {
                padding: 0 1rem;
                flex-direction: column;
            }

            .cart-table {
                display: block;
                overflow-x: auto;
            }

            .cart-table th, .cart-table td {
                font-size: 0.9rem;
                padding: 0.5rem;
            }

            .cart-table img {
                max-width: 60px;
            }

            .continue-shopping .btn {
                width: 100%;
                max-width: 300px;
                margin: 0.5rem 0;
            }

            .total-price {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .checkout-container h1 {
                font-size: 1.5rem;
            }

            .cart-table img {
                max-width: 50px;
            }

            .order-summary, .shipping-form {
                padding: 1rem;
            }

            .order-summary h2, .shipping-form h2 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-1">
            <a href="index.php" class="logo">
                <svg width="280" height="70" viewBox="0 0 280 70" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="35" cy="35" r="32" fill="url(#bgGradient)" opacity="0.1"/>
                    <circle cx="35" cy="35" r="28" fill="url(#logoGradient)" stroke="url(#strokeGradient)" stroke-width="2"/>
                    <path d="M15 25 L25 20 L25 50 L15 45 Z" fill="url(#pageGradient1)" opacity="0.8"/>
                    <path d="M25 20 L35 25 L35 55 L25 50 Z" fill="url(#pageGradient2)"/>
                    <path d="M35 25 L45 20 L45 50 L35 55 Z" fill="url(#pageGradient3)"/>
                    <path d="M45 20 L55 25 L55 45 L45 50 Z" fill="url(#pageGradient1)" opacity="0.8"/>
                    <line x1="20" y1="30" x2="20" y2="40" stroke="#fff" stroke-width="1" opacity="0.6"/>
                    <line x1="30" y1="32" x2="30" y2="42" stroke="#fff" stroke-width="1" opacity="0.8"/>
                    <line x1="40" y1="30" x2="40" y2="42" stroke="#fff" stroke-width="1" opacity="0.8"/>
                    <line x1="50" y1="32" x2="50" y2="40" stroke="#fff" stroke-width="1" opacity="0.6"/>
                    <text x="80" y="30" font-family="Georgia, serif" font-size="24" font-weight="bold" fill="#1e8449">AIMS</text>
                    <text x="80" y="50" font-family="Georgia, serif" font-size="16" font-weight="bold" fill="#1e8449">PUBLICATIONS</text>
                    <circle cx="75" cy="15" r="2" fill="#2ecc71" opacity="0.6"/>
                    <circle cx="85" cy="12" r="1.5" fill="#27ae60" opacity="0.5"/>
                    <circle cx="95" cy="15" r="1" fill="#16a085" opacity="0.6"/>
                    <defs>
                        <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#2ecc71;stop-opacity:1" />
                            <stop offset="50%" style="stop-color:#27ae60;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#1e8449;stop-opacity:1" />
                        </linearGradient>
                        <linearGradient id="bgGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#ecf0f1;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#bdc3c7;stop-opacity:1" />
                        </linearGradient>
                        <linearGradient id="strokeGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#ecf0f1;stop-opacity:0.8" />
                            <stop offset="100%" style="stop-color:#95a5a6;stop-opacity:0.4" />
                        </linearGradient>
                        <linearGradient id="pageGradient1" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" style="stop-color:#ecf0f1;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#bdc3c7;stop-opacity:0.8" />
                        </linearGradient>
                        <linearGradient id="pageGradient2" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" style="stop-color:#ffffff;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#ecf0f1;stop-opacity:0.9" />
                        </linearGradient>
                        <linearGradient id="pageGradient3" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" style="stop-color:#ecf0f1;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#d5dbdb;stop-opacity:0.8" />
                        </linearGradient>
                    </defs>
                </svg>
            </a>
            <div class="icons">
                <div id="search-btn" class="fas fa-search" title="Search"></div>
                <a href="cart.php" class="fas fa-shopping-cart" title="Cart"></a>
                <a href="profile.php" class="fas fa-user-circle" title="User Profile">
                    <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Profile'; ?>
                </a>
                <a href="logout.php" class="fas fa-sign-out-alt" title="Logout">Logout</a>
            </div>
        </div>
        <div class="header-2">
            <nav class="navbar">
                <a href="index.php">Home</a>
                <a href="ebook.html">E-Book Reader</a>
                <a href="#featured">Category</a>
                <a href="#reviews">Reviews</a>
                <a href="error.html">Journal</a>
                <a href="feedback.html">Feedback</a>
                <a href="contact.php">Contact</a>
            </nav>
        </div>
    </header>

    <div class="checkout-container">
        <h1>Checkout</h1>
        <?php if (isset($success_message)): ?>
            <p class="success-message"><?php echo htmlspecialchars($success_message); ?></p>
            <div class="continue-shopping">
                <a href="index.php" class="btn">Continue Shopping</a>
            </div>
        <?php elseif (isset($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
            <div class="continue-shopping">
                <a href="cart.php" class="btn">Update Cart</a>
                <a href="profile.php" class="btn">Update Profile</a>
                <a href="index.php" class="btn">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="order-summary">
                <h2>Order Summary</h2>
                <?php if (!empty($cart_items)): ?>
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Book Title</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <?php
                                $imagePath = isset($item['image_url']) ? basename($item['image_url']) : 'book-1.png';
                                $fullImagePath = 'image/' . $imagePath;
                                ?>
                                <tr>
                                    <td><img src="<?php echo htmlspecialchars($fullImagePath); ?>" alt="<?php echo htmlspecialchars($item['book_title']); ?>" onerror="this.onerror=null;this.src='image/book-1.png';"></td>
                                    <td><?php echo htmlspecialchars($item['book_title']); ?></td>
                                    <td class="item-price">₹<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                    <td class="item-total">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="total-price">Total: ₹<span id="grand-total"><?php echo number_format($total_price, 2); ?></span></div>
                <?php else: ?>
                    <p class="empty-cart">Your cart is empty.</p>
                    <div class="continue-shopping">
                        <a href="index.php" class="btn">Continue Shopping</a>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($cart_items)): ?>
                <div class="shipping-form">
                    <h2>Shipping Details</h2>
                    <form action="checkout.php" method="POST">
                        <label for="shipping_address">Shipping Address</label>
                        <textarea id="shipping_address" name="shipping_address" required><?php echo isset($user['address']) ? htmlspecialchars($user['address']) : ''; ?></textarea>
                        <label for="contact_number">Contact Number</label>
                        <input type="text" id="contact_number" name="contact_number" value="<?php echo isset($user['contactno']) ? htmlspecialchars($user['contactno']) : ''; ?>" required>
                        <button type="submit" name="place_order" class="btn">Place Order</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <section class="footer">
        <div class="box-container">
            <div class="box">
                <h3>our locations</h3>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> India </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> USA </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> Malaysia </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> Singapore </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> UK</a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> China</a>
            </div>
            <div class="box">
                <h3>quick links</h3>
                <a href="./index.php"> <i class="fas fa-arrow-right"></i> home </a>
                <a href="ebook.html"> <i class="fas fa-arrow-right"></i> E-Book Reader </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> Category </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> reviews </a>
                <a href="error.html"> <i class="fas fa-arrow-right"></i> journal </a>
                <a href="./feedback.html"> <i class="fas fa-arrow-right"></i> feedback </a>
            </div>
            <div class="box">
                <h3>extra links</h3>
                <a href="#"> <i class="fas fa-arrow-right"></i> account info </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> ordered items </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> privacy policy </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> payment method </a>
                <a href="#"> <i class="fas fa-arrow-right"></i> our services </a>
            </div>
            <div class="box">
                <h3>contact info</h3>
                <a href="#"> <i class="fas fa-phone"></i> +91 9715778831 </a>
                <a href="#"> <i class="fas fa-phone"></i> +91 8940193275</a>
                <a href="#"> <i class="fas fa-envelope"></i> soorya971577@gmail.com </a>
                <a href="#"> <i class="fas fa-envelope"></i> aimspublications@gmail.com </a>
                <img src="image/worldmap.png" class="map" alt="World Map">
            </div>
        </div>
    </section>
</body>
</html>