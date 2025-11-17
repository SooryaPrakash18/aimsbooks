<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form submission
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Connect to database and insert the feedback
    include 'db.php';
    
    // Split name into first and last name
    $nameParts = explode(' ', $name);
    $firstName = $nameParts[0];
    $lastName = count($nameParts) > 1 ? $nameParts[1] : '';
    
    $stmt = $conn->prepare("INSERT INTO feedback (first_name, last_name, email, feedback_text) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $firstName, $lastName, $email, $message);
    
    if ($stmt->execute()) {
        $_SESSION['feedback_submitted'] = true;
    }
    
    $stmt->close();
    $conn->close();
    
    header("Location: contact.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>
    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            font-family: Arial, sans-serif;
        }

        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .home-btn {
            display: inline-block;
            padding: 8px 20px;
            background: #FE846F;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: background 0.3s ease-in-out;
        }

        .home-btn:hover {
            background: #e76c50;
        }

        .section-bg {
            background-size: cover;
            background-position: center;
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 80px;
        }

        .overlay {
            background-image: linear-gradient(to right, rgba(90, 100, 232, 0.9), rgba(84, 96, 234, 0.9));
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            display: flex;
            max-width: 1200px;
            width: 100%;
            z-index: 2;
        }

        .contact-info {
            color: #fff;
            padding: 20px;
            width: 50%;
        }

        .contact-info h2 {
            font-size: 35px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .contact-info p {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .contact-info ul {
            list-style: none;
            padding: 0;
        }

        .contact-info li {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }

        .contact-info i {
            font-size: 24px;
            margin-right: 10px;
            color: #FE846F;
        }

        .contact-info h4 {
            font-size: 18px;
        }

        .contact-form {
            background: #ffffff;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 50%;
            border-radius: 6px;
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 2px solid transparent;
            border-bottom-color: rgba(0, 0, 0, 0.1);
            font-size: 16px;
            font-weight: 600;
            transition: border-color 0.3s ease-in-out;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            border-bottom-color: #FE846F;
            outline: none;
        }

        .contact-form button {
            display: inline-block;
            padding: 10px 30px;
            font-size: 17px;
            color: #fff;
            background: #FE846F;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.3s ease-in-out;
        }

        .contact-form button:hover {
            background: #e76c50;
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                align-items: center;
            }

            .contact-info,
            .contact-form {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <header class="header">
        <a href="index.php" class="home-btn">Home</a>
    </header>

    <section class="section-bg" style="background-image: url('image/thanks.jpg');">
        <div class="overlay">
            <div class="container">
                <div class="contact-info">
                    <h2 class="contact-title">Have Any Questions?</h2>
                    <p>This is a AIMS Publications you can Read it and buy now...enjoy with together..Kindly share
                        about your experience...!!If you want any suggestions kindly contact us!!</p>
                    <ul>
                        <li>
                            <i class="fas fa-mobile-alt"></i>
                            <h4> Contact: +91 9715778831</h4>
                        </li>
                        <li>
                            <i class="fas fa-at"></i>
                            <h4>Mailid: soorya971577@gmail.com</h4>
                        </li>
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <h4> Address: 4/50,South Street,Sawyerpuram,Tuticorin,INDIA-628521</h4>
                        </li>
                    </ul>
                </div>
                <div class="contact-form">
                    <form id="contact-form" method="POST" action="contact.php">
                        <div class="form-group">
                            <input type="text" name="name" placeholder="Enter Your Name" required>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Enter Your Email" required>
                        </div>
                        <div class="form-group">
                            <textarea rows="4" name="message" placeholder="Enter Your Message" required
                                style="resize: none;"></textarea>
                        </div>
                        <button type="submit">Send Us <i class="fas fa-arrow-right"></i></button>
                        <br><br>
                        <?php if (isset($_SESSION['feedback_submitted'])): ?>
                            <h2 style="color: green; text-align: center;" id="result">Thanks for your feedback!</h2>
                            <?php unset($_SESSION['feedback_submitted']); ?>
                        <?php else: ?>
                            <h2 style="color: green; text-align: center; display: none;" id="result">Thanks for your feedback!</h2>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script>
        document.getElementById('contact-form').addEventListener('submit', function (event) {
            document.getElementById('result').style.display = "block";
        });
    </script>
</body>
</html>