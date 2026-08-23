<?php
// === НАСТРОЙКИ БД ===
 $db_host = 'localhost';
 $db_name = 'u82259';
 $db_user = 'u82259'; 
 $db_pass = '1653840';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД");
}

// Получаем языки для выпадающего списка
 $langs_stmt = $pdo->query("SELECT id, name FROM programming_language ORDER BY id");
 $languages_db = $langs_stmt->fetchAll(PDO::FETCH_ASSOC);
 $valid_lang_ids = array_column($languages_db, 'id');

 $errors = [];
 $input_values = [];
 $success_message = '';

// === ОБРАБОТКА POST-ЗАПРОСА ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = $_POST;
    $validation_errors = [];

    // 1. ФИО (Только буквы и пробелы, макс 150)
    $fn = trim($post['full_name'] ?? '');
    if (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s]{1,150}$/u', $fn)) {
        $validation_errors['full_name'] = 'Допустимы только буквы (рус/eng) и пробелы. Максимум 150 символов.';
    }

    // 2. Телефон (Цифры, +, -, скобки, пробелы)
    $ph = trim($post['phone'] ?? '');
    if (!preg_match('/^[\d\+\-\(\)\s]{5,20}$/', $ph)) {
        $validation_errors['phone'] = 'Допустимы цифры, знак +, -, скобки () и пробелы.';
    }

    // 3. E-mail (Строгий Regex)
    $em = trim($post['email'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $em)) {
        $validation_errors['email'] = 'Некорректный формат e-mail (пример: user@mail.com).';
    }

    // 4. Дата рождения (Формат ГГГГ-ММ-ДД и логика)
    $bd = $post['birthdate'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bd) || !strtotime($bd) || $bd >= date('Y-m-d')) {
        $validation_errors['birthdate'] = 'Укажите корректную дату в формате ГГГГ-ММ-ДД в прошлом.';
    }

    // 5. Пол (Жестко заданный список)
    $gr = $post['gender'] ?? '';
    if (!in_array($gr, ['male', 'female', 'other'])) {
        $validation_errors['gender'] = 'Выберите корректный пол из предложенных вариантов.';
    }

    // 6. Любимый ЯП (Проверка что массив и ID валидны)
    $langs = $post['languages'] ?? [];
    if (empty($langs)) {
        $validation_errors['languages'] = 'Выберите хотя бы один язык программирования.';
    } else {
        foreach ($langs as $l_id) {
            if (!in_array((int)$l_id, $valid_lang_ids)) {
                $validation_errors['languages'] = 'Выбран недопустимый язык программирования.';
                break;
            }
        }
    }

    // 7. Биография (Любые символы, но ограничим длину для безопасности)
    $bio = trim($post['bio'] ?? '');
    if (strlen($bio) > 2000) {
        $validation_errors['bio'] = 'Биография слишком длинная (максимум 2000 символов).';
    }

    // 8. Контракт
    if (!isset($post['contract'])) {
        $validation_errors['contract'] = 'Необходимо поставить галочку согласия с контрактом.';
    }

    // === ЛОГИКА COOKIES И РЕДИРЕКТ ===
    if (!empty($validation_errors)) {
        // ОШИБКИ: Сохраняем ошибки и введенные данные в Cookies на время сессии (0 секунд)
        setcookie('form_errors', json_encode($validation_errors, JSON_UNESCAPED_UNICODE), 0, '/');
        setcookie('form_old_input', json_encode($post, JSON_UNESCAPED_UNICODE), 0, '/');
    } else {
        // УСПЕХ: Сохраняем в БД (транзакция как в Задании 3)
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO application (full_name, phone, email, birthdate, gender, bio, contract_accepted) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$fn, $ph, $em, $bd, $gr, $bio]);
            $app_id = $pdo->lastInsertId();

            $stmt_lang = $pdo->prepare("INSERT INTO application_language (application_id, language_id) VALUES (?, ?)");
            foreach ($langs as $l_id) {
                $stmt_lang->execute([$app_id, $l_id]);
            }
            $pdo->commit();

            // Сохраняем успешные данные в Cookies на 1 ГОД
            setcookie('saved_full_name', $fn, time() + 31536000, '/');
            setcookie('saved_phone', $ph, time() + 31536000, '/');
            setcookie('saved_email', $em, time() + 31536000, '/');
            setcookie('saved_birthdate', $bd, time() + 31536000, '/');
            setcookie('saved_gender', $gr, time() + 31536000, '/');
            setcookie('saved_bio', $bio, time() + 31536000, '/');
            setcookie('saved_languages', json_encode($langs), time() + 31536000, '/');
            
            // Флаг успешного сохранения (на 1 просмотр)
            setcookie('form_success', '1', 0, '/');
            
            // Чистим старые ошибки, если они были
            setcookie('form_errors', '', time() - 3600, '/');
            setcookie('form_old_input', '', time() - 3600, '/');

        } catch (Exception $e) {
            $pdo->rollBack();
            setcookie('form_errors', json_encode(['db' => 'Ошибка сохранения в БД']), 0, '/');
        }
    }

    // Редирект на эту же страницу (теперь это уже GET-запрос)
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// === ОБРАБОТКА GET-ЗАПРОСА (ЧТЕНИЕ COOKIES) ===

// 1. Проверяем успех
if (isset($_COOKIE['form_success'])) {
    $success_message = "Данные успешно сохранены!";
    setcookie('form_success', '', time() - 3600, '/'); // Удаляем после показа
}

// 2. Проверяем ошибки
if (isset($_COOKIE['form_errors'])) {
    $errors = json_decode($_COOKIE['form_errors'], true);
    setcookie('form_errors', '', time() - 3600, '/'); // Удаляем сразу после чтения!
}

// 3. Заполняем значения для формы
if (isset($_COOKIE['form_old_input'])) {
    // Приоритет 1: Восстанавливаем неправильные данные после ошибки
    $input_values = json_decode($_COOKIE['form_old_input'], true);
    setcookie('form_old_input', '', time() - 3600, '/'); // Удаляем сразу после чтения!
} else {
    // Приоритет 2: Подставляем успешные данные из долговременных Cookies (на 1 год)
    $input_values = [
        'full_name' => $_COOKIE['saved_full_name'] ?? '',
        'phone' => $_COOKIE['saved_phone'] ?? '',
        'email' => $_COOKIE['saved_email'] ?? '',
        'birthdate' => $_COOKIE['saved_birthdate'] ?? '',
        'gender' => $_COOKIE['saved_gender'] ?? '',
        'bio' => $_COOKIE['saved_bio'] ?? '',
        'languages' => isset($_COOKIE['saved_languages']) ? json_decode($_COOKIE['saved_languages'], true) : []
    ];
}

// Функция для удобного вывода значений в HTML
function get_val($arr, $key) {
    return htmlspecialchars($arr[$key] ?? '');
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Форма регистрации (Cookies)</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; color: #333; display: flex; justify-content: center; padding: 40px 20px; }
        .form-container { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 600px; }
        h2 { text-align: center; margin-top: 0; color: #2c3e50; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        input[type="text"], input[type="tel"], input[type="email"], input[type="date"], textarea, select {
            width: 100%; padding: 10px; border: 2px solid #ccc; border-radius: 5px; box-sizing: border-box; font-family: inherit; transition: border-color 0.3s;
        }
        /* Класс для подсветки ошибок красным */
        .input-error { border-color: #e74c3c !important; background-color: #fce4e4; }
        .radio-group, .checkbox-group { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .radio-group label, .checkbox-group label { font-weight: normal; margin-bottom: 0; }
        select[multiple] { height: 150px; }
        .error { color: #e74c3c; font-size: 0.85em; margin-top: 5px; display: block; }
        .success { color: #27ae60; text-align: center; font-weight: bold; font-size: 1.2em; margin-bottom: 20px; background: #e8f8f0; padding: 10px; border-radius: 5px;}
        button { background: #3498db; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; width: 100%; transition: background 0.3s; }
        button:hover { background: #2980b9; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Регистрация</h2>

    <?php if ($success_message): ?>
        <div class="success"><?= $success_message ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <!-- ФИО -->
        <div class="form-group">
            <label>ФИО:</label>
            <input type="text" name="full_name" value="<?= get_val($input_values, 'full_name') ?>" class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['full_name'] ?? '' ?></span>
        </div>

        <!-- Телефон -->
        <div class="form-group">
            <label>Телефон:</label>
            <input type="tel" name="phone" value="<?= get_val($input_values, 'phone') ?>" class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['phone'] ?? '' ?></span>
        </div>

        <!-- E-mail -->
        <div class="form-group">
            <label>E-mail:</label>
            <input type="email" name="email" value="<?= get_val($input_values, 'email') ?>" class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['email'] ?? '' ?></span>
        </div>

        <!-- Дата рождения -->
        <div class="form-group">
            <label>Дата рождения:</label>
            <input type="date" name="birthdate" value="<?= get_val($input_values, 'birthdate') ?>" class="<?= isset($errors['birthdate']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['birthdate'] ?? '' ?></span>
        </div>

        <!-- Пол -->
        <div class="form-group">
            <label>Пол:</label>
            <div class="radio-group">
                <label><input type="radio" name="gender" value="male" <?= (get_val($input_values, 'gender') == 'male') ? 'checked' : '' ?>> Мужской</label>
                <label><input type="radio" name="gender" value="female" <?= (get_val($input_values, 'gender') == 'female') ? 'checked' : '' ?>> Женский</label>
                <label><input type="radio" name="gender" value="other" <?= (get_val($input_values, 'gender') == 'other') ? 'checked' : '' ?>> Другое</label>
            </div>
            <span class="error"><?= $errors['gender'] ?? '' ?></span>
        </div>

        <!-- Любимый ЯП -->
        <div class="form-group">
            <label>Любимый язык программирования:</label>
            <select name="languages[]" multiple="multiple" class="<?= isset($errors['languages']) ? 'input-error' : '' ?>">
                <?php foreach ($languages_db as $lang): ?>
                    <option value="<?= $lang['id'] ?>" 
                        <?= (in_array($lang['id'], $input_values['languages'] ?? [])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="error"><?= $errors['languages'] ?? '' ?></span>
        </div>

        <!-- Биография -->
        <div class="form-group">
            <label>Биография:</label>
            <textarea name="bio" rows="4" class="<?= isset($errors['bio']) ? 'input-error' : '' ?>"><?= get_val($input_values, 'bio') ?></textarea>
            <span class="error"><?= $errors['bio'] ?? '' ?></span>
        </div>

        <!-- Контракт -->
        <div class="form-group">
            <div class="checkbox-group">
                <label style="color: <?= isset($errors['contract']) ? '#e74c3c' : 'inherit' ?>;"><input type="checkbox" name="contract" value="1" <?= (isset($input_values['contract'])) ? 'checked' : '' ?>> С контрактом ознакомлен(а)</label>
            </div>
            <span class="error"><?= $errors['contract'] ?? '' ?></span>
        </div>

        <button type="submit">Сохранить</button>
    </form>
</div>

</body>
</html>