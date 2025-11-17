<?php 
session_start(); 
include 'db.php';  

// Handle feedback deletion
if (isset($_GET['delete_feedback'])) {
    $feedback_id = intval($_GET['delete_feedback']);
    $delete_sql = "DELETE FROM feedback WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $feedback_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Feedback deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting feedback: " . $conn->error;
    }
    $stmt->close();
    
    header("Location: admin.php#feedback");
    exit();
}

// Handle book deletion
if (isset($_GET['delete_book'])) {
    $book_name = $_GET['delete_book'];
    $delete_sql = "DELETE FROM books WHERE name = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("s", $book_name);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Book deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting book: " . $conn->error;
    }
    $stmt->close();
    
    header("Location: admin.php#books");
    exit();
}

// Fetch all users 
$sql = "SELECT id, username, email, role FROM users"; 
$users_result = $conn->query($sql); 

// Fetch all feedback
$feedback_sql = "SELECT id, first_name, last_name, email, country, feedback_text, created_at FROM feedback ORDER BY created_at DESC";
$feedback_result = $conn->query($feedback_sql);

// Fetch all books
$books_sql = "SELECT * FROM books ORDER BY id DESC";
$books_result = $conn->query($books_sql);
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Manage Users, Books & Feedback</title>     
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .feedback-text {
            white-space: pre-wrap;
            word-wrap: break-word;
        }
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
        .nav-tabs .nav-link.active {
            font-weight: bold;
            border-bottom: 3px solid #3498db;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        .quantity-btn {
            background: #007bff;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .quantity-btn:hover {
            background: #0056b3;
        }
        .quantity-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        .quantity-display {
            font-weight: bold;
            font-size: 18px;
            min-width: 40px;
            text-align: center;
        }
        .stock-status {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .in-stock {
            background: #d4edda;
            color: #155724;
        }
        .low-stock {
            background: #fff3cd;
            color: #856404;
        }
        .out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }
        .card-img-top {
            height: 250px;
            object-fit: cover;
        }
        .purchases-table img {
            max-width: 100px;
            height: auto;
        }
    </style>
</head> 

<body class="bg-light">  

<!-- Header Section -->
<header class="header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h1>
                <p class="mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></p>
            </div>
        </div>
    </div>
</header>

<div class="container mb-5">     
    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab">
                <i class="fas fa-users me-1"></i> User Management
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="books-tab" data-bs-toggle="tab" data-bs-target="#books" type="button" role="tab">
                <i class="fas fa-book me-1"></i> Book Management
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="feedback-tab" data-bs-toggle="tab" data-bs-target="#feedback" type="button" role="tab">
                <i class="fas fa-comments me-1"></i> Feedback Management
            </button>
        </li>
    </ul>

    <div class="tab-content" id="adminTabsContent">
        <!-- Users Tab -->
        <div class="tab-pane fade show active" id="users" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-4 mt-4">         
                <h2 class="text-primary"><i class="fas fa-users-cog me-2"></i>User Management</h2>     
            </div>      
            
            <div class="table-responsive">         
                <table class="table table-striped table-bordered shadow">             
                    <thead class="table-dark">                 
                        <tr>                     
                            <th>ID</th>                     
                            <th>Username</th>                     
                            <th>Email</th>                     
                            <th>Role</th>                     
                            <th>Actions</th>                 
                        </tr>             
                    </thead>             
                    <tbody>             
                    <?php             
                    if ($users_result->num_rows > 0) {                 
                        while($user = $users_result->fetch_assoc()) {                     
                            echo "<tr>";                     
                            echo "<td>" . htmlspecialchars($user['id']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($user['username']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($user['email']) . "</td>";                     
                            echo "<td><span class='badge bg-" . ($user['role'] === 'admin' ? 'primary' : 'secondary') . "'>" . htmlspecialchars($user['role']) . "</span></td>";                     
                            echo "<td class='text-nowrap'>                             
                                    <a href='edit_user.php?id=" . $user['id'] . "' class='btn btn-sm btn-warning me-1'><i class='fas fa-edit me-1'></i>Edit</a>                             
                                    <a href='delete_user.php?id=" . $user['id'] . "' class='btn btn-sm btn-danger me-1' onclick='return confirm(\"Are you sure you want to delete this user?\")'><i class='fas fa-trash me-1'></i>Delete</a>                           
                                    <button class='btn btn-sm btn-info' onclick='showPurchases(" . $user['id'] . ")'><i class='fas fa-shopping-cart me-1'></i>View Purchases</button>
                                  </td>";                     
                            echo "</tr>";                 
                        }             
                    } else {                 
                        echo "<tr><td colspan='5' class='text-center'>No users found.</td></tr>";             
                    }             
                    ?>             
                    </tbody>         
                </table>     
            </div>
        </div>

        <!-- Books Tab -->
        <div class="tab-pane fade" id="books" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-4 mt-4">         
                <h2 class="text-info"><i class="fas fa-book-open me-2"></i>Book Management</h2>     
                <div>
                    <a href="AddBook.html" class="btn btn-success me-2"><i class="fas fa-plus me-1"></i> Add Book</a>
                    <button class="btn btn-danger" onclick="deleteBook()"><i class="fas fa-trash me-1"></i> Delete Book</button>
                </div>
            </div>      
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            
            <div class="row">
                <?php if ($books_result->num_rows > 0): ?>
                    <?php while ($book = $books_result->fetch_assoc()): ?>
                        <?php
                            $filename = basename($book['image_url']);
                            $quantity = isset($book['quantity']) ? (int)$book['quantity'] : 0;
                            $stockClass = '';
                            $stockText = '';
                            if ($quantity == 0) {
                                $stockClass = 'out-of-stock';
                                $stockText = 'Out of Stock';
                            } elseif ($quantity <= 5) {
                                $stockClass = 'low-stock';
                                $stockText = 'Low Stock';
                            } else {
                                $stockClass = 'in-stock';
                                $stockText = 'In Stock';
                            }
                        ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <img 
                                  src="image/<?php echo htmlspecialchars($filename); ?>" 
                                  class="card-img-top" 
                                  alt="<?php echo htmlspecialchars($book['name']); ?>" 
                                  onerror="this.onerror=null;this.src='image/default-book.png';" 
                                >
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($book['name']); ?></h5>
                                    <p class="card-text"><strong>Price:</strong> ₹<?php echo number_format($book['price'], 2); ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span><strong>Quantity:</strong></span>
                                        <span class="stock-status <?php echo $stockClass; ?>"><?php echo $stockText; ?></span>
                                    </div>
                                    
                                    <div class="quantity-controls">
                                        <button 
                                            class="quantity-btn" 
                                            onclick="updateQuantity(<?php echo $book['id']; ?>, -1, <?php echo $quantity; ?>)"
                                            <?php echo $quantity <= 0 ? 'disabled' : ''; ?>
                                        >-</button>
                                        <span class="quantity-display" id="qty-<?php echo $book['id']; ?>"><?php echo $quantity; ?></span>
                                        <button 
                                            class="quantity-btn" 
                                            onclick="updateQuantity(<?php echo $book['id']; ?>, 1, <?php echo $quantity; ?>)"
                                        >+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <p class="text-center">No books available yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Feedback Tab -->
        <div class="tab-pane fade" id="feedback" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-4 mt-4">         
                <h2 class="text-success"><i class="fas fa-comment-dots me-2"></i>Feedback Management</h2>     
            </div>      
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            
            <div class="table-responsive">         
                <table class="table table-striped table-bordered shadow">             
                    <thead class="table-success">                 
                        <tr>                     
                            <th>ID</th>                     
                            <th>Name</th>                     
                            <th>Email</th>                     
                            <th>Country</th>                     
                            <th>Feedback Preview</th>
                            <th>Date</th>                     
                            <th>Actions</th>                 
                        </tr>             
                    </thead>             
                    <tbody>             
                    <?php             
                    if ($feedback_result->num_rows > 0) {                 
                        while($feedback = $feedback_result->fetch_assoc()) {                     
                            $feedback_preview = strlen($feedback['feedback_text']) > 50 ? 
                                substr($feedback['feedback_text'], 0, 50) . '...' : 
                                $feedback['feedback_text'];
                            
                            echo "<tr>";                     
                            echo "<td>" . htmlspecialchars($feedback['id']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($feedback['first_name']) . " " . htmlspecialchars($feedback['last_name']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($feedback['email']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($feedback['country']) . "</td>";                     
                            echo "<td>" . htmlspecialchars($feedback_preview) . "</td>";
                            echo "<td>" . date('M j, Y H:i', strtotime($feedback['created_at'])) . "</td>";                     
                            echo "<td class='text-nowrap'>                             
                                    <button class='btn btn-sm btn-info me-1' onclick='showFeedback(" . $feedback['id'] . ", \"" . htmlspecialchars(addslashes($feedback['feedback_text'])) . "\")'><i class='fas fa-eye me-1'></i>View</button>
                                    <a href='admin.php?delete_feedback=" . $feedback['id'] . "' class='btn btn-sm btn-danger' onclick='return confirm(\"Are you sure you want to delete this feedback?\")'><i class='fas fa-trash me-1'></i>Delete</a>                           
                                  </td>";                     
                            echo "</tr>";                 
                        }             
                    } else {                 
                        echo "<tr><td colspan='7' class='text-center'>No feedback found.</td></tr>";             
                    }             
                    ?>             
                    </tbody>         
                </table>     
            </div>
        </div>
    </div>
</div>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-comment me-2"></i>Feedback Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="feedback-text" id="feedbackContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Purchases Modal -->
<div class="modal fade" id="purchasesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-shopping-cart me-2"></i>User Purchase History</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="purchasesContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 
<script>
function showFeedback(id, feedbackText) {
    document.getElementById('feedbackContent').textContent = feedbackText;
    var modal = new bootstrap.Modal(document.getElementById('feedbackModal'));
    modal.show();
}

function deleteBook() {
    var bookName = prompt("Enter the name of the book to delete:");
    if (bookName != null && bookName.trim() != "") {
        if (confirm("Are you sure you want to delete '" + bookName + "'?")) {
            window.location.href = "admin.php?delete_book=" + encodeURIComponent(bookName) + "#books";
        }
    }
}

function updateQuantity(bookId, change, currentQty) {
    var newQty = currentQty + change;
    
    if (newQty < 0) {
        alert("Quantity cannot be negative!");
        return;
    }
    
    if (confirm("Update quantity to " + newQty + "?")) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'update_quantity.php';
        
        var bookIdInput = document.createElement('input');
        bookIdInput.type = 'hidden';
        bookIdInput.name = 'book_id';
        bookIdInput.value = bookId;
        
        var quantityInput = document.createElement('input');
        quantityInput.type = 'hidden';
        quantityInput.name = 'new_quantity';
        quantityInput.value = newQty;
        
        form.appendChild(bookIdInput);
        form.appendChild(quantityInput);
        document.body.appendChild(form);
        form.submit();
    }
}

function showPurchases(userId) {
    fetch('get_purchase.php?user_id=' + userId)
        .then(response => response.text())
        .then(data => {
            document.getElementById('purchasesContent').innerHTML = data;
            var modal = new bootstrap.Modal(document.getElementById('purchasesModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error fetching purchases:', error);
            document.getElementById('purchasesContent').innerHTML = '<p class="text-danger">Error loading purchase history.</p>';
            var modal = new bootstrap.Modal(document.getElementById('purchasesModal'));
            modal.show();
        });
}

// Activate the appropriate tab based on URL hash
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash === '#feedback') {
        const feedbackTab = new bootstrap.Tab(document.getElementById('feedback-tab'));
        feedbackTab.show();
    } else if (window.location.hash === '#books') {
        const booksTab = new bootstrap.Tab(document.getElementById('books-tab'));
        booksTab.show();
    }
    
    const tabLinks = document.querySelectorAll('.nav-tabs .nav-link');
    tabLinks.forEach(link => {
        link.addEventListener('click', function() {
            tabLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
});
</script>

</body> 
</html>  

<?php $conn->close(); ?>