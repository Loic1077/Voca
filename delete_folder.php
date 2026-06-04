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

// フォルダIDを取得
$folder_id = (int)($_POST['id'] ?? 0);

if($folder_id){
    // フォルダがユーザーに属しているか確認
    $stmtCheck = $pdo->prepare("SELECT * FROM folders WHERE id=? AND user_id=?");
    $stmtCheck->execute([$folder_id, $_SESSION['user_id']]);
    $folder = $stmtCheck->fetch();

    // フォルダが見つからない場合
    if(!$folder){
        flash_message('error', t('folder_not_found'));
        header("Location: index.php");
        exit;
    }

    // このフォルダ内のすべての単語を削除
    $stmtWords = $pdo->prepare("DELETE FROM vocabulary WHERE folder_id=? AND user_id=?");
    $stmtWords->execute([$folder_id, $_SESSION['user_id']]);

    // フォルダを削除
    $stmtDel = $pdo->prepare("DELETE FROM folders WHERE id=? AND user_id=?");
    $stmtDel->execute([$folder_id, $_SESSION['user_id']]);

    flash_message('success', t('delete_folder_success'));

    // ホームページへリダイレクト
    header("Location: index.php");
    exit;
}else{
    flash_message('error', t('invalid_request'));
    header("Location: index.php");
    exit;
}
?>
