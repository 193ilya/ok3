<?php
// Общая функция валидации (из Задания 4/5)
function validateFormData($data, $valid_lang_ids) {
    $errors = [];
    if (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s]{1,150}$/u', trim($data['full_name'] ?? ''))) {
        $errors['full_name'] = 'Допустимы только буквы и пробелы (макс 150).';
    }
    if (!preg_match('/^[\d\+\-\(\)\s]{5,20}$/', trim($data['phone'] ?? ''))) {
        $errors['phone'] = 'Допустимы цифры, +, -, (), пробелы.';
    }
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', trim($data['email'] ?? ''))) {
        $errors['email'] = 'Некорректный e-mail.';
    }
    $bd = $data['birthdate'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bd) || !strtotime($bd) || $bd >= date('Y-m-d')) {
        $errors['birthdate'] = 'Некорректная дата.';
    }
    if (!in_array($data['gender'] ?? '', ['male', 'female', 'other'])) {
        $errors['gender'] = 'Выберите пол.';
    }
    $langs = $data['languages'] ?? [];
    if (empty($langs)) {
        $errors['languages'] = 'Выберите хотя бы один язык.';
    } else {
        foreach ($langs as $l_id) {
            if (!in_array((int)$l_id, $valid_lang_ids)) { $errors['languages'] = 'Недопустимый ЯП.'; break; }
        }
    }
    if (strlen(trim($data['bio'] ?? '')) > 2000) { $errors['bio'] = 'Слишком длинная биография.'; }
    if (!isset($data['contract'])) { $errors['contract'] = 'Примите контракт.'; }
    
    return $errors;
}

// Общая функция сохранения новой заявки
function saveApplication($pdo, $data, $valid_lang_ids) {
    $errors = validateFormData($data, $valid_lang_ids);
    if (!empty($errors)) return ['success' => false, 'errors' => $errors];

    $new_login = 'user_' . bin2hex(random_bytes(4));
    $new_pass = bin2hex(random_bytes(4));
    $hash = password_hash($new_pass, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO application (full_name, phone, email, birthdate, gender, bio, contract_accepted, login, password_hash) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)");
        $stmt->execute([$data['full_name'], $data['phone'], $data['email'], $data['birthdate'], $data['gender'], $data['bio'], $new_login, $hash]);
        $app_id = $pdo->lastInsertId();

        $stmt_lang = $pdo->prepare("INSERT INTO application_language (application_id, language_id) VALUES (?, ?)");
        foreach ($data['languages'] as $l_id) { $stmt_lang->execute([$app_id, $l_id]); }
        $pdo->commit();

        return ['success' => true, 'id' => $app_id, 'login' => $new_login, 'pass' => $new_pass];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['db' => 'Ошибка БД']];
    }
}

// Общая функция обновления заявки
function updateApplication($pdo, $id, $data, $valid_lang_ids) {
    $errors = validateFormData($data, $valid_lang_ids);
    if (!empty($errors)) return ['success' => false, 'errors' => $errors];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE application SET full_name=?, phone=?, email=?, birthdate=?, gender=?, bio=? WHERE id=?");
        $stmt->execute([$data['full_name'], $data['phone'], $data['email'], $data['birthdate'], $data['gender'], $data['bio'], $id]);
        
        $pdo->prepare("DELETE FROM application_language WHERE application_id = ?")->execute([$id]);
        $stmt_lang = $pdo->prepare("INSERT INTO application_language (application_id, language_id) VALUES (?, ?)");
        foreach ($data['languages'] as $l_id) { $stmt_lang->execute([$id, $l_id]); }
        $pdo->commit();

        return ['success' => true];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['db' => 'Ошибка обновления БД']];
    }
}