<?php
require_once __DIR__ . '/backend/config/db.php';

try {
    $db = getDatabase();
    $users = $db->users;

    $adminEmail = 'admin@petshop.com';
    $existing = $users->findOne(['email' => $adminEmail]);

    if ($existing) {
        $users->deleteOne(['email' => $adminEmail]);
        echo "Existing admin removed.\n";
    }

    $adminUser = [
        'fname' => 'Super',
        'lname' => 'Admin',
        'email' => $adminEmail,
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'role' => 'admin',
        'created_at' => date('c')
    ];

    $users->insertOne($adminUser);
    echo "Admin user created successfully.\nEmail: admin@petshop.com\nPassword: admin123\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
