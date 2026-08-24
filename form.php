<?php
function get_val($arr, $key) { return htmlspecialchars($arr[$key] ?? '', ENT_QUOTES, 'UTF-8'); }
 $langs_db = $pdo->query("SELECT id, name FROM programming_language ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Веб-сервис (Фронтенд + JS)</title>
    <style>
        
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; display: flex; justify-content: center; padding: 40px 20px; }
        .form-container { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 600px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="tel"], input[type="email"], input[type="date"], input[type="password"], textarea, select {
            width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }
        .input-error { border-color: #e74c3c !important; }
        .error { color: #e74c3c; font-size: 0.85em; margin-top: 3px; display: block; }
        .success { color: #27ae60; text-align: center; font-weight: bold; margin-bottom: 15px; background: #e8f8f0; padding: 10px; border-radius: 5px;}
        .credentials-box { background: #fff3cd; padding: 15px; border-radius: 5px; margin-bottom: 15px; text-align: center; }
        .credentials-box code { color: #d63384; font-weight: bold; }
        button { background: #3498db; color: white; border: none; padding: 10px; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; }
        .login-box { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        select[multiple] { height: 120px; }
    </style>
</head>
<body>

<div class="form-container">
    <h2><?= $is_logged_in ? 'Редактирование' : 'Регистрация' ?></h2>

    <?php if ($generated_credentials): ?>
        <div class="credentials-box" id="credBox">
            <strong>Сохраните данные для входа!</strong><br>
            Логин: <code><?= htmlspecialchars($generated_credentials['login']) ?></code><br>
            Пароль: <code><?= htmlspecialchars($generated_credentials['pass']) ?></code>
        </div>
    <?php endif; ?>

    <div id="jsSuccessMessage" class="success" style="display:none;"></div>
    
    <?php if ($success_message): ?>
        <div class="success"><?= $success_message ?></div>
    <?php endif; ?>

    <?php if ($is_logged_in): ?>
        <div style="text-align: right; margin-bottom: 10px;">
            <a href="?action=logout" style="color: #e74c3c; text-decoration: none;">Выйти</a>
        </div>
    <?php else: ?>
        <div class="login-box">
            <form id="loginForm" method="POST" action="/">
                <input type="hidden" name="form_action" value="login">
                <div style="display: flex; gap: 10px;">
                    <input type="text" name="login" placeholder="Логин" required style="flex:1">
                    <input type="password" name="password" placeholder="Пароль" required style="flex:1">
                    <button type="submit" style="width: auto;">Войти</button>
                </div>
                <span class="error"><?= $errors['login'] ?? '' ?></span>
            </form>
        </div>
    <?php endif; ?>

    <!-- ОСНОВНАЯ ФОРМА -->
    <!-- action пустой - отправляем на текущий роут -->
    <form id="mainForm" method="POST" action="/">
        <input type="hidden" name="form_action" value="<?= $is_logged_in ? 'update' : 'submit' ?>">

        <div class="form-group">
            <label>ФИО:</label>
            <input type="text" name="full_name" value="<?= get_val($user_data, 'full_name') ?>" class="<?= isset($errors['full_name']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['full_name'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>Телефон:</label>
            <input type="tel" name="phone" value="<?= get_val($user_data, 'phone') ?>" class="<?= isset($errors['phone']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['phone'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>E-mail:</label>
            <input type="email" name="email" value="<?= get_val($user_data, 'email') ?>" class="<?= isset($errors['email']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['email'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>Дата рождения:</label>
            <input type="date" name="birthdate" value="<?= get_val($user_data, 'birthdate') ?>" class="<?= isset($errors['birthdate']) ? 'input-error' : '' ?>">
            <span class="error"><?= $errors['birthdate'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>Пол:</label>
            <div style="display: flex; gap: 15px;">
                <label><input type="radio" name="gender" value="male" <?= (get_val($user_data, 'gender') == 'male') ? 'checked' : '' ?>> М</label>
                <label><input type="radio" name="gender" value="female" <?= (get_val($user_data, 'gender') == 'female') ? 'checked' : '' ?>> Ж</label>
                <label><input type="radio" name="gender" value="other" <?= (get_val($user_data, 'gender') == 'other') ? 'checked' : '' ?>> Другое</label>
            </div>
            <span class="error"><?= $errors['gender'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>Языки (Ctrl+Click):</label>
            <select name="languages[]" multiple="multiple" class="<?= isset($errors['languages']) ? 'input-error' : '' ?>">
                <?php foreach ($langs_db as $lang): ?>
                    <option value="<?= $lang['id'] ?>" <?= (in_array($lang['id'], $user_data['languages'] ?? [])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="error"><?= $errors['languages'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label>Биография:</label>
            <textarea name="bio" rows="3" class="<?= isset($errors['bio']) ? 'input-error' : '' ?>"><?= get_val($user_data, 'bio') ?></textarea>
            <span class="error"><?= $errors['bio'] ?? '' ?></span>
        </div>

        <div class="form-group">
            <label><input type="checkbox" name="contract" value="1" <?= (isset($user_data['contract']) || $is_logged_in) ? 'checked' : '' ?>> Контракт</label>
            <span class="error"><?= $errors['contract'] ?? '' ?></span>
        </div>

        <button type="submit"><?= $is_logged_in ? 'Сохранить изменения' : 'Зарегистрироваться' ?></button>
    </form>
</div>

<!-- ========================================== -->
<!-- JAVASCRIPT: Перехват формы и вызов REST API -->
<!-- ========================================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('mainForm');
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault(); // Отменяем стандартную перезагрузку страницы!

        // Собираем данные формы
        const formData = new FormData(form);
        const data = {
            full_name: formData.get('full_name'),
            phone: formData.get('phone'),
            email: formData.get('email'),
            birthdate: formData.get('birthdate'),
            gender: formData.get('gender'),
            bio: formData.get('bio'),
            contract: formData.has('contract') ? '1' : null,
            languages: formData.getAll('languages') // Для select multiple
        };

        // Простая клиентская валидация
        if (!data.contract) { alert('Примите контракт!'); return; }
        if (data.languages.length === 0) { alert('Выберите язык!'); return; }

        // Определяем метод и URL для REST API
        const isEdit = formData.get('form_action') === 'update';
        const method = isEdit ? 'PUT' : 'POST';
        // Если это редактирование, подставляем ID пользователя из PHP
        const url = isEdit ? `/api/users/<?= $_SESSION['user_id'] ?? 0 ?>` : '/api/users';

        try {
            const response = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (response.ok) {
                // Успех от API
                const successDiv = document.getElementById('jsSuccessMessage');
                
                if (!isEdit && result.login) {
                    // Показываем логин и пароль
                    successDiv.innerHTML = `<strong>Успех!</strong> Логин: <code>${result.login}</code> Пароль: <code>${result.password}</code>`;
                } else {
                    successDiv.innerText = result.message || 'Данные успешно сохранены';
                }
                successDiv.style.display = 'block';
                
                // Очищаем ошибки
                document.querySelectorAll('.error').forEach(el => el.innerText = '');
                document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

            } else {
                // Ошибки валидации от API (400 Bad Request)
                document.querySelectorAll('.error').forEach(el => el.innerText = '');
                document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));

                if (result.errors) {
                    for (let field in result.errors) {
                        const errorSpan = form.querySelector(`[name="${field}"]`)?.nextElementSibling;
                        if (errorSpan && errorSpan.classList.contains('error')) {
                            errorSpan.innerText = result.errors[field];
                            form.querySelector(`[name="${field}"]`).classList.add('input-error');
                        }
                    }
                }
            }
        } catch (error) {
            alert('Ошибка сети или сервера (JS)');
        }
    });
});
</script>

</body>
</html>