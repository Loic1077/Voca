<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "db.php";
include "lang.php";
include "security.php";

// ログインチェック
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)){
    flash_message('error', t('invalid_request'));
    header("Location: index.php");
    exit;
}

// IDを取得
$id = (int)($_POST['id'] ?? 0);
$folder_id = isset($_POST['folder_id']) ? (int)$_POST['folder_id'] : 0;

if($id <= 0){
    flash_message('error', t('invalid_request'));
    header("Location: index.php" . ($folder_id > 0 ? "?folder_id=$folder_id" : ""));
    exit;
}

// 単語を削除
$stmt = $pdo->prepare("DELETE FROM vocabulary WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION['user_id']]);

if($stmt->rowCount() > 0){
    flash_message('success', t('delete_word_success'));
}

// フォルダIDがある場合、フォルダページへリダイレクト
if($folder_id > 0){
    header("Location: index.php?folder_id=$folder_id");
}else{
    // ない場合、ホームページへリダイレクト
    header("Location: index.php");
}
exit;
