<?php
// セッションを開始
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

// セッションを破棄
session_destroy();

// ログインページへリダイレクト
header("Location: login.php");
exit;
