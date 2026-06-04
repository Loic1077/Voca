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
    // CSRF-Prüfung
    include "security.php";
    if(!verify_csrf_token($_POST['csrf_token'] ?? null)){
        $error = t('invalid_request');
    } else {
        // フォーム入力を取得
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        // データベースからユーザーを検索
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // ユーザーが存在し、パスワードが正しい場合
        if($user && password_verify($password, $user['password'])){
            // セッション固定化対策
            session_regenerate_id(true);
            // セッションにユーザー情報を保存
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            // ホームページへリダイレクト
            header("Location: index.php");
            exit;
        } else {
            // ログイン失敗
            $error = t('login_error');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<meta charset="UTF-8">
<title><?php echo t('login'); ?> - <?php echo t('app_title'); ?></title>
<link rel="stylesheet" href="assets/style.css">
<style>
    body {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        background: linear-gradient(135deg, #3b49df 0%, #5560ff 100%);
        margin: 0;
        font-family: Arial, sans-serif;
    }
    .login-container {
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
    .login-container h1 {
        color: #333;
        margin-bottom: 30px;
    }
    .login-container form {
        display: flex;
        flex-direction: column;
    }
    .login-container label {
        text-align: left;
        margin-top: 15px;
        color: #555;
        font-weight: bold;
    }
    .login-container input {
        padding: 10px;
        margin-top: 5px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }
    .login-container button {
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
    .login-container button:hover {
        opacity: 0.9;
    }
    .error {
        color: red;
        margin-bottom: 15px;
        font-weight: bold;
    }
    .register-link {
        margin-top: 20px;
    }
    .register-link a {
        color: #3b49df;
        text-decoration: none;
    }
    .register-link a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="login-container">
    <div class="lang-switcher">
        <a href="?lang=ja" class="<?php echo $lang == 'ja' ? 'active' : ''; ?>">🇯🇵</a>
        <a href="?lang=de" class="<?php echo $lang == 'de' ? 'active' : ''; ?>">🇩🇪</a>
    </div>
    <h1><?php echo t('login'); ?></h1>
    <?php if(isset($error)): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>
    <form method="POST">
        <?php echo csrf_field(); ?>
        <label><?php echo t('username'); ?>:</label>
        <input type="text" name="username" required>
        <label><?php echo t('password'); ?>:</label>
        <input type="password" name="password" required>
        <button type="submit"><?php echo t('login'); ?></button>
    </form>
    <div class="register-link">
        <p><?php echo t('no_account'); ?> <a href="register.php"><?php echo t('register'); ?></a></p>
    </div>
</div>
</body>
</html>
