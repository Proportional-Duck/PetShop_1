<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../config/db.php';

$db = getDatabase();
$collection = $db->users;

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

    $existing = $collection->findOne(['email' => $email]);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'User already exists']);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $result = $collection->insertOne([
        'fname' => $fname,
        'lname' => $lname,
        'email' => $email,
        'password' => $hashedPassword,
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);

    echo json_encode(['success' => true, 'message' => 'Registration successful!']);

} elseif ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    $user = $collection->findOne(['email' => $email]);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'You are not a user. Please register first.']);
        exit;
    }

    if (password_verify($password, $user['password'])) {
        echo json_encode([
            'success' => true, 
            'message' => 'Login successful', 
            'user' => [
                'id' => (string)$user['_id'],
                'name' => isset($user['fname']) ? $user['fname'] . ' ' . $user['lname'] : 'User'
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Password wrong.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
