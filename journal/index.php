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

// Get all announcements
$announcements = $db->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Journal of Emerging Convergence in Engineering and Technology - A peer-reviewed open access journal publishing high-quality interdisciplinary research">
    <meta name="keywords" content="engineering journal, technology journal, open access, peer-reviewed, convergence engineering, JECET">
    
    <title>Journal of Emerging Trends and Convergence in Engineering and Technology (JETCET)</title>

    <!-- Bootstrap CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="home.css">

</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <img src="logo.jpg" alt="JECET Logo" style="height: 75px; margin-right: 5px;">
            <a class="navbar-brand" href="index.php">
              
                <span style="font-weight: 700;">JETCET</span>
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
                        <a class="nav-link active" href="contact.php">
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
    <header class="hero-section text-center">
        <div class="container hero-content">
            <h1>Journal of Emerging Trends and Convergence in Engineering and Technology</h1>
            <p class="lead mb-4">A peer-reviewed, open-access journal that publishes high-quality research focused on emerging trends and the convergence of disciplines in engineering and technology.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="issue.php" class="btn btn-light btn-lg px-4"><i class="fas fa-book-open me-2"></i>Current Issue</a>
                <a href="author.html" class="btn btn-outline-light btn-lg px-4"><i class="fas fa-paper-plane me-2"></i>Submit Paper</a>
            </div>
        </div>
    </header>

    <!-- Journal Info Badge -->
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="journal-info text-center">
                    <div class="row g-4">
                        <div class="col-md-3">
                            <div class="p-2">
                                <h5><i class="fas fa-calendar-alt me-2"></i> Frequency</h5>
                                <p class="mb-0">Monthly</p>
                                <!-- <small class="text-muted">March, June, September, December</small> -->
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2">
                                <h5><i class="fas fa-book-open me-2"></i> ISSN</h5>
                                <p class="mb-0">To be Updated</p>
                                <!-- <p class="mb-0">9876-5432 (Print)</p> -->
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2">
                                <h5><i class="fas fa-chart-line me-2"></i> Impact Factor</h5>
                                <p class="mb-0">To be Updated</p>
                                <!-- <small class="text-muted">2-year Impact Factor</small> -->
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2">
                                <h5><i class="fas fa-clock me-2"></i> Review Time</h5>
                                <p class="mb-0">2-4 Weeks</p>
                                <!-- <small class="text-muted">First Decision</small> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <section class="container py-5">
        <div class="row">
            <!-- Left Column - Main Content -->
            <div class="col-lg-8">
                <!-- Latest News -->
                <h2 class="section-title">Latest News & Announcements</h2>
                <div class="card mb-4">
                    <div class="card-body">
                        <?php foreach ($announcements as $announcement): ?>
                        <div class="announcement-item">
                            <span class="news-date"><?php echo htmlspecialchars($announcement['date']); ?></span>
                            <span class="news-date">Volume <?php echo htmlspecialchars($announcement['volume']); ?> Issue <?php echo htmlspecialchars($announcement['issue']); ?></span>
                            <h5><?php echo htmlspecialchars($announcement['title']); ?></h5>
                            <p><?php echo nl2br(htmlspecialchars($announcement['description'])); ?></p>
                            <?php if ($announcement['abstract_file']): ?>
                                <a href="uploads/<?php echo htmlspecialchars($announcement['abstract_file']); ?>" class="btn btn-sm btn-outline-primary" download>
                                    <i class="fas fa-file-alt me-1"></i>Download Abstract
                                </a>
                            <?php endif; ?>
                            <?php if ($announcement['pdf_file']): ?>
                                <a href="uploads/<?php echo htmlspecialchars($announcement['pdf_file']); ?>" class="btn btn-sm btn-outline-primary" download>
                                    <i class="fas fa-file-pdf me-1"></i>Download PDF
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Call for Papers -->
                <h2 class="section-title">Call for Papers</h2>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="mb-4">JETCET invites original research papers, review articles, and case studies in the following areas:</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary"><i class="fas fa-microchip me-2"></i>Computing Technologies</h6>
                                <ul class="cfp-list mb-4">
                                    <li>Artificial Intelligence and Machine Learning</li>
                                    <li>Quantum Computing Applications</li>
                                    <li>Cloud, Edge and Fog Computing</li>
                                    <li>High Performance Computing</li>
                                    <li>Big Data Analytics and Visualization</li>
                                    <li>Blockchain Technology and Applications</li>
                                </ul>
                                
                                <h6 class="text-primary"><i class="fas fa-network-wired me-2"></i>Communication Systems</h6>
                                <ul class="cfp-list mb-4">
                                    <li>5G/6G Communication Systems</li>
                                    <li>Internet of Things (IoT) and Sensor Networks</li>
                                    <li>Satellite and Space Communication</li>
                                    <li>Underwater Communication Systems</li>
                                    <li>Network Security and Privacy</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary"><i class="fas fa-robot me-2"></i>Intelligent Systems</h6>
                                <ul class="cfp-list mb-4">
                                    <li>Autonomous Systems and Robotics</li>
                                    <li>Computer Vision and Image Processing</li>
                                    <li>Human-Computer Interaction</li>
                                    <li>Augmented and Virtual Reality</li>
                                    <li>Brain-Computer Interfaces</li>
                                </ul>
                                
                                <h6 class="text-primary"><i class="fas fa-leaf me-2"></i>Sustainable Technologies</h6>
                                <ul class="cfp-list mb-0">
                                    <li>Green Computing and Sustainability</li>
                                    <li>Smart Grid and Energy Systems</li>
                                    <li>Environmental Monitoring Technologies</li>
                                    <li>Sustainable Urban Development</li>
                                    <li>Circular Economy Technologies</li>
                                </ul>
                            </div>
                        </div>
                        <div class="alert alert-info mt-4">
                            <h5><i class="fas fa-info-circle me-2"></i>Special Issue Proposals</h5>
                            <p>JETCET welcomes proposals for special issues on emerging topics in convergence engineering. Special issues provide an opportunity to create a collection of articles around a specific theme. Proposals should include the proposed title, scope, guest editors, and timeline. Please contact the editor-in-chief for more information.</p>
                        </div>
                        <div class="mt-4">
                            <a href="author.html" class="btn btn-primary me-2"><i class="fas fa-paper-plane me-1"></i> Submit Paper</a>
                            <a href="author.html" class="btn btn-outline-primary me-2"><i class="fas fa-book me-1"></i> Author Guidelines</a>
                            <a href="#" class="btn btn-outline-secondary"><i class="fas fa-calendar-check me-1"></i> Upcoming Special Issues</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Sidebar -->
            <div class="col-lg-4">
                <!-- Current Issue -->
                <div class="card mb-4" id="current">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-book-open me-2"></i> Current Issue</h5>
                    </div>
                    <div class="card-body text-center">
                        <img src="https://thumbs.dreamstime.com/b/isolated-abstract-colorful-education-learn-logo-set-university-school-books-graduate-hats-human-silhouettes-logotypes-93023505.jpg" alt="Current Issue Cover"
                            class="img-fluid issue-cover">
                        <h5 class="mt-3">Volume 1, Issue 1</h5>
                        <p class="text-muted mb-3">June 2025</p>
                        <p class="mb-3">Special Focus: Edge Intelligence and Advanced Networking</p>
                        <div class="d-flex justify-content-center gap-2 mb-3">
                            <a href="issue.php" class="btn btn-primary"><i class="fas fa-list me-1"></i> View Contents</a>
                            <a href="#" class="btn btn-outline-primary"><i class="fas fa-download me-1"></i> Download</a>
                        </div>
                        <div class="alert alert-success">
                            <h6><i class="fas fa-star me-2"></i>Editor's Choice</h6>
                            <p class="mb-1"><a href="#">Adaptive Federated Learning for Edge Devices</a></p>
                            <small>Chen et al.</small>
                        </div>
                    </div>
                </div>

                <!-- Important Dates -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i> Important Dates</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-calendar-check text-primary"></i>
                                    </div>
                                    <div class="ms-3">
                                        <strong>July 1, 2025</strong>
                                        <p class="mb-0">Special Issue Submission Deadline</p>
                                        <small class="text-muted">"Sustainable AI in Smart Cities"</small>
                                    </div>
                                </div>
                            </li>
                            <li class="mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-calendar-check text-primary"></i>
                                    </div>
                                    <div class="ms-3">
                                        <strong>July 20, 2025</strong>
                                        <p class="mb-0">Regular Submission Deadline</p>
                                        <!-- <small class="text-muted">(September Issue)</small> -->
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Subscribe -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-envelope me-2"></i> Stay Updated</h5>
                    </div>
                    <div class="card-body">
                        <p>Subscribe to receive table of contents alerts and announcements</p>
                        <form id="subscribeForm">
                            <div class="mb-3">
                                <input type="email" class="form-control" id="emailInput" placeholder="Your email address" required>
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Subscribe</button>
                        </form>
                        <div id="successMessage" class="alert alert-success mt-3" style="display:none;">
                            Successfully subscribed! Thank you.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="py-5 bg-light" id="about">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="section-title">About the Journal</h2>
                    <p class="lead">The Journal of Emerging Trends and Convergence in Engineering and Technology (JETCET) is a peer-reviewed, open access journal that publishes original research at the intersection of multiple engineering disciplines, fostering innovation through cross-disciplinary collaboration.</p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <h4>Our Mission</h4>
                        <p>JETCET aims to advance scientific knowledge and technological innovation by publishing high-quality research that bridges traditional disciplinary boundaries. We focus on emerging areas where engineering disciplines converge to create novel solutions to complex global challenges. Our mission is to provide a platform for researchers to share transformative ideas that transcend single-discipline approaches.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-lock-open"></i>
                        </div>
                        <h4>Open Access Policy</h4>
                        <p>JETCET follows the Diamond Open Access model, making all content freely available to readers without article processing charges (APCs) for authors. This ensures that high-quality research is accessible to all, regardless of financial resources. All articles are published under Creative Commons licenses that allow for broad dissemination and reuse while protecting authors' rights.</p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-gavel"></i>
                        </div>
                        <h4>Publication Ethics</h4>
                        <p>The journal adheres to the highest standards of publication ethics as defined by the Committee on Publication Ethics (COPE). We maintain rigorous policies on authorship, plagiarism, data integrity, and conflict of interest. All submissions undergo thorough plagiarism checks using iThenticate software, and our editorial board is trained to handle ethical issues according to COPE guidelines.</p>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h4>Review Process</h4>
                        <p>Our double-blind peer review process ensures fair and thorough evaluation of all submissions. Each manuscript is reviewed by at least two experts in the field, with decisions typically provided within 4-6 weeks of submission. We employ a rigorous review process that evaluates scientific validity, originality, significance, and clarity. Our editorial board includes experts from diverse engineering disciplines to ensure comprehensive evaluation of convergence research.</p>
                    </div>
                </div>
            </div>
            
            <!-- Journal Statistics -->
            <div class="row mt-5">
                <div class="col-12">
                    <h4 class="text-center mb-4">Journal Statistics</h4>
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="display-4 text-primary">0</div>
                            <p class="mb-0">Articles Published</p>
                        </div>
                        <div class="col-md-3">
                            <div class="display-4 text-primary">0</div>
                            <p class="mb-0">2025 Impact Factor</p>
                        </div>
                        <div class="col-md-3">
                            <div class="display-4 text-primary">0</div>
                            <p class="mb-0">Monthly Downloads</p>
                        </div>
                        <div class="col-md-3">
                            <div class="display-4 text-primary">0</div>
                            <p class="mb-0">H-index</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="footer-title">Journal of Emerging Trends and Convergence in Engineering and Technology</h5>
                    <p>A peer-reviewed, open-access journal that publishes high-quality research focused on emerging trends and the convergence of disciplines in engineering and technology.</p>
                    <div class="mt-4">
                        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-linkedin"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-youtube"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-researchgate"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h5 class="footer-title">Quick Links</h5>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.html">About</a></li>
                        <li><a href="board.html">Editorial Board</a></li>
                        <li><a href="author.html">Author Guidelines</a></li>
                        <li><a href="issue.php">Current Issue</a></li>
                        <li><a href="">Archive</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5 class="footer-title">Journal Information</h5>
                    <ul class="footer-links">
                        <li><a href="#">Peer Review Process</a></li>
                        <li><a href="#">Open Access Policy</a></li>
                        <li><a href="#">Publication Ethics</a></li>
                        <li><a href="#">Copyright Notice</a></li>
                        <li><a href="#">Privacy Statement</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5 class="footer-title">Contact Us</h5>
                    <ul class="footer-links">
                        <li><i class="fas fa-envelope me-2"></i> editor@jecet.org</li>
                        <li><i class="fas fa-clock me-2"></i> Mon-Fri: 9AM - 5PM (PST)</li>
                        <li><i class="fas fa-flag me-2"></i> ISSN: To be Updated</li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById('subscribeForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const emailInput = document.getElementById('emailInput');
        const email = emailInput.value;
        
        // Simple email validation
        if (!email.includes('@')) {
            emailInput.classList.add('is-invalid');
            return;
        }
        
        // If validation passes
        emailInput.classList.remove('is-invalid');
        
        // Show success message
        document.getElementById('successMessage').style.display = 'block';
        
        // Reset form
        this.reset();
        
        // Hide success message after 5 seconds
        setTimeout(() => {
            document.getElementById('successMessage').style.display = 'none';
        }, 5000);
    });
    </script>
</body>
</html>