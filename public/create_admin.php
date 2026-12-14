<?php
// public/create_admin.php

// 1. Direct Database Connection (using your XAMPP defaults)
$host = '127.0.0.1';
$db   = 'krafborneo_db';
$user = 'root';
$pass = ''; // Usually empty for local XAMPP
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // 2. Create the password hash
    // Password will be: Admin@12345
    $hash = password_hash('Admin@12345', PASSWORD_BCRYPT);

    // 3. Insert the Admin
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, contact_no, address, postcode, city, state, password_hash, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'admin')");
    $stmt->execute([
        'Super Admin', 
        'admin@krafborneo.com', 
        '0123456789', 
        'Admin Address, 93000 Kuching', 
        '93000', 
        'Kuching', 
        'Sarawak', 
        $hash
    ]);
    
    echo "<h1>Success!</h1><p>Admin account created.</p><p>Email: <b>admin@krafborneo.com</b></p><p>Password: <b>Admin@12345</b></p>";
    
} catch (PDOException $e) {
    // If the email already exists, it will show a duplicate error.
    echo "Database Error: " . $e->getMessage();
}