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
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Get announcement data to delete files
    $stmt = $db->prepare("SELECT abstract_file, pdf_file FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete files if they exist
    if ($announcement['abstract_file'] && file_exists(UPLOAD_DIR . $announcement['abstract_file'])) {
        unlink(UPLOAD_DIR . $announcement['abstract_file']);
    }
    
    if ($announcement['pdf_file'] && file_exists(UPLOAD_DIR . $announcement['pdf_file'])) {
        unlink(UPLOAD_DIR . $announcement['pdf_file']);
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: admin.php");
exit();
?>