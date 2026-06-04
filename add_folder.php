<?php
include "header.php";
include "db.php";

// ログインチェック
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// フォーム送信時に新しいフォルダを作成
if($_SERVER['REQUEST_METHOD'] === "POST"){
    // フォルダ名を取得
    $folder_name = trim($_POST['folder_name']);
    if($folder_name){
        // データベースにフォルダを追加
        $stmt = $pdo->prepare("INSERT INTO folders (user_id, name) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $folder_name]);
        // 作成後、ホームページへリダイレクト
        header("Location: index.php");
        exit;
    }
}
?>

<h2><?php echo t('create_folder_title'); ?></h2>
<form method="POST">
    <?php echo t('folder_name'); ?>: <input type="text" name="folder_name" required>
    <input type="submit" value="<?php echo t('create'); ?>">
</form>

<?php include "footer.php"; ?>
