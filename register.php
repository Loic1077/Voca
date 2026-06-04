<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "db.php";
include "lang.php";

// セッションチェック: 既にログインしているなら、ホームページへ
if(isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit;
}

// フォーム送信時
if($_SERVER['REQUEST_METHOD'] == "POST"){
    include "security.php";
    if(!verify_csrf_token($_POST['csrf_token'] ?? null)){
        $error = t('invalid_request');
    } else {
        // フォーム入力を取得
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        // 入力チェック
        if(strlen($password) < 6){
            $error = t('password_length');
        } else {
            // パスワードをハッシュ化
            $password = password_hash($password, PASSWORD_DEFAULT);

            // データベースに新しいユーザーを追加
            $stmt = $pdo->prepare("INSERT INTO users (username,email,password) VALUES (?,?,?)");
            try {
                if($stmt->execute([$username, $email, $password])){
                    $success = t('register_success');
                } else {
                    $error = t('register_error');
                }
            } catch(PDOException $e){
                if(strpos($e->getMessage(), 'Duplicate') !== false){
                    $error = t('duplicate_user');
                } else {
                    $error = t('register_error');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<meta charset="UTF-8">
<title><?php echo t('register'); ?> - <?php echo t('app_title'); ?></title>
<link rel="stylesheet" href="assets/style.css">
<style>
    body {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        background: linear-gradient(135deg, #3b49df 0%, #5560ff 100%);
        margin: 0;
        font-family: Arial, sans-serif;
        padding: 20px;
    }
    .register-container {
        background: white;
        padding: 40px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        width: 300px;
        text-align: center;
        position: relative;
    }
    .lang-switcher {
        position: absolute;
        top: -50px;
        right: 0;
        background: white;
        padding: 8px 12px;
        border-radius: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .lang-switcher a {
        text-decoration: none;
        padding: 4px 8px;
        margin: 0 2px;
        border-radius: 4px;
        font-weight: bold;
    }
    .lang-switcher a.active {
        background: linear-gradient(135deg, #3b49df 0%, #5560ff 100%);
        color: white;
    }
    .lang-switcher a:not(.active) {
        color: #666;
    }
    .lang-switcher a:not(.active):hover {
        background: #f0f0f0;
    }
    .register-container h1 {
        color: #333;
        margin-bottom: 30px;
    }
    .register-container form {
        display: flex;
        flex-direction: column;
    }
    .register-container label {
        text-align: left;
        margin-top: 15px;
        color: #555;
        font-weight: bold;
    }
    .register-container input {
        padding: 10px;
        margin-top: 5px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }
    .register-container button {
        margin-top: 20px;
        padding: 12px;
        background: linear-gradient(135deg, #3b49df 0%, #5560ff 100%);
        color: white;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
    }
    .register-container button:hover {
        opacity: 0.9;
    }
    .error {
        color: red;
        margin-bottom: 15px;
        font-weight: bold;
    }
    .success {
        color: green;
        margin-bottom: 15px;
        font-weight: bold;
    }
    .login-link {
        margin-top: 20px;
    }
    .login-link a {
        color: #3b49df;
        text-decoration: none;
    }
    .login-link a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="register-container">
    <div class="lang-switcher">
        <a href="?lang=ja" class="<?php echo $lang == 'ja' ? 'active' : ''; ?>">🇯🇵</a>
        <a href="?lang=de" class="<?php echo $lang == 'de' ? 'active' : ''; ?>">🇩🇪</a>
    </div>
    <h1><?php echo t('register'); ?></h1>
    <?php if(isset($error)): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>
    <?php if(isset($success)): ?>
        <p class="success"><?php echo htmlspecialchars($success); ?></p>
        <p><a href="login.php"><?php echo t('go_to_login'); ?></a></p>
    <?php else: ?>
        <form method="POST">
            <?php echo csrf_field(); ?>
            <label><?php echo t('username'); ?>:</label>
            <input type="text" name="username" required>
            <label><?php echo t('email'); ?>:</label>
            <input type="email" name="email" required>
            <label><?php echo t('password'); ?>:</label>
            <input type="password" name="password" required>
            <button type="submit"><?php echo t('register'); ?></button>
        </form>
        <div class="login-link">
            <p><?php echo t('have_account'); ?> <a href="login.php"><?php echo t('login'); ?></a></p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
