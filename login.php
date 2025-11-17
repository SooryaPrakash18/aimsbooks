<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = filter_var($_POST['password'], FILTER_SANITIZE_STRING);

    // Validate inputs
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>
                alert('Invalid email format.');
                window.location.href = 'login.html';
              </script>";
        exit;
    }

    // Query to fetch user by email and password
    $sql = "SELECT id, username, password, role FROM users WHERE email = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // Successful login
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $role = strtolower($user['role']); // Lowercase for consistency

        if ($role === "admin") {
            echo "<script>
                    alert('Login successful! Welcome Admin {$user['username']}');
                    window.location.href = 'admin.php';
                  </script>";
        } else if ($role === "customer") {
            echo "<script>
                    alert('Login successful! Welcome {$user['username']}');
                    window.location.href = 'index.php';
                  </script>";
        } else {
            echo "<script>
                    alert('Unknown role. Please contact support.');
                    window.location.href = 'login.html';
                  </script>";
        }
    } else {
        echo "<script>
                alert('Invalid email or password.');
                window.location.href = 'login.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
}
?>