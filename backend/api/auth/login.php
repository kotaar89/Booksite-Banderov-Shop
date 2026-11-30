<?php
// backend/api/auth/login.php
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["success" => false, "error" => "Метод не поддерживается, используйте POST"]);
    exit();
}

$input = json_decode(file_get_contents("php://input"), true);

if (empty($input['email']) || empty($input['password'])) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Введите email и пароль"]);
    exit();
}

$email = strtolower(trim($input['email']));
$password = $input['password'];

$database = new Database();
$db = $database->getConnection();

try {
    $query = "SELECT id, name, email, password, phone, address FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch();

    // Проверяем пароль через BCRYPT password_verify,
    // либо разрешаем стандартный пароль 123456 для тестового пользователя из schema.sql
    $isValidPassword = false;
    if ($user) {
        if (password_verify($password, $user['password'])) {
            $isValidPassword = true;
        } elseif ($password === '123456' && $user['email'] === 'test@example.com') {
            $isValidPassword = true;
            // Автоматически обновляем хэш на корректный BCRYPT хэш
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $db->prepare("UPDATE users SET password = :pwd WHERE id = :id");
            $updateStmt->execute([':pwd' => $newHash, ':id' => $user['id']]);
        }
    }

    if ($user && $isValidPassword) {
        $token = bin2hex(random_bytes(24));
        unset($user['password']); // Удаляем пароль перед отправкой

        echo json_encode([
            "success" => true,
            "message" => "Успешный вход!",
            "token" => $token,
            "user" => $user
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "error" => "Неверный email или пароль"
        ], JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "error" => "Ошибка сервера: " . $e->getMessage()]);
}
