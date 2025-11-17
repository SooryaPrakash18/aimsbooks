<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $description = $_POST['description'];

    // Handle image upload
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_tmp = $_FILES['image']['tmp_name'];
        $image_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $image_path = 'image/' . $image_name;
        if (move_uploaded_file($image_tmp, $image_path)) {
            $image_url = $image_path;
        } else {
            $_SESSION['error_message'] = "Error uploading image.";
            header("Location: add_book.php");
            exit();
        }
    }

    // Handle PDF upload
    $pdf_url = '';
    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
        $pdf_tmp = $_FILES['pdf']['tmp_name'];
        $pdf_name = uniqid() . '_' . basename($_FILES['pdf']['name']);
        $pdf_path = 'pdf/' . $pdf_name;
        if (move_uploaded_file($pdf_tmp, $pdf_path)) {
            $pdf_url = $pdf_path;
        } else {
            $_SESSION['error_message'] = "Error uploading PDF.";
            header("Location: add_book.php");
            exit();
        }
    }

    // Insert book into database
    if ($image_url && $pdf_url) {
        $sql = "INSERT INTO books (name, price, quantity, image_url, pdf_url, description) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdisss", $name, $price, $quantity, $image_url, $pdf_url, $description);

        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Book added successfully!";
            header("Location: admin.php#books");
            exit();
        } else {
            $_SESSION['error_message'] = "Error adding book: " . $conn->error;
            header("Location: add_book.php");
            exit();
        }
        $stmt->close();
    } else {
        $_SESSION['error_message'] = "Both image and PDF are required.";
        header("Location: add_book.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Book</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-weight: 700;
        }
    </style>
</head>
<body class="bg-light">
    <header class="header">
        <div class="container">
            <h1><i class="fas fa-book me-2"></i>Add New Book</h1>
        </div>
    </header>

    <div class="container">
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="shadow p-4 bg-white rounded">
            <div class="mb-3">
                <label for="name" class="form-label">Book Name</label>
                <input type="text" class="form-control" id="name" name="name" required>
            </div>
            <div class="mb-3">
                <label for="price" class="form-label">Price (₹)</label>
                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
            </div>
            <div class="mb-3">
                <label for="quantity" class="form-label">Quantity</label>
                <input type="number" class="form-control" id="quantity" name="quantity" required>
            </div>
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
            </div>
            <div class="mb-3">
                <label for="image" class="form-label">Book Image</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*" required>
            </div>
            <div class="mb-3">
                <label for="pdf" class="form-label">Book PDF</label>
                <input type="file" class="form-control" id="pdf" name="pdf" accept=".pdf" required>
            </div>
            <button type="submit" class="btn btn-success"><i class="fas fa-plus me-1"></i>Add Book</button>
            <a href="admin.php#books" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i>Back to Dashboard</a>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>