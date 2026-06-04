<?php
include "header.php";
include "db.php";

// ログインチェック
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// IDから単語を取得
$id = (int)$_GET['id'];

// 単語データを取得
$stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION['user_id']]);
$word = $stmt->fetch();

// 単語が見つからない場合
if(!$word){
    die(t('word_not_found'));
}

// フォーム送信時に単語を更新
if($_SERVER['REQUEST_METHOD'] == "POST"){
    // CSRF-Prüfung
    if(!verify_csrf_token($_POST['csrf_token'] ?? null)){
        echo "<p>".t('invalid_request')."</p>";
    } else {
        // フォーム入力を取得
        $word_txt = trim($_POST['word']);
        $translation = trim($_POST['translation']);
        $difficulty = (int)$_POST['difficulty_level'];
        $folder_id = $_POST['folder_id'] ? (int)$_POST['folder_id'] : null;

        // データベースを更新
        $stmt = $pdo->prepare("UPDATE vocabulary SET word=?, translation=?, folder_id=?, difficulty_level=? WHERE id=? AND user_id=?");
        if($stmt->execute([$word_txt, $translation, $folder_id, $difficulty, $id, $_SESSION['user_id']])){
            echo "<p>".t('update_success')." <a href='index.php'>".t('back')."</a></p>";
        } else {
            echo "<p>".t('update_failed')."</p>";
        }
    }
}

// フォルダリストを取得
$stmtFolders = $pdo->prepare("SELECT * FROM folders WHERE user_id=?");
$stmtFolders->execute([$_SESSION['user_id']]);
$folders = $stmtFolders->fetchAll();
?>

<h2><?php echo t('edit_word_title'); ?></h2>
<form method="POST">
    <?php echo csrf_field(); ?>
    <label><?php echo t('japanese_word'); ?>:</label> <input type="text" name="word" value="<?= htmlspecialchars($word['word']) ?>" required><br>
    <label><?php echo t('german_word'); ?>:</label> <input type="text" name="translation" value="<?= htmlspecialchars($word['translation']) ?>" required><br>
    <label><?php echo t('folder'); ?>:</label> 
    <select name="folder_id">
        <option value=""><?php echo t('no_folder'); ?></option>
        <?php foreach($folders as $folder): ?>
            <option value="<?= $folder['id'] ?>" <?= $word['folder_id']==$folder['id']?'selected':'' ?>>
                <?= htmlspecialchars($folder['name']) ?>
            </option>
        <?php endforeach; ?>
    </select><br>
    <label><?php echo t('difficulty_label'); ?>:</label> <input type="number" name="difficulty_level" min="1" max="5" value="<?= $word['difficulty_level'] ?>"><br>
    <input type="submit" value="<?php echo t('update'); ?>">
</form>

<?php include "footer.php"; ?>

