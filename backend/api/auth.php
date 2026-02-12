<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../config/db.php';

try {
    $db = getDatabase();
    $users = $db->users;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'register') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    $fname = $data['fname'] ?? '';
    $lname = $data['lname'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Email and password required']);
        exit;
    }

    // Check if user exists
    $existingUser = $users->findOne(['email' => $email]);
    if ($existingUser) {
        echo json_encode(['success' => false, 'message' => 'User already exists']);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $newUser = [
        'fname' => $fname,
        'lname' => $lname,
        'email' => $email,
        'password' => $hashedPassword,
        'role' => 'user', // Default role
        'created_at' => date('c')
    ];

    try {
        $result = $users->insertOne($newUser);
        echo json_encode(['success' => true, 'message' => 'Registration successful!']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error registering user: ' . $e->getMessage()]);
    }

} elseif ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    $user = $users->findOne(['email' => $email]);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'You are not a user. Please register first.']);
        exit;
    }

    $userArray = (array)$user;
    if (password_verify($password, $userArray['password'])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Login successful', 
            'user' => [
                'id' => (string)$userArray['_id'],
                'name' => isset($userArray['fname']) ? $userArray['fname'] . ' ' . $userArray['lname'] : 'User',
                'role' => isset($userArray['role']) ? $userArray['role'] : 'user'
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Password wrong.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
