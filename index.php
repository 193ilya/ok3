<?php
// Настройки БД (логин и пароль совпадают с твоими от сервера/БД)
 $db_host = 'localhost'; // или адрес БД, если другой
 $db_name = 'твой_логин'; // ЗАМЕНИ НА СВОЙ ЛОГИН
 $db_user = 'твой_логин'; // ЗАМЕНИ НА СВОЙ ЛОГИН
 $db_pass = 'твой_пароль'; // ЗАМЕНИ НА СВОЙ ПАРОЛЬ

// Массив для ошибок и старых значений
 $errors = [];
 $old_values = [
    'full_name' => '', 'phone' => '', 'email' => '', 
    'birthdate' => '', 'gender' => '', 'bio' => '', 'languages' => []
];
 $success = false;

// Подключение к БД
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

// Получаем список языков из БД для отображения в форме
 $langs_stmt = $pdo->query("SELECT id, name FROM programming_language ORDER BY id");
 $languages_db = $langs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Обработка POST запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. ФИО: только буквы и пробелы, макс 150
    $full_name = trim($_POST['full_name'] ?? '');
    if (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s]{1,150}$/u', $full_name)) {
        $errors['full_name'] = 'Допустимы только буквы и пробелы (макс. 150 символов)';
    }
    $old_values['full_name'] = $full_name;

    // 2. Телефон: базовая проверка на цифры и знаки
    $phone = trim($_POST['phone'] ?? '');
    if (!preg_match('/^[\d\s\+\-\(\)]{5,20}$/', $phone)) {
        $errors['phone'] = 'Некорректный формат телефона';
    }
    $old_values['phone'] = $phone;

    // 3. E-mail
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный e-mail';
    }
    $old_values['email'] = $email;

    // 4. Дата рождения
    $birthdate = $_POST['birthdate'] ?? '';
    $date_obj = DateTime::createFromFormat('Y-m-d', $birthdate);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $birthdate || $birthdate >= date('Y-m-d')) {
        $errors['birthdate'] = 'Укажите корректную дату в прошлом';
    }
    $old_values['birthdate'] = $birthdate;

    // 5. Пол
    $gender = $_POST['gender'] ?? '';
    $allowed_genders = ['male', 'female', 'other'];
    if (!in_array($gender, $allowed_genders)) {
        $errors['gender'] = 'Выберите пол';
    }
    $old_values['gender'] = $gender;

    // 6. Любимый ЯП (множественный выбор)
    $selected_languages = $_POST['languages'] ?? [];
    if (empty($selected_languages)) {
        $errors['languages'] = 'Выберите хотя бы один язык';
    } else {
        $valid_lang_ids = array_column($languages_db, 'id');
        foreach ($selected_languages as $lang_id) {
            if (!in_array((int)$lang_id, $valid_lang_ids)) {
                $errors['languages'] = 'Передан недопустимый язык программирования';
                break;
            }
        }
    }
    $old_values['languages'] = $selected_languages;

    // 7. Биография
    $bio = trim($_POST['bio'] ?? '');
    $old_values['bio'] = $bio;

    // 8. Контракт
    if (!isset($_POST['contract'])) {
        $errors['contract'] = 'Необходимо принять контракт';
    }

    // Если нет ошибок — сохраняем в БД
    if (empty($errors)) {
        try {
            $pdo->beginTransaction(); // Начинаем транзакцию

            // Вставка основной заявки (Prepared Statement)
            $stmt = $pdo->prepare("INSERT INTO application (full_name, phone, email, birthdate, gender, bio, contract_accepted) 
                                   VALUES (:fn, :ph, :em, :bd, :gr, :bio, :ca)");
            $stmt->execute([
                ':fn' => $full_name,
                ':ph' => $phone,
                ':em' => $email,
                ':bd' => $birthdate,
                ':gr' => $gender,
                ':bio' => $bio,
                ':ca' => 1
            ]);

            // Получаем ID последней вставленной записи
            $app_id = $pdo->lastInsertId();

            // Вставка языков (тоже Prepared Statements в цикле)
            $stmt_lang = $pdo->prepare("INSERT INTO application_language (application_id, language_id) VALUES (:aid, :lid)");
            foreach ($selected_languages as $lang_id) {
                $stmt_lang->execute([':aid' => $app_id, ':lid' => $lang_id]);
            }

            $pdo->commit(); // Подтверждаем транзакцию
            $success = true;
            
            // Очищаем старые значения после успеха
            $old_values = [
                'full_name' => '', 'phone' => '', 'email' => '', 
                'birthdate' => '', 'gender' => '', 'bio' => '', 'languages' => []
            ];

        } catch (Exception $e) {
            $pdo->rollBack(); // Откат при ошибке
            $errors['db'] = 'Ошибка при сохранении в базу данных';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Форма регистрации</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; color: #333; display: flex; justify-content: center; padding: 40px 20px; }
        .form-container { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 600px; }
        h2 { text-align: center; margin-top: 0; color: #2c3e50; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        input[type="text"], input[type="tel"], input[type="email"], input[type="date"], textarea, select {
            width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; font-family: inherit;
        }
        .radio-group, .checkbox-group { display: flex; gap: 15px; align-items: center; }
        .radio-group label, .checkbox-group label { font-weight: normal; margin-bottom: 0; }
        select[multiple] { height: 150px; }
        .error { color: #e74c3c; font-size: 0.85em; margin-top: 5px; }
        .success { color: #27ae60; text-align: center; font-weight: bold; font-size: 1.2em; margin-bottom: 20px; }
        button { background: #3498db; color: white; border: none; padding: 12px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; width: 100%; transition: background 0.3s; }
        button:hover { background: #2980b9; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Регистрация</h2>

    <?php if ($success): ?>
        <div class="success">Данные успешно сохранены!</div>
    <?php endif; ?>

    <?php if (isset($errors['db'])): ?>
        <div class="error" style="text-align: center; margin-bottom: 15px;"><?= $errors['db'] ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <!-- ФИО -->
        <div class="form-group">
            <label>ФИО:</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($old_values['full_name']) ?>">
            <div class="error"><?= $errors['full_name'] ?? '' ?></div>
        </div>

        <!-- Телефон -->
        <div class="form-group">
            <label>Телефон:</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($old_values['phone']) ?>">
            <div class="error"><?= $errors['phone'] ?? '' ?></div>
        </div>

        <!-- E-mail -->
        <div class="form-group">
            <label>E-mail:</label>
            <input type="email" name="email" value="<?= htmlspecialchars($old_values['email']) ?>">
            <div class="error"><?= $errors['email'] ?? '' ?></div>
        </div>

        <!-- Дата рождения -->
        <div class="form-group">
            <label>Дата рождения:</label>
            <input type="date" name="birthdate" value="<?= htmlspecialchars($old_values['birthdate']) ?>">
            <div class="error"><?= $errors['birthdate'] ?? '' ?></div>
        </div>

        <!-- Пол -->
        <div class="form-group">
            <label>Пол:</label>
            <div class="radio-group">
                <label><input type="radio" name="gender" value="male" <?= ($old_values['gender'] == 'male') ? 'checked' : '' ?>> Мужской</label>
                <label><input type="radio" name="gender" value="female" <?= ($old_values['gender'] == 'female') ? 'checked' : '' ?>> Женский</label>
                <label><input type="radio" name="gender" value="other" <?= ($old_values['gender'] == 'other') ? 'checked' : '' ?>> Другое</label>
            </div>
            <div class="error"><?= $errors['gender'] ?? '' ?></div>
        </div>

        <!-- Любимый ЯП -->
        <div class="form-group">
            <label>Любимый язык программирования (зажмите Ctrl для множественного выбора):</label>
            <select name="languages[]" multiple="multiple">
                <?php foreach ($languages_db as $lang): ?>
                    <option value="<?= $lang['id'] ?>" 
                        <?= (in_array($lang['id'], $old_values['languages'])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="error"><?= $errors['languages'] ?? '' ?></div>
        </div>

        <!-- Биография -->
        <div class="form-group">
            <label>Биография:</label>
            <textarea name="bio" rows="4"><?= htmlspecialchars($old_values['bio']) ?></textarea>
        </div>

        <!-- Контракт -->
        <div class="form-group">
            <div class="checkbox-group">
                <label><input type="checkbox" name="contract" value="1" <?= (isset($_POST['contract']) || $success) ? '' : '' ?>> С контрактом ознакомлен(а)</label>
            </div>
            <div class="error"><?= $errors['contract'] ?? '' ?></div>
        </div>

        <button type="submit">Сохранить</button>
    </form>
</div>

</body>
</html>