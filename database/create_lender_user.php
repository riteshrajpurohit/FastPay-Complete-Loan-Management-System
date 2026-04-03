<?php
/**
 * Script to create a lender user
 * Run this from command line: php database/create_lender_user.php
 * Or access via browser using your configured BASE_URL, e.g. BASE_URL . '/../database/create_lender_user.php'
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/db.php';

$email = 'lender@fastpay.com';
$password = 'lender123';
$name = 'Lender User';
$mobile = '9876543210';

// Check if user already exists
$stmt = DB::query('SELECT id, role FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
$existing = $stmt->fetch();

if ($existing) {
    // Update existing user to LENDER role
    DB::query(
        'UPDATE users SET role = "LENDER", status = "ACTIVE" WHERE id = :id',
        ['id' => (int)$existing['id']]
    );
    echo "✓ Updated user '{$email}' to LENDER role.\n";
} else {
    // Create new lender user
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    DB::query(
        'INSERT INTO users (name, email, mobile, password_hash, role, status)
         VALUES (:name, :email, :mobile, :password_hash, "LENDER", "ACTIVE")',
        [
            'name' => $name,
            'email' => $email,
            'mobile' => $mobile,
            'password_hash' => $passwordHash
        ]
    );
    echo "✓ Created lender user:\n";
    echo "  Email: {$email}\n";
    echo "  Password: {$password}\n";
    echo "  Role: LENDER\n\n";
}

echo "You can now login with:\n";
echo "  Email: {$email}\n";
echo "  Password: {$password}\n";
echo "\nOr update your existing user:\n";
echo "  UPDATE users SET role = 'LENDER' WHERE email = 'your-email@example.com';\n";

