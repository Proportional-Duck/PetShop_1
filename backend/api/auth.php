<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../config/db.php';

$pdo = getDatabase();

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

    try {
        // Check existing user using JSON extraction
        $stmt = $pdo->prepare("SELECT * FROM users WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$.email')) = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'User already exists']);
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $newUser = [
            'fname' => $fname,
            'lname' => $lname,
            'email' => $email,
            'password' => $hashedPassword,
            'created_at' => date('c') // ISO8601
        ];
        
        // Generate simulated Mongo ID (24 hex chars)
        $newId = bin2hex(random_bytes(12));
        $newUser['_id'] = $newId;

        $stmt = $pdo->prepare("INSERT INTO users (_id, data) VALUES (?, ?)");
        $stmt->execute([$newId, json_encode($newUser)]);

        echo json_encode(['success' => true, 'message' => 'Registration successful!']);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

} elseif ($action === 'login') {
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE JSON_UNQUOTE(JSON_EXTRACT(data, '$.email')) = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'You are not a user. Please register first.']);
            exit;
        }

        $user = json_decode($row['data'], true);

        if (password_verify($password, $user['password'])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Login successful', 
                'user' => [
                    'id' => $user['_id'],
                    'name' => isset($user['fname']) ? $user['fname'] . ' ' . $user['lname'] : 'User'
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Password wrong.']);
        }
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
