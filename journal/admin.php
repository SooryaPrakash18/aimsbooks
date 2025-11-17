<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'jetcet');
define('DB_USER', 'root');
define('DB_PASS', '');

// File upload directory
define('UPLOAD_DIR', 'uploads/');

// Connect to database
try {
    $db = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if admin_response column exists, if not create it
    $stmt = $db->query("SHOW COLUMNS FROM contact_submissions LIKE 'admin_response'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE contact_submissions ADD COLUMN admin_response TEXT NULL AFTER status");
    }
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_announcement'])) {
        // Add new announcement
        $date = $_POST['date'];
        $volume = $_POST['volume'];
        $issue = $_POST['issue'];
        $title = $_POST['title'];
        $description = $_POST['description'];
        
        // Handle file uploads
        $abstract_file = null;
        $pdf_file = null;
        
        if (isset($_FILES['abstract_file']) && !empty($_FILES['abstract_file']['name'])) {
            $abstract_file = basename($_FILES['abstract_file']['name']);
            move_uploaded_file($_FILES['abstract_file']['tmp_name'], UPLOAD_DIR . $abstract_file);
        }
        
        if (isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])) {
            $pdf_file = basename($_FILES['pdf_file']['name']);
            move_uploaded_file($_FILES['pdf_file']['tmp_name'], UPLOAD_DIR . $pdf_file);
        }
        
        // Insert into database
        $stmt = $db->prepare("INSERT INTO announcements (date, volume, issue, title, description, abstract_file, pdf_file) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$date, $volume, $issue, $title, $description, $abstract_file, $pdf_file]);
        
    } elseif (isset($_POST['edit_announcement'])) {
        // Edit existing announcement
        $id = $_POST['id'];
        $date = $_POST['date'];
        $volume = $_POST['volume'];
        $issue = $_POST['issue'];
        $title = $_POST['title'];
        $description = $_POST['description'];
        
        // Handle file uploads
        $abstract_file = $_POST['current_abstract'];
        $pdf_file = $_POST['current_pdf'];
        
        if (!empty($_FILES['abstract_file']['name'])) {
            // Delete old abstract file if exists
            if ($abstract_file && file_exists(UPLOAD_DIR . $abstract_file)) {
                unlink(UPLOAD_DIR . $abstract_file);
            }
            $abstract_file = basename($_FILES['abstract_file']['name']);
            move_uploaded_file($_FILES['abstract_file']['tmp_name'], UPLOAD_DIR . $abstract_file);
        }
        
        if (!empty($_FILES['pdf_file']['name'])) {
            // Delete old PDF file if exists
            if ($pdf_file && file_exists(UPLOAD_DIR . $pdf_file)) {
                unlink(UPLOAD_DIR . $pdf_file);
            }
            $pdf_file = basename($_FILES['pdf_file']['name']);
            move_uploaded_file($_FILES['pdf_file']['tmp_name'], UPLOAD_DIR . $pdf_file);
        }
        
        // Update database
        $stmt = $db->prepare("UPDATE announcements SET date=?, volume=?, issue=?, title=?, description=?, abstract_file=?, pdf_file=? WHERE id=?");
        $stmt->execute([$date, $volume, $issue, $title, $description, $abstract_file, $pdf_file, $id]);
    } elseif (isset($_POST['add_issue'])) {
        // Add new issue - using transaction to ensure data integrity
        $db->beginTransaction();
        
        try {
            $volume = $_POST['volume'];
            $issue = $_POST['issue'];
            $title = $_POST['title'];
            $description = $_POST['description'];
            $published_date = $_POST['published_date'];
            
            // Handle file upload
            $pdf_file = null;
            
            if (isset($_FILES['pdf_file']) && !empty($_FILES['pdf_file']['name'])) {
                $pdf_file = basename($_FILES['pdf_file']['name']);
                move_uploaded_file($_FILES['pdf_file']['tmp_name'], UPLOAD_DIR . $pdf_file);
            }
            
            // Insert issue into database
            $stmt = $db->prepare("INSERT INTO issues (volume, issue, title, description, published_date, pdf_file) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$volume, $issue, $title, $description, $published_date, $pdf_file]);
            
            // Get the inserted issue ID
            $issue_id = $db->lastInsertId();
            
            // Insert articles
            $article_titles = $_POST['article_titles'];
            $article_authors = $_POST['article_authors'];
            $article_pages = $_POST['article_pages'];
            $article_views = $_POST['article_views'];
            $article_keywords = $_POST['article_keywords'];
            $article_abstracts = $_POST['article_abstracts'];
            
            for ($i = 0; $i < count($article_titles); $i++) {
                $stmt = $db->prepare("INSERT INTO articles (issue_id, title, authors, pages, views, keywords, abstract) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$issue_id, $article_titles[$i], $article_authors[$i], $article_pages[$i], $article_views[$i], $article_keywords[$i], $article_abstracts[$i]]);
            }
            
            // Update article count
            $articles_count = count($article_titles);
            $pages_count = $_POST['total_pages'];
            $authors_count = $_POST['total_authors'];
            
            $stmt = $db->prepare("UPDATE issue_stats SET articles = ?, pages = ?, authors = ? WHERE id = 1");
            $stmt->execute([$articles_count, $pages_count, $authors_count]);
            
            $db->commit();
            
            header("Location: admin.php");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            die("Error processing issue: " . $e->getMessage());
        }
    } elseif (isset($_POST['edit_issue'])) {
        // Edit existing issue
        $db->beginTransaction();
        
        try {
            $id = $_POST['edit_issue_id'];
            $volume = $_POST['volume'];
            $issue = $_POST['issue'];
            $title = $_POST['title'];
            $description = $_POST['description'];
            $published_date = $_POST['published_date'];
            
            // Handle file upload
            $pdf_file = $_POST['current_pdf'];
            
            if (!empty($_FILES['pdf_file']['name'])) {
                // Delete old PDF file if exists
                if ($pdf_file && file_exists(UPLOAD_DIR . $pdf_file)) {
                    unlink(UPLOAD_DIR . $pdf_file);
                }
                $pdf_file = basename($_FILES['pdf_file']['name']);
                move_uploaded_file($_FILES['pdf_file']['tmp_name'], UPLOAD_DIR . $pdf_file);
            }
            
            // Update issue in database
            $stmt = $db->prepare("UPDATE issues SET volume=?, issue=?, title=?, description=?, published_date=?, pdf_file=? WHERE id=?");
            $stmt->execute([$volume, $issue, $title, $description, $published_date, $pdf_file, $id]);
            
            // Delete existing articles
            $stmt = $db->prepare("DELETE FROM articles WHERE issue_id = ?");
            $stmt->execute([$id]);
            
            // Insert updated articles
            $article_titles = $_POST['article_titles'];
            $article_authors = $_POST['article_authors'];
            $article_pages = $_POST['article_pages'];
            $article_views = $_POST['article_views'];
            $article_keywords = $_POST['article_keywords'];
            $article_abstracts = $_POST['article_abstracts'];
            
            for ($i = 0; $i < count($article_titles); $i++) {
                $stmt = $db->prepare("INSERT INTO articles (issue_id, title, authors, pages, views, keywords, abstract) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id, $article_titles[$i], $article_authors[$i], $article_pages[$i], $article_views[$i], $article_keywords[$i], $article_abstracts[$i]]);
            }
            
            // Update article count
            $articles_count = count($article_titles);
            $pages_count = $_POST['total_pages'];
            $authors_count = $_POST['total_authors'];
            
            $stmt = $db->prepare("UPDATE issue_stats SET articles = ?, pages = ?, authors = ? WHERE id = 1");
            $stmt->execute([$articles_count, $pages_count, $authors_count]);
            
            $db->commit();
            
            header("Location: admin.php");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            die("Error updating issue: " . $e->getMessage());
        }
    } elseif (isset($_POST['update_contact_status'])) {
        // Update contact submission status
        $id = $_POST['contact_id'];
        $status = $_POST['status'];
        $response = $_POST['response'] ?? '';
        
        $stmt = $db->prepare("UPDATE contact_submissions SET status = ?, admin_response = ? WHERE id = ?");
        $stmt->execute([$status, $response, $id]);
        
        header("Location: admin.php#contactSubmissions");
        exit();
    }
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // Get files to delete
    $stmt = $db->prepare("SELECT abstract_file, pdf_file FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete files
    if ($announcement['abstract_file'] && file_exists(UPLOAD_DIR . $announcement['abstract_file'])) {
        unlink(UPLOAD_DIR . $announcement['abstract_file']);
    }
    if ($announcement['pdf_file'] && file_exists(UPLOAD_DIR . $announcement['pdf_file'])) {
        unlink(UPLOAD_DIR . $announcement['pdf_file']);
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    
    header("Location: admin.php");
    exit();
}

// Handle issue delete action
if (isset($_GET['delete_issue_id'])) {
    $id = $_GET['delete_issue_id'];
    
    // Get files to delete
    $stmt = $db->prepare("SELECT pdf_file FROM issues WHERE id = ?");
    $stmt->execute([$id]);
    $issue = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete files
    if ($issue['pdf_file'] && file_exists(UPLOAD_DIR . $issue['pdf_file'])) {
        unlink(UPLOAD_DIR . $issue['pdf_file']);
    }
    
    // Delete from database (articles will be deleted automatically due to ON DELETE CASCADE)
    $stmt = $db->prepare("DELETE FROM issues WHERE id = ?");
    $stmt->execute([$id]);
    
    header("Location: admin.php");
    exit();
}

// Get counts
$submissions_count = $db->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$announcements_count = $db->query("SELECT COUNT(*) FROM announcements")->fetchColumn();
$issues_count = $db->query("SELECT COUNT(*) FROM issues")->fetchColumn();
$contact_submissions_count = $db->query("SELECT COUNT(*) FROM contact_submissions")->fetchColumn();
$new_contact_submissions = $db->query("SELECT COUNT(*) FROM contact_submissions WHERE status = 'new'")->fetchColumn();

// Get recent submissions
$recent_submissions = $db->query("SELECT * FROM submissions ORDER BY submission_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Get all announcements
$announcements = $db->query("SELECT * FROM announcements ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get all issues
$issues = $db->query("SELECT * FROM issues ORDER BY published_date DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get all contact submissions
$contact_submissions = $db->query("SELECT * FROM contact_submissions ORDER BY submission_date DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get issue stats
$issue_stats = $db->query("SELECT * FROM issue_stats LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Get announcement to edit if requested
$edit_announcement = null;
if (isset($_GET['edit_id'])) {
    $stmt = $db->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_announcement = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get issue to edit if requested
$edit_issue = null;
if (isset($_GET['edit_issue_id'])) {
    $stmt = $db->prepare("SELECT * FROM issues WHERE id = ?");
    $stmt->execute([$_GET['edit_issue_id']]);
    $edit_issue = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($edit_issue) {
        $stmt = $db->prepare("SELECT * FROM articles WHERE issue_id = ?");
        $stmt->execute([$_GET['edit_issue_id']]);
        $edit_issue_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - JETCET</title>
    <!-- Bootstrap CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Playfair+Display:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="admin.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f8f9fa;
            padding-top: 80px;
        }
        .navbar {
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        .stat-card {
            border-left: 4px solid #3498db;
            transition: transform 0.2s;
        }
        .stat-card.stat-card-announcements {
            border-left-color: #28a745;
        }
        .stat-card.stat-card-issues {
            border-left-color: #6f42c1;
        }
        .stat-card.stat-card-contacts {
            border-left-color: #17a2b8;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .submission-table th {
            background-color: #343a40;
            color: white;
        }
        .file-download {
            display: inline-block;
            padding: 8px 12px;
            background-color: #f8f9fa;
            border-radius: 4px;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        .announcement-item {
            border-left: 4px solid #28a745;
            padding-left: 15px;
            margin-bottom: 20px;
        }
        .issue-item {
            border-left: 4px solid #6f42c1;
            padding-left: 15px;
            margin-bottom: 20px;
        }
        .edit-btn {
            margin-right: 5px;
        }
        .article-entry {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        .remove-article {
            margin-top: 10px;
        }
        .status-new {
            color: #dc3545;
            font-weight: bold;
        }
        .status-in_progress {
            color: #fd7e14;
            font-weight: bold;
        }
        .status-resolved {
            color: #28a745;
            font-weight: bold;
        }
        .contact-submission {
            border-left: 4px solid #17a2b8;
            padding-left: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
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
                        <a class="nav-link" href="faq.html">
                            <i class="fas fa-question-circle me-1"></i>FAQs
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4 mb-5">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard Overview</h2>
                <p class="text-muted">Journal of Emerging Trends and Convergence in Engineering and Technology</p>
            </div>
        </div>

        <!-- Stats cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Submissions</h5>
                        <h2 class="card-text"><?php echo $submissions_count; ?></h2>
                        <p class="text-muted">All submissions received</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-card-announcements h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Announcements</h5>
                        <h2 class="card-text"><?php echo $announcements_count; ?></h2>
                        <p class="text-muted">All announcements published</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-card-issues h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Issues</h5>
                        <h2 class="card-text"><?php echo $issues_count; ?></h2>
                        <p class="text-muted">All issues published</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-card-contacts h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title">Contact Messages</h5>
                        <h2 class="card-text"><?php echo $contact_submissions_count; ?> <small class="text-danger">(<?php echo $new_contact_submissions; ?> new)</small></h2>
                        <p class="text-muted">All contact form submissions</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Submissions Management -->
        <div class="card mb-4" id="contactSubmissions">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Contact Form Submissions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive mb-4">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contact_submissions as $submission): ?>
                                <tr>
                                    <td>#<?php echo $submission['id']; ?></td>
                                    <td><?php echo htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']); ?></td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($submission['email']); ?>"><?php echo htmlspecialchars($submission['email']); ?></a></td>
                                    <td><?php echo htmlspecialchars($submission['subject']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $submission['category']))); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($submission['submission_date'])); ?></td>
                                    <td><span class="status-<?php echo str_replace(' ', '_', strtolower($submission['status'])); ?>"><?php echo ucfirst($submission['status']); ?></span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#viewSubmissionModal<?php echo $submission['id']; ?>">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modals for viewing contact submissions -->
        <?php foreach ($contact_submissions as $submission): ?>
        <div class="modal fade" id="viewSubmissionModal<?php echo $submission['id']; ?>" tabindex="-1" aria-labelledby="viewSubmissionModalLabel<?php echo $submission['id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="viewSubmissionModalLabel<?php echo $submission['id']; ?>">
                            Submission #<?php echo $submission['id']; ?> - <?php echo htmlspecialchars($submission['subject']); ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($submission['first_name'] . ' ' . $submission['last_name']); ?></p>
                                <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($submission['email']); ?>"><?php echo htmlspecialchars($submission['email']); ?></a></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($submission['phone']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Affiliation:</strong> <?php echo htmlspecialchars($submission['affiliation']); ?></p>
                                <p><strong>Category:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $submission['category']))); ?></p>
                                <p><strong>Submitted:</strong> <?php echo date('F j, Y \a\t g:i a', strtotime($submission['submission_date'])); ?></p>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Message:</h6>
                            <div class="border p-3 bg-light">
                                <?php echo nl2br(htmlspecialchars($submission['message'])); ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($submission['admin_response'])): ?>
                        <div class="mb-4">
                            <h6>Previous Response:</h6>
                            <div class="border p-3 bg-light">
                                <?php echo nl2br(htmlspecialchars($submission['admin_response'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="admin.php">
                            <input type="hidden" name="contact_id" value="<?php echo $submission['id']; ?>">
                            
                            <div class="mb-3">
                                <label for="response<?php echo $submission['id']; ?>" class="form-label">Response</label>
                                <textarea class="form-control" id="response<?php echo $submission['id']; ?>" name="response" rows="4" placeholder="Enter your response here..."><?php echo !empty($submission['admin_response']) ? htmlspecialchars($submission['admin_response']) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Update Status</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" id="statusNew<?php echo $submission['id']; ?>" value="new" <?php echo $submission['status'] === 'new' ? 'checked' : ''; ?>>
                                    <label class="form-check-label status-new" for="statusNew<?php echo $submission['id']; ?>">
                                        New
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" id="statusInProgress<?php echo $submission['id']; ?>" value="in_progress" <?php echo $submission['status'] === 'in_progress' ? 'checked' : ''; ?>>
                                    <label class="form-check-label status-in_progress" for="statusInProgress<?php echo $submission['id']; ?>">
                                        In Progress
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="status" id="statusResolved<?php echo $submission['id']; ?>" value="resolved" <?php echo $submission['status'] === 'resolved' ? 'checked' : ''; ?>>
                                    <label class="form-check-label status-resolved" for="statusResolved<?php echo $submission['id']; ?>">
                                        Resolved
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="submit" name="update_contact_status" class="btn btn-primary">Update</button>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Manage Announcements</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?php if ($edit_announcement): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_announcement['id']; ?>">
                        <input type="hidden" name="current_abstract" value="<?php echo $edit_announcement['abstract_file']; ?>">
                        <input type="hidden" name="current_pdf" value="<?php echo $edit_announcement['pdf_file']; ?>">
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="text" class="form-control" id="date" name="date" required
                                   value="<?php echo $edit_announcement ? $edit_announcement['date'] : ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="volume" class="form-label">Volume</label>
                            <input type="text" class="form-control" id="volume" name="volume" required
                                   value="<?php echo $edit_announcement ? $edit_announcement['volume'] : ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="issue" class="form-label">Issue</label>
                            <input type="text" class="form-control" id="issue" name="issue" required
                                   value="<?php echo $edit_announcement ? $edit_announcement['issue'] : ''; ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required
                                   value="<?php echo $edit_announcement ? $edit_announcement['title'] : ''; ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required><?php echo $edit_announcement ? $edit_announcement['description'] : ''; ?></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="abstract_file" class="form-label">Abstract File (Optional)</label>
                            <input type="file" class="form-control" id="abstract_file" name="abstract_file">
                            <?php if ($edit_announcement && $edit_announcement['abstract_file']): ?>
                                <small class="text-muted">Current file: <?php echo $edit_announcement['abstract_file']; ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="pdf_file" class="form-label">PDF File (Optional)</label>
                            <input type="file" class="form-control" id="pdf_file" name="pdf_file">
                            <?php if ($edit_announcement && $edit_announcement['pdf_file']): ?>
                                <small class="text-muted">Current file: <?php echo $edit_announcement['pdf_file']; ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <?php if ($edit_announcement): ?>
                            <button type="submit" name="edit_announcement" class="btn btn-success">Update Announcement</button>
                            <a href="admin.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_announcement" class="btn btn-primary">Add Announcement</button>
                        <?php endif; ?>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <h5>Current Announcements</h5>
                <div class="list-group">
                    <?php foreach ($announcements as $announcement): ?>
                    <div class="announcement-item">
                        <span class="news-date"><?php echo htmlspecialchars($announcement['date']); ?></span>
                        <span class="news-date">Volume <?php echo htmlspecialchars($announcement['volume']); ?> Issue <?php echo htmlspecialchars($announcement['issue']); ?></span>
                        <h5><?php echo htmlspecialchars($announcement['title']); ?></h5>
                        <p><?php echo nl2br(htmlspecialchars($announcement['description'])); ?></p>
                        <?php if ($announcement['abstract_file']): ?>
                            <a href="<?php echo UPLOAD_DIR . $announcement['abstract_file']; ?>" class="btn btn-sm btn-outline-secondary" download>
                                <i class="fas fa-file-alt me-1"></i>Download Abstract
                            </a>
                        <?php endif; ?>
                        <?php if ($announcement['pdf_file']): ?>
                            <a href="<?php echo UPLOAD_DIR . $announcement['pdf_file']; ?>" class="btn btn-sm btn-outline-secondary" download>
                                <i class="fas fa-file-pdf me-1"></i>Download PDF
                            </a>
                        <?php endif; ?>
                        <div class="mt-2">
                            <a href="admin.php?edit_id=<?php echo $announcement['id']; ?>" class="btn btn-sm btn-primary edit-btn">
                                <i class="fas fa-edit me-1"></i>Edit
                            </a>
                            <a href="admin.php?delete_id=<?php echo $announcement['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this announcement?')">
                                <i class="fas fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Issue Management -->
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-book me-2"></i>Manage Issues</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="issueForm">
                    <?php if ($edit_issue): ?>
                        <input type="hidden" name="edit_issue_id" value="<?php echo $edit_issue['id']; ?>">
                        <input type="hidden" name="current_pdf" value="<?php echo $edit_issue['pdf_file']; ?>">
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-2">
                            <label for="volume" class="form-label">Volume</label>
                            <input type="text" class="form-control" id="volume" name="volume" required
                                   value="<?php echo $edit_issue ? $edit_issue['volume'] : ''; ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="issue" class="form-label">Issue</label>
                            <input type="text" class="form-control" id="issue" name="issue" required
                                   value="<?php echo $edit_issue ? $edit_issue['issue'] : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="published_date" class="form-label">Published Date</label>
                            <input type="date" class="form-control" id="published_date" name="published_date" required
                                   value="<?php echo $edit_issue ? $edit_issue['published_date'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="title" class="form-label">Issue Title</label>
                            <input type="text" class="form-control" id="title" name="title" required
                                   value="<?php echo $edit_issue ? $edit_issue['title'] : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="pdf_file" class="form-label">PDF File</label>
                            <input type="file" class="form-control" id="pdf_file" name="pdf_file" accept=".pdf">
                            <?php if ($edit_issue && $edit_issue['pdf_file']): ?>
                                <small class="text-muted">Current file: <?php echo $edit_issue['pdf_file']; ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_issue ? $edit_issue['description'] : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h5>Articles</h5>
                    <div id="articlesContainer">
                        <?php if ($edit_issue && !empty($edit_issue_articles)): ?>
                            <?php foreach ($edit_issue_articles as $index => $article): ?>
                                <div class="article-entry card mb-3">
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-md-8">
                                                <label class="form-label">Article Title</label>
                                                <input type="text" class="form-control" name="article_titles[]" required
                                                       value="<?php echo htmlspecialchars($article['title']); ?>">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Pages</label>
                                                <input type="text" class="form-control" name="article_pages[]" required
                                                       value="<?php echo htmlspecialchars($article['pages']); ?>">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Views</label>
                                                <input type="number" class="form-control" name="article_views[]" required
                                                       value="<?php echo htmlspecialchars($article['views']); ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Authors</label>
                                                <input type="text" class="form-control" name="article_authors[]" required
                                                       value="<?php echo htmlspecialchars($article['authors']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Keywords (comma separated)</label>
                                                <input type="text" class="form-control" name="article_keywords[]" required
                                                       value="<?php echo htmlspecialchars($article['keywords']); ?>">
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-12">
                                                <label class="form-label">Abstract</label>
                                                <textarea class="form-control" name="article_abstracts[]" rows="3"><?php echo htmlspecialchars($article['abstract']); ?></textarea>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-article">Remove Article</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="article-entry card mb-3">
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-8">
                                            <label class="form-label">Article Title</label>
                                            <input type="text" class="form-control" name="article_titles[]" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Pages</label>
                                            <input type="text" class="form-control" name="article_pages[]" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Views</label>
                                            <input type="number" class="form-control" name="article_views[]" value="0" required>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Authors</label>
                                            <input type="text" class="form-control" name="article_authors[]" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Keywords (comma separated)</label>
                                            <input type="text" class="form-control" name="article_keywords[]" required>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Abstract</label>
                                            <textarea class="form-control" name="article_abstracts[]" rows="3"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-secondary mb-3" id="addArticleBtn">
                        <i class="fas fa-plus me-1"></i>Add Another Article
                    </button>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="total_pages" class="form-label">Total Pages</label>
                            <input type="number" class="form-control" id="total_pages" name="total_pages" required
                                   value="<?php echo $issue_stats ? $issue_stats['pages'] : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="total_authors" class="form-label">Total Authors</label>
                            <input type="number" class="form-control" id="total_authors" name="total_authors" required
                                   value="<?php echo $issue_stats ? $issue_stats['authors'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <?php if ($edit_issue): ?>
                            <button type="submit" name="edit_issue" class="btn btn-success">Update Issue</button>
                            <a href="admin.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_issue" class="btn btn-primary">Publish Issue</button>
                        <?php endif; ?>
                    </div>
                </form>
                
                <hr class="my-4">
                
                <h5>Published Issues</h5>
                <div class="list-group">
                    <?php foreach ($issues as $issue): ?>
                    <div class="issue-item">
                        <h5>Volume <?php echo htmlspecialchars($issue['volume']); ?>, Issue <?php echo htmlspecialchars($issue['issue']); ?></h5>
                        <p><strong>Published:</strong> <?php echo date('F Y', strtotime($issue['published_date'])); ?></p>
                        <p><?php echo nl2br(htmlspecialchars($issue['description'])); ?></p>
                        <?php if ($issue['pdf_file']): ?>
                            <a href="<?php echo UPLOAD_DIR . $issue['pdf_file']; ?>" class="btn btn-sm btn-outline-secondary" download>
                                <i class="fas fa-file-pdf me-1"></i>Download Full Issue
                            </a>
                        <?php endif; ?>
                        <div class="mt-2">
                            <a href="admin.php?edit_issue_id=<?php echo $issue['id']; ?>" class="btn btn-sm btn-primary edit-btn">
                                <i class="fas fa-edit me-1"></i>Edit
                            </a>
                            <a href="admin.php?delete_issue_id=<?php echo $issue['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this issue and all its articles?')">
                                <i class="fas fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Recent submissions -->
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Submissions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover submission-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_submissions as $submission): ?>
                                <tr>
                                    <td>#<?php echo $submission['submission_id']; ?></td>
                                    <td><?php echo htmlspecialchars($submission['paper_title']); ?></td>
                                    <td><?php echo htmlspecialchars($submission['corresponding_author']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($submission['submission_date'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- All submissions section -->
        <div class="row mb-4" id="submissions">
            <div class="col-12">
                <h2><i class="fas fa-file-alt me-2"></i>All Submissions</h2>
                <p class="text-muted">Complete list of all paper submissions</p>
            </div>
        </div>

        <?php
        // Get all submissions
        $all_submissions = $db->query("SELECT * FROM submissions ORDER BY submission_date DESC")->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($all_submissions as $submission): 
        ?>
            <div class="card mb-4" id="submission-<?php echo $submission['submission_id']; ?>">
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5><?php echo htmlspecialchars($submission['paper_title']); ?></h5>
                            <p class="text-muted"><?php echo ucfirst($submission['paper_type']); ?> - <?php echo ucfirst($submission['subject_area']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Submitted:</strong> <?php echo date('F j, Y \a\t g:i a', strtotime($submission['submission_date'])); ?></p>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6>Author Information</h6>
                            <p>
                                <strong>Corresponding Author:</strong> <?php echo htmlspecialchars($submission['corresponding_author']); ?><br>
                                <strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($submission['author_email']); ?>"><?php echo htmlspecialchars($submission['author_email']); ?></a><br>
                                <strong>Affiliation:</strong> <?php echo htmlspecialchars($submission['author_affiliation']); ?><br>
                                <strong>Country:</strong> <?php echo htmlspecialchars($submission['author_country']); ?>
                            </p>

                            <?php if (!empty($submission['co_authors'])): ?>
                                <h6 class="mt-3">Co-Authors</h6>
                                <p><?php echo nl2br(htmlspecialchars($submission['co_authors'])); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <h6>Keywords</h6>
                            <p><?php echo htmlspecialchars($submission['keywords']); ?></p>

                            <h6 class="mt-3">Abstract</h6>
                            <p><?php echo nl2br(htmlspecialchars($submission['paper_abstract'])); ?></p>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row">
                        <div class="col-12">
                            <h6>Files</h6>
                            <div class="mb-3">
                                <a href="<?php echo UPLOAD_DIR . $submission['manuscript_file']; ?>" class="file-download" download>
                                    <i class="fas fa-file-word me-2"></i>Download Manuscript
                                </a>
                            
                            <?php if (!empty($submission['figures_file'])): ?>
                                <a href="<?php echo UPLOAD_DIR . $submission['figures_file']; ?>" class="file-download" download>
                                    <i class="fas fa-file-image me-2"></i>Download Figures/Tables
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($submission['supplementary_file'])): ?>
                                <a href="<?php echo UPLOAD_DIR . $submission['supplementary_file']; ?>" class="file-download" download>
                                    <i class="fas fa-file-archive me-2"></i>Download Supplementary Materials
                                </a>
                            <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add article form
        document.getElementById('addArticleBtn').addEventListener('click', function() {
            const container = document.getElementById('articlesContainer');
            const newArticle = document.createElement('div');
            newArticle.className = 'article-entry card mb-3';
            newArticle.innerHTML = `
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label">Article Title</label>
                            <input type="text" class="form-control" name="article_titles[]" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Pages</label>
                            <input type="text" class="form-control" name="article_pages[]" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Views</label>
                            <input type="number" class="form-control" name="article_views[]" value="0" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Authors</label>
                            <input type="text" class="form-control" name="article_authors[]" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Keywords (comma separated)</label>
                            <input type="text" class="form-control" name="article_keywords[]" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label class="form-label">Abstract</label>
                            <textarea class="form-control" name="article_abstracts[]" rows="3"></textarea>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-article">Remove Article</button>
                </div>
            `;
            container.appendChild(newArticle);
            
            // Add remove event listener
            newArticle.querySelector('.remove-article').addEventListener('click', function() {
                container.removeChild(newArticle);
            });
        });

        // Add remove article functionality for existing remove buttons
        document.querySelectorAll('.remove-article').forEach(button => {
            button.addEventListener('click', function() {
                this.closest('.article-entry').remove();
            });
        });

        // Auto-calculate total pages and authors when article fields change
        document.addEventListener('input', function(e) {
            if (e.target.name === 'article_pages[]' || e.target.name === 'article_authors[]') {
                calculateTotals();
            }
        });

        function calculateTotals() {
            // Calculate total pages
            let totalPages = 0;
            document.querySelectorAll('input[name="article_pages[]"]').forEach(input => {
                const pages = input.value.split('-');
                if (pages.length === 2) {
                    totalPages += (parseInt(pages[1]) - parseInt(pages[0]) + 1;
                }
            });
            document.getElementById('total_pages').value = totalPages;

            // Calculate total authors (unique count)
            let authors = new Set();
            document.querySelectorAll('input[name="article_authors[]"]').forEach(input => {
                input.value.split(',').forEach(author => {
                    if (author.trim()) authors.add(author.trim());
                });
            });
            document.getElementById('total_authors').value = authors.size;
        }
    </script>
</body>
</html>