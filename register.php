<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $username = filter_var($_POST['username'], FILTER_SANITIZE_STRING);
    $password = filter_var($_POST['password'], FILTER_SANITIZE_STRING);
    $age = filter_var($_POST['age'], FILTER_SANITIZE_NUMBER_INT);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $contactno = filter_var($_POST['contactno'], FILTER_SANITIZE_STRING);
    $address = filter_var($_POST['address'], FILTER_SANITIZE_STRING);
    $role = filter_var($_POST['role'], FILTER_SANITIZE_STRING);

    // Validate inputs
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>
                alert('Invalid email format.');
                window.location.href = 'login.html';
              </script>";
        exit;
    }
    if (!filter_var($age, FILTER_VALIDATE_INT) || $age < 1) {
        echo "<script>
                alert('Invalid age.');
                window.location.href = 'login.html';
              </script>";
        exit;
    }
    if (!in_array(strtolower($role), ['customer', 'admin'])) {
        echo "<script>
                alert('Invalid role selected.');
                window.location.href = 'login.html';
              </script>";
        exit;
    }

    // Check if email already exists
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        echo "<script>
                alert('Email already registered.');
                window.location.href = 'login.html';
              </script>";
        $stmt->close();
        $conn->close();
        exit;
    }
    $stmt->close();

    // Insert user into database (plain-text password)
    $sql = "INSERT INTO users (username, password, age, email, contactno, address, role) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $role = ucfirst(strtolower($role)); // Capitalize for ENUM consistency (e.g., 'customer' -> 'Customer')
    $stmt->bind_param("ssissss", $username, $password, $age, $email, $contactno, $address, $role);

    if ($stmt->execute()) {
        // Set session variables (optional, for consistency)
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['username'] = $username;
        echo "<script>
                alert('Registration successful!');
                window.location.href = 'login.html';
              </script>";
    } else {
        echo "<script>
                alert('Registration failed. Please try again.');
                window.location.href = 'login.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
}
?>