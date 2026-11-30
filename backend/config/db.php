<?php
// backend/config/db.php
// Быстрое и надёжное подключение к базе данных MySQL (MAMP / phpMyAdmin)

class Database {
    public $conn = null;

    public function getConnection() {
        if ($this->conn !== null) {
            return $this->conn;
        }

        $dbName = "bookstore_db";

        // Порядок попыток оптимизирован для Mac MAMP (порт 8889):
        // 127.0.0.1 не делает лишних DNS-запросов и не виснет на IPv6 ::1
        $attempts = [
            // 1. MAMP Mac порт 8889 через 127.0.0.1 (пароль 'root') — самый быстрый
            ['dsn' => "mysql:host=127.0.0.1;port=8889;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => 'root'],
            // 2. MAMP Mac через UNIX-сокет
            ['dsn' => "mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => 'root'],
            // 3. MAMP Mac порт 8889 без пароля
            ['dsn' => "mysql:host=127.0.0.1;port=8889;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => ''],
            ['dsn' => "mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => ''],
            // 4. Стандартный UNIX-сокет
            ['dsn' => "mysql:unix_socket=/tmp/mysql.sock;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => 'root'],
            // 5. Стандартный порт 3306 (если MAMP переключили на дефолтные порты)
            ['dsn' => "mysql:host=127.0.0.1;port=3306;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => 'root'],
            ['dsn' => "mysql:host=127.0.0.1;port=3306;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => ''],
            // 6. Localhost (только если 127.0.0.1 не сработал)
            ['dsn' => "mysql:host=localhost;port=8889;dbname={$dbName};charset=utf8mb4", 'user' => 'root', 'pass' => 'root'],
        ];

        $errors = [];
        foreach ($attempts as $cfg) {
            try {
                $this->conn = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 1, // Быстрый таймаут 1 сек, чтобы не зависать
                ]);
                return $this->conn;
            } catch (PDOException $e) {
                $errors[] = $cfg['dsn'] . " [user=" . $cfg['user'] . "] => " . $e->getMessage();
            }
        }

        http_response_code(500);
        echo json_encode([
            "success" => false,
            "error" => "Ошибка подключения к MySQL в MAMP. Убедитесь, что сервер MySQL запущен в MAMP (зеленый индикатор) и база bookstore_db существует.",
            "details" => $errors
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}
