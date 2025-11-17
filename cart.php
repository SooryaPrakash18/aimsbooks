<?php
session_start();
include 'db.php';

// Initialize variables
$cart_items = [];
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$total_price = 0;

// Fetch cart items for logged-in user
if ($user_id && isset($conn) && $conn) {
    try {
        $sql = "SELECT c.id, c.book_id, c.book_title, c.price, c.quantity, b.image_url 
                FROM cart c 
                JOIN books b ON c.book_id = b.id 
                WHERE c.user_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Failed to prepare statement');
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $cart_items[] = $row;
            $total_price += $row['price'] * $row['quantity'];
        }
        $stmt->close();
        $conn->close();
    } catch (Exception $e) {
        error_log("Error fetching cart items: " . $e->getMessage());
    }
} else {
    // For non-logged-in users, cart items will be handled client-side via localStorage
    error_log("No user logged in or database connection failed");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - AIMS Publications</title>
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
            overflow-x: hidden;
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

        /* Logo positioned to the left */
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: transform 0.3s ease;
        }

        .logo img {
            height: 70px;
            width: auto;
            object-fit: contain;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .icons {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .icons > * {
            color: white;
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

        .header-2 {
            background: rgba(0,0,0,0.1);
            padding: 0.5rem 0;
        }

        .navbar {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            padding: 15px;
            flex-wrap: wrap;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.6rem 1rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            font-size: 0.9rem;
        }

        .navbar a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -150%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s ease;
        }

        .navbar a:hover::before {
            left: 100%;
        }

        .navbar a:hover {
            background: rgba(46, 204, 113, 0.2);
            color: #2ecc71;
            transform: translateY(-2px);
        }

        /* Mobile Menu Button */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
        }

        /* Bottom Navbar */
        .bottom-navbar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #27ae60;
            padding: 1rem;
            justify-content: space-around;
            z-index: 1000;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
        }

        .bottom-navbar a {
            color: white;
            font-size: 1.2rem;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }

        .bottom-navbar span {
            font-size: 0.7rem;
        }

        /* Cart Container */
        .cart-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
            min-height: 60vh;
        }

        .cart-container h1 {
            text-align: center;
            color: #1e8449;
            margin-bottom: 2rem;
            font-size: 2rem;
        }

        /* Cart Table */
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2rem 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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

        .cart-table .btn {
            background: #27ae60;
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .cart-table .btn:hover {
            background: #1e8449;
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

        .checkout-btn, .continue-shopping-btn {
            display: block;
            width: 200px;
            margin: 1rem auto;
            text-align: center;
            padding: 0.8rem;
            background: #27ae60;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .checkout-btn:hover, .continue-shopping-btn:hover {
            background: #1e8449;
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

        .quantity-control {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            background: #27ae60;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: background 0.3s ease;
        }

        .quantity-btn:hover {
            background: #1e8449;
        }

        .quantity-value {
            min-width: 30px;
            text-align: center;
            font-weight: 500;
        }

        /* Cart Items Grid for Mobile */
        .cart-items-grid {
            display: none;
            gap: 1rem;
            margin: 2rem 0;
        }

        .cart-item-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .cart-item-image {
            text-align: center;
        }

        .cart-item-image img {
            max-width: 100px;
            height: auto;
            object-fit: contain;
        }

        .cart-item-details {
            flex: 1;
            text-align: center;
        }

        .cart-item-details h3 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .cart-item-price {
            color: #27ae60;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .cart-item-total {
            color: #1e8449;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .cart-item-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .modal-content h2 {
            color: #1e8449;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .modal-content p {
            color: #555;
            margin-bottom: 1.5rem;
        }

        .modal-content .btn {
            background: #27ae60;
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
            border: none;
            cursor: pointer;
            margin: 0 0.5rem;
        }

        .modal-content .btn:hover {
            background: #1e8449;
        }

        /* Footer Section */
        .footer {
            background: #333;
            color: white;
            padding: 2rem 5%;
            margin-top: 2rem;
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
                flex-direction: row;
                gap: 1rem;
            }

            .logo img {
                height: 50px;
            }

            .icons > * {
                font-size: 1rem;
            }

            /* Mobile Menu Toggle */
            .menu-toggle {
                display: block;
            }

            /* Mobile Navigation */
            .navbar {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
                padding: 1rem;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                z-index: 999;
            }

            .navbar.active {
                display: flex;
            }

            .navbar a {
                width: 100%;
                text-align: center;
                padding: 1rem;
                border-bottom: 1px solid rgba(255,255,255,0.1);
            }

            .navbar a:last-child {
                border-bottom: none;
            }

            /* Bottom Navbar */
            .bottom-navbar {
                display: flex;
            }

            .cart-container {
                padding: 0 1rem;
                margin: 1rem auto;
            }

            .cart-container h1 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }

            /* Hide table on mobile, show grid */
            .cart-table {
                display: none;
            }

            .cart-items-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .cart-item-card {
                flex-direction: row;
                align-items: center;
                padding: 0.8rem;
            }

            .cart-item-image {
                flex: 0 0 80px;
            }

            .cart-item-image img {
                max-width: 60px;
            }

            .cart-item-details {
                text-align: left;
                flex: 1;
            }

            .cart-item-details h3 {
                font-size: 1rem;
                margin-bottom: 0.3rem;
            }

            .cart-item-actions {
                flex-direction: column;
                gap: 0.5rem;
            }

            .checkout-btn, .continue-shopping-btn {
                width: 100%;
                max-width: 300px;
                margin: 0.5rem auto;
            }

            .total-price {
                text-align: center;
                font-size: 1.2rem;
                margin: 1rem 0;
            }

            .quantity-btn {
                width: 25px;
                height: 25px;
                font-size: 1rem;
            }

            .quantity-value {
                min-width: 25px;
            }
        }

        @media (max-width: 480px) {
            .cart-container h1 {
                font-size: 1.3rem;
            }

            .cart-item-card {
                flex-direction: column;
                text-align: center;
            }

            .cart-item-details {
                text-align: center;
            }

            .cart-item-actions {
                flex-direction: row;
                justify-content: center;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .modal-content h2 {
                font-size: 1.2rem;
            }

            .bottom-navbar span {
                font-size: 0.6rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-1">
            <button class="menu-toggle" id="menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <a href="index.php" class="logo">
                <img src="image/AIMS Publication .png" alt="AIMS Publications Logo">
            </a>

            <div class="icons">
                <a href="cart.php" class="fas fa-shopping-cart"></a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="fas fa-user-circle" title="User Profile">
                        <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Profile'; ?>
                    </a>
                    <a href="logout.php" class="fas fa-sign-out-alt" title="Logout">Logout</a>
                <?php else: ?>
                    <a href="login.html" class="fas fa-user" id="login-btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="header-2">
            <nav class="navbar" id="navbar">
                <a href="index.php">Home</a>
                <a href="ebook.html">E-Book Reader</a>
                <a href="#featured">Category</a>
                <a href="#reviews">Reviews</a>
                <!-- <a href="error.html">Journal</a> -->
                <a href="feedback.html">Feedback</a>
                <a href="contact.php">Contact</a>
            </nav>
        </div>
    </header>

    <!-- Bottom Navbar for Mobile -->
    <nav class="bottom-navbar">
        <a href="index.php">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="ebook.html">
            <i class="fas fa-book"></i>
            <span>E-Book</span>
        </a>
        <a href="#featured">
            <i class="fas fa-list"></i>
            <span>Category</span>
        </a>
        <a href="#reviews">
            <i class="fas fa-comments"></i>
            <span>Reviews</span>
        </a>
        <a href="feedback.html">
            <i class="fas fa-comment-alt"></i>
            <span>Feedback</span>
        </a>
    </nav>

    <!-- Cart Content -->
    <div class="cart-container">
        <h1>Your Cart</h1>
        <div id="cart-content">
            <?php if ($user_id && !empty($cart_items)): ?>
                <!-- Desktop Table View -->
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Book Title</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <?php
                            $imagePath = isset($item['image_url']) ? basename($item['image_url']) : 'book-1.png';
                            $fullImagePath = 'image/' . $imagePath;
                            ?>
                            <tr data-id="<?php echo htmlspecialchars($item['id']); ?>" data-price="<?php echo htmlspecialchars($item['price']); ?>">
                                <td><img src="<?php echo htmlspecialchars($fullImagePath); ?>" alt="<?php echo htmlspecialchars($item['book_title']); ?>" onerror="this.onerror=null;this.src='image/book-1.png';"></td>
                                <td><?php echo htmlspecialchars($item['book_title']); ?></td>
                                <td class="item-price">₹<?php echo htmlspecialchars($item['price']); ?></td>
                                <td>
                                    <div class="quantity-control">
                                        <button class="quantity-btn decrease-btn">-</button>
                                        <span class="quantity-value"><?php echo htmlspecialchars($item['quantity']); ?></span>
                                        <button class="quantity-btn increase-btn">+</button>
                                    </div>
                                </td>
                                <td class="item-total">₹<?php echo htmlspecialchars($item['price'] * $item['quantity']); ?></td>
                                <td><a href="remove_from_cart.php?id=<?php echo htmlspecialchars($item['id']); ?>" class="btn">Remove</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Mobile Grid View -->
                <div class="cart-items-grid">
                    <?php foreach ($cart_items as $item): ?>
                        <?php
                        $imagePath = isset($item['image_url']) ? basename($item['image_url']) : 'book-1.png';
                        $fullImagePath = 'image/' . $imagePath;
                        ?>
                        <div class="cart-item-card" data-id="<?php echo htmlspecialchars($item['id']); ?>" data-price="<?php echo htmlspecialchars($item['price']); ?>">
                            <div class="cart-item-image">
                                <img src="<?php echo htmlspecialchars($fullImagePath); ?>" alt="<?php echo htmlspecialchars($item['book_title']); ?>" onerror="this.onerror=null;this.src='image/book-1.png';">
                            </div>
                            <div class="cart-item-details">
                                <h3><?php echo htmlspecialchars($item['book_title']); ?></h3>
                                <div class="cart-item-price">₹<?php echo htmlspecialchars($item['price']); ?></div>
                                <div class="cart-item-total">₹<?php echo htmlspecialchars($item['price'] * $item['quantity']); ?></div>
                            </div>
                            <div class="cart-item-actions">
                                <div class="quantity-control">
                                    <button class="quantity-btn decrease-btn">-</button>
                                    <span class="quantity-value"><?php echo htmlspecialchars($item['quantity']); ?></span>
                                    <button class="quantity-btn increase-btn">+</button>
                                </div>
                                <a href="remove_from_cart.php?id=<?php echo htmlspecialchars($item['id']); ?>" class="btn">Remove</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-price">Total: ₹<span id="grand-total"><?php echo htmlspecialchars($total_price); ?></span></div>
                <a href="checkout.php" class="btn checkout-btn">Proceed to Checkout</a>
                <a href="index.php" class="btn continue-shopping-btn">Continue Shopping</a>
            <?php else: ?>
                <p class="empty-cart" id="empty-cart-message">Your cart is empty.</p>
                <a href="index.php" class="btn continue-shopping-btn">Continue Shopping</a>
                <a href="checkout.php" class="btn checkout-btn">Proceed to Checkout</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal for non-logged-in users -->
    <div id="login-prompt-modal" class="modal">
        <div class="modal-content">
            <h2>Please Sign In</h2>
            <p>You need to sign in or create an account to proceed to checkout.</p>
            <a href="login.html" class="btn">Sign In</a>
            <button class="btn" onclick="document.getElementById('login-prompt-modal').style.display='none'">Close</button>
        </div>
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

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
            const menuToggle = document.getElementById('menu-toggle');
            const navbar = document.getElementById('navbar');
            
            menuToggle.addEventListener('click', function() {
                navbar.classList.toggle('active');
            });
            
            // Close menu when clicking outside on mobile
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768 && navbar.classList.contains('active')) {
                    if (!navbar.contains(e.target) && !menuToggle.contains(e.target)) {
                        navbar.classList.remove('active');
                    }
                }
            });

            // Check if user is logged in
            const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

            // Handle checkout button for non-logged-in users
            document.querySelectorAll('.checkout-btn').forEach(checkoutBtn => {
                checkoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    console.log('Checkout button clicked, isLoggedIn:', isLoggedIn); // Debug log
                    if (!isLoggedIn) {
                        // Show modal
                        document.getElementById('login-prompt-modal').style.display = 'flex';
                        return;
                    }
                    window.location.href = 'checkout.php';
                });
            });

            // Close modal when clicking outside or on close button
            document.getElementById('login-prompt-modal').addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });

            // Load cart items from localStorage for non-logged-in users
            if (!isLoggedIn) {
                const cart = JSON.parse(localStorage.getItem('cart')) || [];
                const cartContent = document.getElementById('cart-content');
                const emptyCartMessage = document.getElementById('empty-cart-message');
                
                if (cart.length > 0) {
                    let totalPrice = 0;
                    
                    // Desktop table view
                    let cartTable = `
                        <table class="cart-table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Book Title</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    
                    // Mobile grid view
                    let cartGrid = `<div class="cart-items-grid">`;
                    
                    cart.forEach((item, index) => {
                        const imagePath = item.image_url ? 'image/' + item.image_url.split('/').pop() : 'image/book-1.png';
                        const itemTotal = (item.price * item.quantity).toFixed(2);
                        totalPrice += parseFloat(itemTotal);
                        
                        // Desktop table row
                        cartTable += `
                            <tr data-id="${index}" data-price="${item.price}">
                                <td><img src="${imagePath}" alt="${item.title}" onerror="this.onerror=null;this.src='image/book-1.png';"></td>
                                <td>${item.title}</td>
                                <td class="item-price">₹${item.price}</td>
                                <td>
                                    <div class="quantity-control">
                                        <button class="quantity-btn decrease-btn">-</button>
                                        <span class="quantity-value">${item.quantity}</span>
                                        <button class="quantity-btn increase-btn">+</button>
                                    </div>
                                </td>
                                <td class="item-total">₹${itemTotal}</td>
                                <td><button class="btn remove-local-item" data-index="${index}">Remove</button></td>
                            </tr>
                        `;
                        
                        // Mobile grid item
                        cartGrid += `
                            <div class="cart-item-card" data-id="${index}" data-price="${item.price}">
                                <div class="cart-item-image">
                                    <img src="${imagePath}" alt="${item.title}" onerror="this.onerror=null;this.src='image/book-1.png';">
                                </div>
                                <div class="cart-item-details">
                                    <h3>${item.title}</h3>
                                    <div class="cart-item-price">₹${item.price}</div>
                                    <div class="cart-item-total">₹${itemTotal}</div>
                                </div>
                                <div class="cart-item-actions">
                                    <div class="quantity-control">
                                        <button class="quantity-btn decrease-btn">-</button>
                                        <span class="quantity-value">${item.quantity}</span>
                                        <button class="quantity-btn increase-btn">+</button>
                                    </div>
                                    <button class="btn remove-local-item" data-index="${index}">Remove</button>
                                </div>
                            </div>
                        `;
                    });
                    
                    cartTable += `
                            </tbody>
                        </table>
                    `;
                    
                    cartGrid += `</div>`;
                    
                    const cartHTML = cartTable + cartGrid + `
                        <div class="total-price">Total: ₹<span id="grand-total">${totalPrice.toFixed(2)}</span></div>
                        <a href="checkout.php" class="btn checkout-btn">Proceed to Checkout</a>
                        <a href="index.php" class="btn continue-shopping-btn">Continue Shopping</a>
                    `;
                    
                    cartContent.innerHTML = cartHTML;
                    
                    // Update empty cart message visibility
                    if (emptyCartMessage) {
                        emptyCartMessage.style.display = 'none';
                    }
                }
            }

            // Quantity control buttons for both desktop and mobile
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('increase-btn') || e.target.classList.contains('decrease-btn')) {
                    const isMobile = window.innerWidth <= 768;
                    let row, cartId, price, quantityElement, quantity, originalQuantity;
                    
                    if (isMobile) {
                        const card = e.target.closest('.cart-item-card');
                        cartId = card.dataset.id;
                        price = parseFloat(card.dataset.price);
                        quantityElement = card.querySelector('.quantity-value');
                        quantity = parseInt(quantityElement.textContent);
                    } else {
                        row = e.target.closest('tr');
                        cartId = row.dataset.id;
                        price = parseFloat(row.dataset.price);
                        quantityElement = row.querySelector('.quantity-value');
                        quantity = parseInt(quantityElement.textContent);
                    }
                    
                    originalQuantity = quantity; // Store original for potential revert
                    
                    // Update quantity
                    if (e.target.classList.contains('increase-btn')) {
                        quantity++;
                    } else if (e.target.classList.contains('decrease-btn') && quantity > 1) {
                        quantity--;
                    } else {
                        return; // No change if quantity would be invalid
                    }
                    
                    // Optimistically update UI for both views
                    quantityElement.textContent = quantity;
                    
                    if (isMobile) {
                        const card = e.target.closest('.cart-item-card');
                        const newTotal = price * quantity;
                        card.querySelector('.cart-item-total').textContent = '₹' + newTotal.toFixed(2);
                    } else {
                        const newTotal = price * quantity;
                        row.querySelector('.item-total').textContent = '₹' + newTotal.toFixed(2);
                    }
                    
                    updateGrandTotal();
                    
                    // For logged-in users, send AJAX request
                    if (isLoggedIn) {
                        updateCartQuantity(cartId, quantity, isMobile ? e.target.closest('.cart-item-card') : row, originalQuantity, price);
                    } else {
                        // Update localStorage for non-logged-in users
                        updateLocalCartQuantity(cartId, quantity, isMobile ? e.target.closest('.cart-item-card') : row, originalQuantity, price);
                    }
                }
            });

            // Remove items from localStorage for non-logged-in users
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-local-item')) {
                    const index = e.target.dataset.index;
                    let cart = JSON.parse(localStorage.getItem('cart')) || [];
                    cart.splice(index, 1); // Remove item at index
                    localStorage.setItem('cart', JSON.stringify(cart));
                    // Reload page to reflect updated cart
                    window.location.reload();
                }
            });

            function updateGrandTotal() {
                let grandTotal = 0;
                
                // Update for desktop view
                document.querySelectorAll('.item-total').forEach(totalElement => {
                    grandTotal += parseFloat(totalElement.textContent.replace('₹', ''));
                });
                
                // Update for mobile view
                document.querySelectorAll('.cart-item-total').forEach(totalElement => {
                    grandTotal += parseFloat(totalElement.textContent.replace('₹', ''));
                });
                
                document.getElementById('grand-total').textContent = grandTotal.toFixed(2);
            }

            function updateCartQuantity(cartId, quantity, element, originalQuantity, price) {
                const formData = new FormData();
                formData.append('cart_id', cartId);
                formData.append('quantity', quantity);
                
                fetch('update_quantity.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data.success) {
                        // Revert UI changes
                        revertQuantityChange(element, originalQuantity, price);
                        alert(data.message || 'Failed to update quantity. Please try again.');
                    }
                })
                .catch(error => {
                    // Revert UI changes
                    revertQuantityChange(element, originalQuantity, price);
                    console.error('Error updating cart quantity:', error);
                    alert('An error occurred while updating quantity. Please try again.');
                });
            }

            function updateLocalCartQuantity(index, quantity, element, originalQuantity, price) {
                let cart = JSON.parse(localStorage.getItem('cart')) || [];
                if (cart[index]) {
                    cart[index].quantity = quantity;
                    localStorage.setItem('cart', JSON.stringify(cart));
                } else {
                    // Revert UI changes if item not found
                    revertQuantityChange(element, originalQuantity, price);
                    alert('Failed to update quantity. Item not found.');
                }
            }

            function revertQuantityChange(element, originalQuantity, price) {
                const isMobile = window.innerWidth <= 768;
                
                if (isMobile) {
                    element.querySelector('.quantity-value').textContent = originalQuantity;
                    element.querySelector('.cart-item-total').textContent = '₹' + (price * originalQuantity).toFixed(2);
                } else {
                    element.querySelector('.quantity-value').textContent = originalQuantity;
                    element.querySelector('.item-total').textContent = '₹' + (price * originalQuantity).toFixed(2);
                }
                updateGrandTotal();
            }
        });
    </script>
</body>
</html>