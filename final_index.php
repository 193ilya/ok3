<?php
session_start();
require_once 'db.php';
require_once 'functions.php';

 $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
 $valid_lang_ids = array_column($pdo->query("SELECT id FROM programming_language")->fetchAll(PDO::FETCH_ASSOC), 'id');

// ==========================================
// ОБРАБОТКА REST API (Возвращает JSON)
// ==========================================
if (strpos($uri, '/api/') === 0) {
    header('Content-Type: application/json; charset=utf-8');
    
    // Читаем JSON тело запроса
    $input = json_decode(file_get_contents('php://input'), true);

    // POST /api/users (Создание)
    if ($uri == '/api/users' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = saveApplication($pdo, $input, $valid_lang_ids);
        if ($result['success']) {
            http_response_code(201); // Created
            echo json_encode([
                'message' => 'Пользователь создан',
                'login' => $result['login'],
                'password' => $result['pass'],
                'profile_url' => "/?edit_id=" . $result['id']
            ]);
        } else {
            http_response_code(400); // Bad Request
            echo json_encode(['errors' => $result['errors']]);
        }
        exit;
    }

    // PUT /api/users/{id} (Обновление)
    if (preg_match('#^/api/users/(\d+)$#', $uri, $matches) && $_SERVER['REQUEST_METHOD'] === 'PUT') {
        $id = $matches[1];
        // Проверка авторизации (сессия)
        if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $id) {
            http_response_code(401);
            echo json_encode(['error' => 'Не авторизован']);
            exit;
        }
        
        $result = updateApplication($pdo, $id, $input, $valid_lang_ids);
        if ($result['success']) {
            echo json_encode(['message' => 'Данные обновлены']);
        } else {
            http_response_code(400);
            echo json_encode(['errors' => $result['errors']]);
        }
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'API метод не найден']);
    exit;
}

// ==========================================
// ОБРАБОТКА СТАНДАРТНЫХ HTML ЗАПРОСОВ (Fallback для отключенного JS)
// ==========================================
 $is_logged_in = isset($_SESSION['user_id']);
 $user_data = [];
 $errors = [];
 $success_message = '';
 $generated_credentials = null;

// Выход
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: /");
    exit;
}

if ($is_logged_in) {
    // Загрузка данных пользователя
    $stmt = $pdo->prepare("SELECT * FROM application WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt_langs = $pdo->prepare("SELECT language_id FROM application_language WHERE application_id = ?");
    $stmt_langs->execute([$_SESSION['user_id']]);
    $user_data['languages'] = array_column($stmt_langs->fetchAll(PDO::FETCH_ASSOC), 'language_id');

    // Стандартный POST (если JS выключен)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'update') {
        $result = updateApplication($pdo, $_SESSION['user_id'], $_POST, $valid_lang_ids);
        if ($result['success']) {
            $success_message = "Данные успешно обновлены (без JS)!";
            $user_data = array_merge($user_data, $_POST);
        } else {
            $errors = $result['errors'];
            $user_data = array_merge($user_data, $_POST);
        }
    }
} else {
    // Вход без JS
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'login') {
        $stmt = $pdo->prepare("SELECT id, password_hash FROM application WHERE login = ?");
        $stmt->execute([trim($_POST['login'] ?? '')]);
        $db_user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($db_user && password_verify($_POST['password'] ?? '', $db_user['password_hash'])) {
            $_SESSION['user_id'] = $db_user['id'];
            header("Location: /");
            exit;
        } else { $errors['login'] = "Неверный логин или пароль"; }
    }

    // Регистрация без JS
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'submit') {
        $result = saveApplication($pdo, $_POST, $valid_lang_ids);
        if ($result['success']) {
            $_SESSION['flash_credentials'] = ['login' => $result['login'], 'pass' => $result['pass']];
            header("Location: /");
            exit;
        } else {
            $errors = $result['errors'];
            $user_data = $_POST;
        }
    }

    // Чтение из сессии (одноразовый вывод пароля)
    if (isset($_SESSION['flash_credentials'])) {
        $generated_credentials = $_SESSION['flash_credentials'];
        unset($_SESSION['flash_credentials']);
    }
    
    // Дефолтные значения из Куки (Задание 4)
    if (empty($user_data)) {
        $user_data = [
            'full_name' => $_COOKIE['saved_full_name'] ?? '',
            'phone' => $_COOKIE['saved_phone'] ?? '',
            'email' => $_COOKIE['saved_email'] ?? '',
            'birthdate' => $_COOKIE['saved_birthdate'] ?? '',
            'gender' => $_COOKIE['saved_gender'] ?? '',
            'bio' => $_COOKIE['saved_bio'] ?? '',
            'languages' => isset($_COOKIE['saved_languages']) ? json_decode($_COOKIE['saved_languages'], true) : []
        ];
    }
}

// Подключаем шаблон
require_once 'templates/form.php';