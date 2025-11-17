<?php
// Start session
session_start();

// Add error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize variables
$books = [];
$conn = null;

// Include database connection with error handling
if (file_exists('db.php')) {
    include 'db.php';
    
    // Check if connection was successful
    if (isset($conn) && $conn) {
        // Fetch all books from database
        $sql = "SELECT * FROM books ORDER BY id DESC";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $books[] = $row;
            }
        }

        // Handle add to cart via POST request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
            header('Content-Type: application/json');
            if (isset($_SESSION['user_id'])) {
                // User is logged in, store in database
                $user_id = $_SESSION['user_id'];
                $book_id = $_POST['book_id'];
                $book_title = $_POST['title'];
                $book_price = $_POST['price'];
                
                // Check if item already exists in cart
                $sql = "SELECT * FROM cart WHERE user_id = ? AND book_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $user_id, $book_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    // Update quantity
                    $sql = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND book_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ii", $user_id, $book_id);
                    $stmt->execute();
                } else {
                    // Insert new item
                    $sql = "INSERT INTO cart (user_id, book_id, book_title, price, quantity) VALUES (?, ?, ?, ?, 1)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iisd", $user_id, $book_id, $book_title, $book_price);
                    $stmt->execute();
                }
                $stmt->close();
                echo json_encode(['status' => 'success', 'message' => $book_title . ' added to cart']);
            } else {
                // User not logged in, rely on client-side localStorage
                echo json_encode(['status' => 'local', 'message' => 'Added to local cart']);
            }
            $conn->close();
            exit;
        }
        $conn->close();
    } else {
        // Log error or handle connection failure
        error_log("Database connection failed in index.php");
    }
} else {
    // Handle missing db.php file
    error_log("Database configuration file not found in index.php");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIMS Publications</title>

    <link rel="stylesheet" href="https://unpkg.com/swiper@7/swiper-bundle.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">

    <link rel="apple-touch-icon" sizes="180x180" href="favicon_io/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon_io/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon_io/favicon-16x16.png">
    <link rel="manifest" href="favicon_io/site.webmanifest">
    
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
            padding: 0.8rem 5%;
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

        .logo span {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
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

        /* Dropdown styles */
        .navbar {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar a {
            text-decoration: none;
            color: white;
            padding: 10px;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropbtn {
            text-decoration: none;
            color: white;
            padding: 10px;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }

        .arrow {
            display: inline-block;
            width: 0;
            height: 0;
            margin-left: 5px;
            border-left: 5px solid transparent;
            border-right: 5px solid transparent;
            border-top: 5px solid white;
            transition: transform 0.2s ease;
        }

        .dropdown:hover .arrow {
            transform: rotate(180deg);
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #18b609ff;
            min-width: 160px;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            z-index: 1;
            border-radius: 5px;
            overflow: hidden;
        }

        .dropdown-content a {
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: background-color 0.3s;
        }

        .dropdown-content a:hover {
            background-color: #f1f1f1;
        }

        .dropdown:hover .dropdown-content {
            display: block;
        }

        .dropdown:hover .dropbtn {
            background-color: rgba(46, 204, 113, 0.2);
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
            z-index: 1002;
        }

        /* Mobile Sidebar */
        .mobile-sidebar {
            position: fixed;
            left: -300px;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(180deg, #27ae60 0%, #2ecc71 100%);
            z-index: 1001;
            transition: left 0.3s ease;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.3);
        }

        .mobile-sidebar.active {
            left: 0;
        }

        .sidebar-header {
            padding: 1.5rem;
            background: rgba(0,0,0,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .sidebar-header h3 {
            color: white;
            font-size: 1.3rem;
        }

        .sidebar-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .sidebar-menu {
            padding: 1rem 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }

        .sidebar-menu a i {
            margin-right: 1rem;
            font-size: 1.2rem;
            width: 25px;
        }

        .sidebar-submenu {
            background: rgba(0,0,0,0.1);
            padding-left: 2rem;
        }

        .sidebar-submenu a {
            padding: 0.8rem 1.5rem;
            font-size: 0.9rem;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            display: none;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
        }

        /* Bottom Navbar */
        .bottom-navbar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #27ae60;
            padding: 0.8rem 0.5rem;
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
            padding: 0.3rem;
        }

        .bottom-navbar span {
            font-size: 0.7rem;
        }

        /* Login Form */
        .login-form-container {
            position: fixed;
            top: 0;
            right: -100%;
            width: 100%;
            max-width: 400px;
            height: 100%;
            background: white;
            z-index: 1001;
            transition: right 0.3s ease;
            padding: 2rem;
        }

        .login-form-container.active {
            right: 0;
        }

        .login-form-container form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .login-form-container .box {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        #close-login-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Home Section */
        .home {
            padding: 2rem 5%;
            background: linear-gradient(135deg, #f5f5f5, #e0e0e0);
        }

        .home .row {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            align-items: center;
        }

        .home .content {
            flex: 1 1 300px;
        }

        .home .books-slider {
            flex: 1 1 300px;
        }

        .books-slider .swiper-slide img {
            width: 100%;
            max-height: 200px;
            object-fit: contain;
        }

        .stand {
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            display: block;
        }

        /* Icons Section */
        .icons-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            padding: 2rem 5%;
            background: white;
        }

        .icons-container .icons {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 10px;
            background: #f9f9f9;
        }

        .icons-container i {
            font-size: 2rem;
            color: #27ae60;
        }

        /* Featured Section */
        .featured {
            padding: 2rem 5%;
        }

        .featured .heading {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2rem;
            color: #333;
        }

        .featured .box {
            position: relative;
            overflow: hidden;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .featured .box .icons {
            position: absolute;
            top: 10px;
            right: 10px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .featured .box .icons a {
            width: 40px;
            height: 40px;
            line-height: 40px;
            text-align: center;
            background: rgba(255,255,255,0.8);
            color: #333;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .featured .box .icons a:hover {
            background: #27ae60;
            color: #fff;
        }

        .featured .box .icons a.fas.fa-eye {
            font-size: 1.2rem;
            line-height: 40px;
        }

        .featured .box .image {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .featured .box .image img {
            max-height: 100%;
            width: auto;
            object-fit: contain;
        }

        .featured .box .content {
            padding: 1.5rem;
            text-align: center;
        }

        .btn.add-to-cart {
            width: 100%;
            padding: 0.8rem;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn.add-to-cart:hover {
            background: #1e8449;
        }

        /* Newsletter Section */
        .newsletter {
            padding: 2rem 5%;
            background: #27ae60;
            text-align: center;
        }

        .newsletter form {
            max-width: 500px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
            align-items: center;
        }

        .newsletter .box {
            flex: 1 1 200px;
            padding: 0.8rem;
            border-radius: 5px;
            border: none;
            min-width: 0;
        }

        .newsletter .btn {
            padding: 0.8rem 2rem;
            background: white;
            color: #27ae60;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .newsletter .btn:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }

        /* Arrivals Section */
        .arrivals {
            padding: 2rem 5%;
        }

        .arrivals .box {
            text-align: center;
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .arrivals .image img {
            max-height: 150px;
            width: auto;
            object-fit: contain;
        }

        /* Deal Section */
        .deal {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            padding: 2rem 5%;
            background: #f9f9f9;
            align-items: center;
        }

        .deal .content {
            flex: 1 1 300px;
        }

        .deal .image {
            flex: 1 1 300px;
        }

        .deal .image img {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: 10px;
        }

        /* Reviews Section */
        .reviews {
            padding: 2rem 5%;
        }

        .reviews .box {
            text-align: center;
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .reviews .box img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin-bottom: 1rem;
        }

        .reviews .stars i {
            color: #f1c40f;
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
        }

        .footer .box a {
            display: block;
            color: #ddd;
            margin-bottom: 0.5rem;
            text-decoration: none;
        }

        .footer .map {
            width: 100%;
            max-height: 150px;
            object-fit: cover;
        }

        /* Loader */
        .loader-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.5s ease;
        }

        .loader-container.hidden {
            opacity: 0;
            pointer-events: none;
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

            /* Hide desktop navbar on mobile */
            .header-2 {
                display: none;
            }

            /* Bottom Navbar */
            .bottom-navbar {
                display: flex;
            }

            .home .row {
                flex-direction: column;
            }

            .home .books-slider {
                width: 100%;
            }

            .featured .swiper-button-next,
            .featured .swiper-button-prev {
                display: none;
            }

            /* Newsletter responsive fixes */
            .newsletter form {
                flex-direction: column;
                width: 100%;
                max-width: 100%;
            }
            
            .newsletter .box {
                flex: 1 1 100%;
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            .newsletter .btn {
                width: 100%;
                margin-top: 0.5rem;
            }

            .deal {
                flex-direction: column;
            }

            .deal .image img {
                max-height: 200px;
            }
            
            /* Adjust padding for mobile */
            .home, .icons-container, .featured, .arrivals, .deal, .reviews, .footer {
                padding: 1.5rem 3%;
            }
            
            /* Add padding to bottom of page for bottom navbar */
            body {
                padding-bottom: 70px;
            }
        }

        @media (max-width: 480px) {
            .icons-container {
                grid-template-columns: 1fr;
            }

            .featured .box .image {
                height: 150px;
            }

            .reviews .box img {
                width: 60px;
                height: 60px;
            }
            
            .header-1 {
                padding: 0.5rem 3%;
            }
            
            .logo img {
                height: 40px;
            }
            
            .bottom-navbar span {
                font-size: 0.6rem;
            }
            
            .bottom-navbar a {
                font-size: 1rem;
            }
            
            /* Newsletter adjustments for very small screens */
            .newsletter {
                padding: 1.5rem 3%;
            }
            
            .newsletter form {
                gap: 0.5rem;
            }
            
            .newsletter .box {
                padding: 0.7rem;
            }
            
            .newsletter .btn {
                padding: 0.7rem 1.5rem;
            }
            
            .mobile-sidebar {
                width: 250px;
                left: -250px;
            }
        }
    </style>
</head>

<body>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- Mobile Sidebar -->
    <div class="mobile-sidebar" id="mobile-sidebar">
        <div class="sidebar-header">
            <h3>Menu</h3>
            <button class="sidebar-close" id="sidebar-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="sidebar-menu">
            <a href="index.php">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a href="#featured">
                <i class="fas fa-list"></i>
                <span>Category</span>
            </a>
            <a href="#reviews">
                <i class="fas fa-comments"></i>
                <span>Reviews</span>
            </a>
            <div class="sidebar-submenu">
                <a href="journal/journal/index.php">
                    <i class="fas fa-book"></i>
                    <span>Journal 1</span>
                </a>
                <a href="journal/journal 2/journal/index.php">
                    <i class="fas fa-book"></i>
                    <span>Journal 2</span>
                </a>
                <a href="journal/journal 3/journal/index.php">
                    <i class="fas fa-book"></i>
                    <span>Journal 3</span>
                </a>
                <a href="journal/journal 4/journal/index.php">
                    <i class="fas fa-book"></i>
                    <span>Journal 4</span>
                </a>
            </div>
            <a href="feedback.html">
                <i class="fas fa-comment-alt"></i>
                <span>Feedback</span>
            </a>
            <a href="contact.php">
                <i class="fas fa-phone"></i>
                <span>Contact</span>
            </a>
        </div>
    </div>

    <!-- header section starts  -->
    <header class="header">
        <div class="header-1">
            <button class="menu-toggle" id="menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <a href="#" class="logo">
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
                <div class="dropdown" id="journal-dropdown">
                    <a href="#" class="dropbtn">Journal <span class="arrow"></span></a>
                    <div class="dropdown-content">
                        <a href="journal/journal/index.php">Journal 1</a>
                        <a href="journal/journal 2/journal/index.php">Journal 2</a>
                        <a href="journal/journal 3/journal/index.php">Journal 3</a>
                        <a href="journal/journal 4/journal/index.php">Journal 4</a>
                    </div>
                </div>
                <a href="feedback.html">Feedback</a>
                <a href="contact.php">Contact</a>
            </nav>
        </div>
    </header>

    <!-- bottom navbar -->
    <nav class="bottom-navbar">
        <a href="cart.php">
            <i class="fas fa-shopping-cart"></i>
            <span>Cart</span>
        </a>
        <a href="ebook.html">
            <i class="fas fa-book"></i>
            <span>E-Book</span>
        </a>
        <a href="#" id="bottom-menu-btn">
            <i class="fas fa-bars"></i>
            <span>Menu</span>
        </a>
    </nav>

    <!-- login form -->
    <div class="login-form-container">
        <div id="close-login-btn" class="fas fa-times"></div>
        <form action="">
            <h3>Sign in</h3>
            <span>username</span>
            <input type="email" class="box" placeholder="enter your email">
            <span>password</span>
            <input type="password" class="box" placeholder="enter your password">
    
            <input type="submit" value="Sign In" class="btn">
    
            <p>don't have an account ? <a href="login.html">create one</a></p>
        </form>
    </div>

    <!-- home section -->
    <section class="home" id="home">
        <div class="row">
            <div class="content">
                <h3>upto 75% off</h3>
                <p>If you're an Engineering student and need books, AIMS Publications has great deals on a wide range of
                    books. Shop from top authors and avail huge discounts.</p>
            </div>

            <div class="swiper books-slider">
                <div class="swiper-wrapper">
                    <?php if (!empty($books)): ?>
                        <?php foreach (array_slice($books, 0, 6) as $book): ?>
                            <?php
                            // Safely handle image path
                            $imagePath = isset($book['image_url']) ? basename($book['image_url']) : 'book-1.png';
                            $fullImagePath = 'image/' . $imagePath;
                            ?>
                            <a href="#" class="swiper-slide">
                                <img src="<?php echo htmlspecialchars($fullImagePath); ?>" 
                                     alt="<?php echo isset($book['name']) ? htmlspecialchars($book['name']) : 'Book'; ?>"
                                     onerror="this.onerror=null;this.src='image/book-1.png';">
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <a href="#" class="swiper-slide"><img src="image/book-1.png" alt="Book 1"></a>
                        <a href="#" class="swiper-slide"><img src="image/book-2.png" alt="Book 2"></a>
                        <a href="#" class="swiper-slide"><img src="image/book-3.png" alt="Book 3"></a>
                        <a href="#" class="swiper-slide"><img src="image/book-4.png" alt="Book 4"></a>
                        <a href="#" class="swiper-slide"><img src="image/book-5.png" alt="Book 5"></a>
                        <a href="#" class="swiper-slide"><img src="image/book-6.png" alt="Book 6"></a>
                    <?php endif; ?>
                </div>
                <img src="image/stand.png" class="stand" alt="Book Stand">
            </div>
        </div>
    </section>

    <!-- icons section -->
    <section class="icons-container">
        <div class="icons">
            <i class="fas fa-shipping-fast"></i>
            <div class="content">
                <h3>free shipping</h3>
                <p>order over 100</p>
            </div>
        </div>

        <div class="icons">
            <i class="fas fa-lock"></i>
            <div class="content">
                <h3>secure payment</h3>
                <p>100% secure payment</p>
            </div>
        </div>

        <div class="icons">
            <i class="fas fa-redo-alt"></i>
            <div class="content">
                <h3>Easy returns</h3>
                <p>10 days returns</p>
            </div>
        </div>

        <div class="icons">
            <i class="fas fa-headset"></i>
            <div class="content">
                <h3>24/7 support</h3>
                <p>call us anytime</p>
            </div>
        </div>
    </section>

    <!-- featured section -->
    <section class="featured" id="featured">
        <h1 class="heading"> <span>Categories</span> </h1>
        <div class="swiper featured-slider">
            <div class="swiper-wrapper">
                <?php if (!empty($books)): ?>
                    <?php 
                    $uniqueBooks = [];
                    $seenIds = [];
                    foreach ($books as $book) {
                        $bookId = isset($book['id']) ? $book['id'] : 0;
                        if (!in_array($bookId, $seenIds)) {
                            $seenIds[] = $bookId;
                            $uniqueBooks[] = $book;
                        }
                    }
                    ?>
                    <?php foreach ($uniqueBooks as $book): ?>
                        <?php
                        $imagePath = isset($book['image_url']) ? basename($book['image_url']) : 'book-1.png';
                        $fullImagePath = 'image/' . $imagePath;
                        $bookName = isset($book['name']) ? $book['name'] : 'Unnamed Book';
                        $bookPrice = isset($book['price']) ? $book['price'] : '0';
                        $bookId = isset($book['id']) ? $book['id'] : '0';
                        ?>
                        <div class="swiper-slide box">
                            <div class="icons">
                                <a href="viewread.html" class="fas fa-eye"></a>
                            </div>
                            <div class="image">
                                <img src="<?php echo htmlspecialchars($fullImagePath); ?>" 
                                     alt="<?php echo htmlspecialchars($bookName); ?>"
                                     onerror="this.onerror=null;this.src='image/book-1.png';">
                            </div>
                            <div class="content">
                                <h3><?php echo htmlspecialchars($bookName); ?></h3>
                                <div class="price">₹<?php echo htmlspecialchars($bookPrice); ?></div>
                                <button class="btn add-to-cart" 
                                        data-book-id="<?php echo htmlspecialchars($bookId); ?>"
                                        data-title="<?php echo htmlspecialchars($bookName); ?>" 
                                        data-price="<?php echo htmlspecialchars($bookPrice); ?>"
                                        data-image="<?php echo htmlspecialchars($fullImagePath); ?>">
                                    Add to cart
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </section>

    <!-- newsletter section starts -->
    <section class="newsletter">
        <form onsubmit="showMessage(event)">
            <h3>Subscribe for latest updates</h3>
            <input type="email" name="email" placeholder="Enter your email" required class="box">
            <input type="submit" value="Subscribe" class="btn">
        </form>
        
        <script>
            function showMessage(event) {
                event.preventDefault();
                alert("Thanks for subscribing!");
            }
        </script>
    </section>

    <!-- category section starts  -->
    <section class="arrivals" id="arrivals">
        <h1 class="heading"> <span>Category</span> </h1>

        <div class="swiper arrivals-slider">
            <div class="swiper-wrapper">
                <?php if (!empty($books)): ?>
                    <?php 
                    $uniqueBooks = [];
                    $seenIds = [];
                    foreach ($books as $book) {
                        $bookId = isset($book['id']) ? $book['id'] : 0;
                        if (!in_array($bookId, $seenIds)) {
                            $seenIds[] = $bookId;
                            $uniqueBooks[] = $book;
                        }
                    }
                    ?>
                    <?php foreach (array_slice($uniqueBooks, 0, 4) as $book): ?>
                        <?php
                        $imagePath = isset($book['image_url']) ? basename($book['image_url']) : 'book-1.png';
                        $fullImagePath = 'image/' . $imagePath;
                        $bookName = isset($book['name']) ? $book['name'] : 'Unnamed Book';
                        ?>
                        <a href="viewread.html" class="swiper-slide box">
                            <div class="image">
                                <img src="<?php echo htmlspecialchars($fullImagePath); ?>" 
                                     alt="<?php echo htmlspecialchars($bookName); ?>"
                                     onerror="this.onerror=null;this.src='image/book-1.png';">
                            </div>
                            <div class="content">
                                <h3><?php echo htmlspecialchars($bookName); ?></h3>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($uniqueBooks) && count($uniqueBooks) > 4): ?>
        <div class="swiper arrivals-slider">
            <div class="swiper-wrapper">
                <?php foreach (array_slice($uniqueBooks, 4, 4) as $book): ?>
                    <?php
                    $imagePath = isset($book['image_url']) ? basename($book['image_url']) : 'book-1.png';
                    $fullImagePath = 'image/' . $imagePath;
                    $bookName = isset($book['name']) ? $book['name'] : 'Unnamed Book';
                    ?>
                    <a href="viewread.html" class="swiper-slide box">
                        <div class="image">
                            <img src="<?php echo htmlspecialchars($fullImagePath); ?>" 
                                 alt="<?php echo htmlspecialchars($bookName); ?>"
                                 onerror="this.onerror=null;this.src='image/book-1.png';">
                        </div>
                        <div class="content">
                            <h3><?php echo htmlspecialchars($bookName); ?></h3>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- deal section starts  -->
    <section class="deal">
        <div class="content">
            <h3>deal of the day</h3>
            <h1>upto 50% off</h1>
            <p>Checkout before this deal expires at midnight.</p>
        </div>

        <div class="image">
            <img src="image/deal-img.jpg" alt="Deal Image">
        </div>
    </section>

    <!-- reviews section starts  -->
    <section class="reviews" id="reviews">
        <h1 class="heading"> <span>client's reviews</span> </h1>

        <div class="swiper reviews-slider">
            <div class="swiper-wrapper">
                <div class="swiper-slide box">
                    <img src="image/pic-1.png" alt="Osman">
                    <h3>Osman</h3>
                    <p>First of all it customer service is excellent. We get all author book for Mumbai University. People should try here affordable and best price.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>

                <div class="swiper-slide box">
                    <img src="image/pic-2.png" alt="Marry">
                    <h3>Marry</h3>
                    <p>Best book store almost all books are available for preparation of exam related or other books are available on reasonable price also.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>

                <div class="swiper-slide box">
                    <img src="image/pic-3.png" alt="Rahul">
                    <h3>Rahul</h3>
                    <p>Customer Service is good. Greetings to customer and making the required Books available to Customers is very good.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>

                <div class="swiper-slide box">
                    <img src="image/pic-4.png" alt="Pooja">
                    <h3>Pooja</h3>
                    <p>This book centre have large amount of a books. The engineering study material all semester books are available.then the peacefull and nice book centre.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>

                <div class="swiper-slide box">
                    <img src="image/pic-5.png" alt="Abinaya">
                    <h3>Abinaya</h3>
                    <p>I migrated to the online platform on Just books because I was finding it difficult to go to their libraries before closing time.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>

                <div class="swiper-slide box">
                    <img src="image/pic-6.png" alt="Siddhartha">
                    <h3>Siddhartha</h3>
                    <p>I love the product because it is very easy to find. The book are in really organized manner you can easily find the book you want.</p>
                    <div class="stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- feedback section starts  -->
    <section class="blogs" id="blogs">
        <h1 class="heading"> <span>feedback</span> </h1>

        <section class="newsletter">
            <form action="">
                <h3>give your feedback here...</h3>
                <a href="./feedback.html" class="btn">Feedback</a>
            </form>
        </section>
    </section>

    <!-- footer section starts  -->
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
                <a href="index.php"> <i class="fas fa-arrow-right"></i> home </a>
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

    <!-- loader  -->
    <div class="loader-container">
        <img src="image/loader-img.gif" alt="Loading">
    </div>

    <script src="https://unpkg.com/swiper@7/swiper-bundle.min.js"></script>

    <script>
        // Mobile Sidebar Toggle
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menu-toggle');
            const bottomMenuBtn = document.getElementById('bottom-menu-btn');
            const sidebar = document.getElementById('mobile-sidebar');
            const sidebarClose = document.getElementById('sidebar-close');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            
            // Open sidebar
            function openSidebar() {
                sidebar.classList.add('active');
                sidebarOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
            
            // Close sidebar
            function closeSidebar() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
            
            // Event listeners
            if (menuToggle) {
                menuToggle.addEventListener('click', openSidebar);
            }
            
            if (bottomMenuBtn) {
                bottomMenuBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    openSidebar();
                });
            }
            
            if (sidebarClose) {
                sidebarClose.addEventListener('click', closeSidebar);
            }
            
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }
            
            // Close sidebar when clicking on links
            document.querySelectorAll('.sidebar-menu a').forEach(link => {
                link.addEventListener('click', function() {
                    closeSidebar();
                });
            });
            
            // Smooth scrolling for sidebar links
            document.querySelectorAll('.sidebar-menu a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });

        // Hide loader when page is fully loaded
        window.addEventListener('load', function() {
            const loader = document.querySelector('.loader-container');
            if (loader) {
                loader.classList.add('hidden');
                setTimeout(() => {
                    loader.style.display = 'none';
                }, 500);
            }
        });

        setTimeout(() => {
            const loader = document.querySelector('.loader-container');
            if (loader && !loader.classList.contains('hidden')) {
                loader.classList.add('hidden');
                setTimeout(() => {
                    loader.style.display = 'none';
                }, 500);
            }
        }, 5000);

        // Books slider
        var swiper1 = new Swiper(".books-slider", {
            spaceBetween: 10,
            centeredSlides: true,
            autoplay: {
                delay: 9500,
                disableOnInteraction: false,
            },
            loop: true,
            breakpoints: {
                0: { slidesPerView: 1 },
                768: { slidesPerView: 2 },
                1024: { slidesPerView: 3 },
            },
        });

        // Featured slider
        var swiper2 = new Swiper(".featured-slider", {
            spaceBetween: 10,
            loop: true,
            centeredSlides: true,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
            },
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
            breakpoints: {
                0: { slidesPerView: 1 },
                768: { slidesPerView: 2 },
                1024: { slidesPerView: 3 },
            },
        });

        // Arrivals slider
        var swiper3 = new Swiper(".arrivals-slider", {
            spaceBetween: 10,
            centeredSlides: true,
            autoplay: {
                delay: 5500,
                disableOnInteraction: false,
            },
            loop: true,
            breakpoints: {
                0: { slidesPerView: 1 },
                450: { slidesPerView: 2 },
                768: { slidesPerView: 3 },
                1024: { slidesPerView: 4 },
            },
        });

        // Reviews slider
        var swiper4 = new Swiper(".reviews-slider", {
            spaceBetween: 10,
            centeredSlides: true,
            autoplay: {
                delay: 7500,
                disableOnInteraction: false,
            },
            loop: true,
            breakpoints: {
                0: { slidesPerView: 1 },
                768: { slidesPerView: 2 },
                1024: { slidesPerView: 3 },
            },
        });

        // Add to cart functionality
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.add-to-cart').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const bookId = this.getAttribute('data-book-id');
                    const title = this.getAttribute('data-title');
                    const price = parseFloat(this.getAttribute('data-price'));
                    const imageUrl = this.getAttribute('data-image');
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        fetch('index.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `action=add_to_cart&book_id=${encodeURIComponent(bookId)}&title=${encodeURIComponent(title)}&price=${price}`
                        })
                        .then(response => response.json())
                        .then(data => {
                            alert(data.message);
                            window.location.href = "cart.php";
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Failed to add to cart.');
                        });
                    <?php else: ?>
                        let cart = JSON.parse(localStorage.getItem('cart')) || [];
                        const existingItem = cart.find(item => item.book_id === bookId);
                        
                        if (existingItem) {
                            existingItem.quantity = (existingItem.quantity || 1) + 1;
                        } else {
                            cart.push({ 
                                book_id: bookId,
                                title: title, 
                                price: price, 
                                quantity: 1,
                                image_url: imageUrl
                            });
                        }
                        
                        localStorage.setItem('cart', JSON.stringify(cart));
                        alert(title + " has been added to your cart!");
                        window.location.href = "cart.php";
                    <?php endif; ?>
                });
            });
        });
    </script>

    <script src="js/script.js"></script>

</body>
</html>