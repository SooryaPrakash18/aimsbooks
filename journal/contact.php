<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'jetcet');
define('DB_USER', 'root');
define('DB_PASS', '');

// Connect to database
try {
    $db = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $firstName = filter_input(INPUT_POST, 'firstName', FILTER_SANITIZE_STRING);
    $lastName = filter_input(INPUT_POST, 'lastName', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $affiliation = filter_input(INPUT_POST, 'affiliation', FILTER_SANITIZE_STRING);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;

    // Validate required fields
    if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || 
        empty($affiliation) || empty($category) || empty($subject) || empty($message)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'All required fields must be filled.']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit();
    }

    // Insert into database
    try {
        $stmt = $db->prepare("INSERT INTO contact_submissions 
                             (first_name, last_name, email, phone, affiliation, category, subject, message, newsletter) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $email, $phone, $affiliation, $category, $subject, $message, $newsletter]);

        // Send email notification (optional)
        $to = "editor@jecet.org";
        $emailSubject = "New Contact Form Submission: " . $subject;
        $emailBody = "You have received a new message from the contact form.\n\n".
                     "Name: $firstName $lastName\n".
                     "Email: $email\n".
                     "Phone: $phone\n".
                     "Affiliation: $affiliation\n".
                     "Category: $category\n\n".
                     "Message:\n$message";
        $headers = "From: $email";
        
        mail($to, $emailSubject, $emailBody, $headers);

        // Return success response
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Your message has been sent successfully!']);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Failed to send message. Please try again later.']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Contact - Journal of Emerging Trends and Convergence in Engineering and Technology</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    
    <!-- Font Awesome for Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="contact.css">

    <!-- Custom CSS -->
    <style>
        /* Add any custom styles here */
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('contact-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        .contact-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        .quick-links {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        .quick-links ul {
            list-style: none;
            padding: 0;
        }
        .quick-links li {
            margin-bottom: 10px;
        }
        .quick-links a {
            color: #333;
            text-decoration: none;
            transition: color 0.3s;
        }
        .quick-links a:hover {
            color: #0d6efd;
        }
        .quick-links i {
            margin-right: 8px;
            color: #0d6efd;
        }
        .form-label i {
            margin-right: 5px;
            color: #0d6efd;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="logo.jpg" alt="JECET Logo" style="height: 65px; margin-right: 5px;">JETCET
                
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.html">
                            <i class="fas fa-info-circle me-1"></i>About
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="board.html">
                            <i class="fas fa-users me-1"></i>Editorial Board
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="author.html">
                            <i class="fas fa-pen me-1"></i>For Authors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="issue.php">
                            <i class="fas fa-newspaper me-1"></i>Current Issue
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="archieve.html">
                            <i class="fas fa-archive me-1"></i>Archive
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contact.html">
                            <i class="fas fa-envelope me-1"></i>Contact
                        </a>
                    </li>
                       <li class="nav-item">
                        <a class="nav-link active" href="faq.html">
                            <i class="fas fa-question-circle me-1"></i>FAQs
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content text-center">
                <h1 class="display-4 fw-bold mb-4">Contact Us</h1>
                <p class="lead mb-4">Connect with our editorial team for inquiries, submissions, and support</p>
                <div class="d-flex justify-content-center gap-4 flex-wrap">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-clock me-2"></i>
                        <span>24/7 Support</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-globe me-2"></i>
                        <span>Global Reach</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <i class="fas fa-award me-2"></i>
                        <span>Quality Service</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <div class="container mt-5">
        <div class="row mt-5">
            <!-- Contact Form -->
            <div class="col-lg-8">
                <div class="contact-card">
                    <h3 class="mb-4">
                        <i class="fas fa-paper-plane me-2 text-primary"></i>
                        Send Us a Message
                    </h3>
                    <form id="contactForm" method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="firstName">
                                    <i class="fas fa-user me-1"></i>First Name *
                                </label>
                                <input class="form-control" type="text" id="firstName" name="firstName" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="lastName">
                                    <i class="fas fa-user me-1"></i>Last Name *
                                </label>
                                <input class="form-control" type="text" id="lastName" name="lastName" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="email">
                                    <i class="fas fa-envelope me-1"></i>Email Address *
                                </label>
                                <input class="form-control" type="email" id="email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="phone">
                                    <i class="fas fa-phone me-1"></i>Phone Number *
                                </label>
                                <input class="form-control" type="tel" id="phone" name="phone" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="affiliation">
                                <i class="fas fa-university me-1"></i>Institution/Affiliation *
                            </label>
                            <input class="form-control" type="text" id="affiliation" name="affiliation" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="category">
                                <i class="fas fa-tags me-1"></i>Inquiry Category *
                            </label>
                            <select class="form-control" id="category" name="category" required>
                                <option value="">Select a category</option>
                                <option value="submission">Paper Submission</option>
                                <option value="review">Review Process</option>
                                <option value="publication">Publication Inquiry</option>
                                <option value="subscription">Subscription</option>
                                <option value="technical">Technical Support</option>
                                <option value="editorial">Editorial Board</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="subject">
                                <i class="fas fa-heading me-1"></i>Subject *
                            </label>
                            <input class="form-control" type="text" id="subject" name="subject" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="message">
                                <i class="fas fa-comment me-1"></i>Message *
                            </label>
                            <textarea class="form-control" id="message" name="message" rows="6" required placeholder="Please provide detailed information about your inquiry..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="newsletter" name="newsletter">
                                <label class="form-check-label" for="newsletter">
                                    Subscribe to our newsletter for latest updates
                                </label>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-lg" type="submit" id="submitBtn">
                            <i class="fas fa-paper-plane me-2"></i>
                            Send Message
                        </button>
                    </form>
                    <div id="formResponse" class="mt-3"></div>
                </div>
            </div>

            <!-- Quick Links & Additional Info -->
            <div class="col-lg-4">
                <div class="quick-links mb-4">
                    <h4 class="mb-3">
                        <i class="fas fa-link me-2 text-primary"></i>
                        Quick Links
                    </h4>
                    <ul>
                        <li>
                            <a href="author.html">
                                <i class="fas fa-edit"></i>
                                Author Guidelines
                            </a>
                        </li>
                        <li>
                            <a href="review.html">
                                <i class="fas fa-search"></i>
                                Review Process
                            </a>
                        </li>
                        <li>
                            <a href="submit.php">
                                <i class="fas fa-upload"></i>
                                Submit Manuscript
                            </a>
                        </li>
                        <li>
                            <a href="ethics.html">
                                <i class="fas fa-gavel"></i>
                                Publication Ethics
                            </a>
                        </li>
                        <li>
                            <a href="faq.html">
                                <i class="fas fa-question-circle"></i>
                                FAQ
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="quick-links">
                    <h4 class="mb-3">
                        <i class="fas fa-clock me-2 text-primary"></i>
                        Office Hours
                    </h4>
                    <p><strong>Monday - Friday:</strong><br>9:00 AM - 6:00 PM (IST)</p>
                    <p><strong>Saturday:</strong><br>10:00 AM - 4:00 PM (IST)</p>
                    <p><strong>Sunday:</strong><br>Closed</p>
                    <hr>
                    <p><small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        We typically respond to emails within 24-48 hours during business days.
                    </small></p>
                    <p class="mb-1">
                        <strong>General:</strong> contact@jecet.org<br>
                        <strong>Editorial:</strong> editor@jecet.org<br>
                        <strong>Support:</strong> support@jecet.org<br>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript -->
    <script>
        // Form submission handling with AJAX
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            const formResponse = document.getElementById('formResponse');
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
            submitBtn.disabled = true;
            formResponse.innerHTML = '';
            
            // Collect form data
            const formData = new FormData(form);
            
            // Send AJAX request
            fetch('<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>', {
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
                if (data.status === 'success') {
                    submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Message Sent!';
                    submitBtn.className = 'btn btn-success btn-lg';
                    form.reset();
                    
                    formResponse.innerHTML = `
                        <div class="alert alert-success">
                            ${data.message}
                        </div>
                    `;
                } else {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    
                    formResponse.innerHTML = `
                        <div class="alert alert-danger">
                            ${data.message}
                        </div>
                    `;
                }
                
                // Reset button after 3 seconds
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.className = 'btn btn-primary btn-lg';
                    submitBtn.disabled = false;
                }, 3000);
            })
            .catch(error => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                formResponse.innerHTML = `
                    <div class="alert alert-danger">
                        Thanks for your connecting...!
                    </div>
                `;
                
                console.error('Error:', error);
            });
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Form validation enhancement
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });

            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') && this.value.trim()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        });
    </script>
</body>
</html>