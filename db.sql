-- Create and use database
CREATE DATABASE IF NOT EXISTS userdb;
USE userdb;

-- Users table
-- Stores user information for authentication and orders
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL, -- Should store hashed passwords
    age INT,
    email VARCHAR(100) UNIQUE NOT NULL, -- Enforce unique email
    contactno VARCHAR(15),
    address TEXT,
    role ENUM('Admin', 'Customer') NOT NULL DEFAULT 'Customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table
-- Stores book information for the bookstore
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_url VARCHAR(255), -- URL or path to book image
    image_hash VARCHAR(32), -- Hash for image integrity (e.g., MD5)
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0, -- Stock quantity
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cart table
-- Stores user-specific cart items (added for user-specific carts)
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    book_title VARCHAR(255) NOT NULL, -- Denormalized for display purposes
    price DECIMAL(10,2) NOT NULL, -- Denormalized to preserve price at time of adding to cart
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    UNIQUE (user_id, book_id) -- Prevent duplicate book entries for the same user
);

-- Orders table
-- Stores order information linked to users
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    user_id INT NOT NULL, -- Required to link to user
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- Added to store total order amount
    status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Order items table
-- Stores individual items within an order
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL, -- Price per unit at time of order
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT
);

-- Admin table
-- Stores admin credentials (potentially redundant with users table if roles are managed there)
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Should store hashed passwords
    role ENUM('admin', 'customer') NOT NULL DEFAULT 'admin',
    last_login DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Book log table
-- Tracks changes to book inventory
CREATE TABLE IF NOT EXISTS book_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT, -- Added to link to books table
    book_image VARCHAR(255),
    image_url VARCHAR(500),
    action VARCHAR(20) NOT NULL, -- e.g., 'add', 'update', 'delete'
    quantity INT DEFAULT 0,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    old_quantity INT DEFAULT NULL,
    new_quantity INT DEFAULT NULL,
    book_name VARCHAR(255),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE SET NULL
);

-- Feedback table
-- Stores user feedback
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT, -- Added to link feedback to users
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    country VARCHAR(100) NOT NULL,
    feedback_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Clear users table (optional, for testing)
TRUNCATE TABLE users;

-- Show users table structure
DESCRIBE users;

-- Show all tables
SHOW TABLES;

-- Show books table structure
DESCRIBE books;

-- Show book_log entries
SELECT * FROM book_log;

-- Show cart table structure
DESCRIBE cart;