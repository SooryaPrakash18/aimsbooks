<?php
session_start();
include 'db.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Fetch user details
$user_id = $_SESSION['user_id'];
$sql = "SELECT username, email, age, contactno, address, role FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Handle case where user is not found
if (!$user) {
    session_destroy();
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - AIMS Publications</title>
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

        .header-2 {
            background: rgba(0,0,0,0.1);
            padding: 0.5rem 0;
        }

        .navbar {
            display: flex;
            justify-content: center;
            gap: 1rem;
            padding: 0.5rem 5%;
            flex-wrap: wrap;
        }

        .navbar a {
            color: rgb(116, 179, 23);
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
            left: -100%;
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

        /* Profile Container */
        .profile-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
        }

        .profile-container h1 {
            color: #1e8449;
            margin-bottom: 2rem;
            font-size: 2rem;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1rem;
            max-width: 600px;
            margin: 0 auto 2rem;
            align-items: center;
        }

        .profile-grid p {
            margin: 0.5rem 0;
            color: #333;
            font-size: 1.1rem;
            display: contents;
        }

        .profile-grid p strong {
            color: #1e8449;
            text-align: right;
            padding-right: 1rem;
        }

        .profile-grid p span {
            text-align: left;
            word-break: break-word;
        }

        .profile-container .btn {
            display: inline-block;
            background: #27ae60;
            color: white;
            padding: 0.8rem 2rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .profile-container .btn:hover {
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

            .profile-container {
                padding: 1.5rem;
            }

            .profile-container h1 {
                font-size: 1.5rem;
            }

            .profile-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }

            .profile-grid p strong {
                text-align: left;
                padding-right: 0;
            }

            .profile-grid p span {
                text-align: left;
            }

            .profile-container .btn {
                width: 100%;
                max-width: 300px;
            }
        }

        @media (max-width: 480px) {
            .profile-container {
                padding: 1rem;
            }

            .profile-grid p {
                font-size: 0.9rem;
            }

            .profile-container .btn {
                padding: 0.7rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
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
                <div id="search-btn" class="fas fa-search"></div>
                <a href="cart.php" class="fas fa-shopping-cart"></a>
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
                <a href="index.php#featured">Category</a>
                <a href="index.php#reviews">Reviews</a>
                <a href="error.html">Journal</a>
                <a href="feedback.html">Feedback</a>
                <a href="contact.php">Contact</a>
            </nav>
        </div>
    </header>

    <!-- Profile Section -->
    <div class="profile-container">
        <h1>User Profile</h1>
        <div class="profile-grid">
            <p><strong>Username:</strong><span><?php echo htmlspecialchars($user['username']); ?></span></p>
            <p><strong>Email:</strong><span><?php echo htmlspecialchars($user['email']); ?></span></p>
            <p><strong>Age:</strong><span><?php echo htmlspecialchars($user['age']); ?></span></p>
            <p><strong>Contact Number:</strong><span><?php echo htmlspecialchars($user['contactno']); ?></span></p>
            <p><strong>Address:</strong><span><?php echo htmlspecialchars($user['address']); ?></span></p>
            <p><strong>Role:</strong><span><?php echo htmlspecialchars($user['role']); ?></span></p>
        </div>
        <a href="index.php" class="btn">Back to Home</a>
    </div>

    <!-- Footer Section -->
    <section class="footer">
        <div class="box-container">
            <div class="box">
                <h3>our locations</h3>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> India </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> USA </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> Malaysia </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> Singapore </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> UK </a>
                <a href="#"> <i class="fas fa-map-marker-alt"></i> China </a>
            </div>
            <div class="box">
                <h3>quick links</h3>
                <a href="index.php"> <i class="fas fa-arrow-right"></i> home </a>
                <a href="ebook.html"> <i class="fas fa-arrow-right"></i> E-Book Reader </a>
                <a href="index.php#featured"> <i class="fas fa-arrow-right"></i> Category </a>
                <a href="index.php#reviews"> <i class="fas fa-arrow-right"></i> reviews </a>
                <a href="error.html"> <i class="fas fa-arrow-right"></i> journal </a>
                <a href="feedback.html"> <i class="fas fa-arrow-right"></i> feedback </a>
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
                <a href="#"> <i class="fas fa-phone"></i> +91 8940193275 </a>
                <a href="#"> <i class="fas fa-envelope"></i> soorya971577@gmail.com </a>
                <a href="#"> <i class="fas fa-envelope"></i> aimspublications@gmail.com </a>
                <img src="image/worldmap.png" class="map" alt="World Map">
            </div>
        </div>
    </section>
</body>
</html>