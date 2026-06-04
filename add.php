<?php
include "header.php";
include "db.php";

// ログインチェック
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// ドロップダウン用のフォルダを取得
$stmt = $pdo->prepare("SELECT * FROM folders WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$folders = $stmt->fetchAll();

// URLからフォルダIDを取得
$folder_id = $_GET['folder_id'] ?? null;

// フォーム送信時に新しい単語を追加
if($_SERVER['REQUEST_METHOD'] === "POST"){
    // フォーム入力を取得
    $word = trim($_POST['word']);
    $reading = trim($_POST['reading'] ?? '');
    $translation = trim($_POST['translation']);
    $difficulty = (int)$_POST['difficulty_level'];
    $folder_id_post = $_POST['folder_id'] ?: null;

    // CSRF-Prüfung
    if(!verify_csrf_token($_POST['csrf_token'] ?? null)){
        flash_message('error', t('invalid_request'));
        header("Location: index.php");
        exit;
    }

    // データベースに単語を追加
    $stmt2 = $pdo->prepare("INSERT INTO vocabulary (user_id, folder_id, word, reading, translation, difficulty_level) VALUES (?,?,?,?,?,?)");
    $stmt2->execute([$_SESSION['user_id'], $folder_id_post, $word, $reading ?: null, $translation, $difficulty]);

    // 追加後、ホームページへリダイレクト
    header("Location: index.php");
    exit;
}
?>

<h2><?php echo t('add_word_title'); ?></h2>
<form method="POST">
    <?php echo csrf_field(); ?>
    <label><?php echo t('japanese_word'); ?>:</label> <input type="text" name="word" required><br>
    <label><?php echo t('reading_hint'); ?>:</label> <input type="text" name="reading" placeholder="<?php echo t('example_reading'); ?>"><br>
    <label><?php echo t('german_word'); ?>:</label> <input type="text" name="translation" required><br>
    <label><?php echo t('difficulty_label'); ?>:</label> <input type="number" name="difficulty_level" min="1" max="5" value="1"><br>
    <label><?php echo t('folder'); ?>:</label> 
    <select name="folder_id">
        <option value=""><?php echo t('no_folder'); ?></option>
        <?php foreach($folders as $f): ?>
            <option value="<?= $f['id'] ?>" <?= ($folder_id == $f['id']) ? 'selected' : '' ?>><?= htmlspecialchars($f['name']) ?></option>
        <?php endforeach; ?>
    </select><br>
    <input type="submit" value="<?php echo t('add'); ?>">
</form>

<?php include "footer.php"; ?>

