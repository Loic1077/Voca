<?php
include "header.php";
include "db.php";

if(!isset($_SESSION['user_id']) || !isset($_GET['folder_id'])){
    header("Location: index.php");
    exit;
}

$folder_id = (int)$_GET['folder_id'];

// Ordner laden
$stmt = $pdo->prepare("SELECT * FROM folders WHERE id = ? AND user_id = ?");
$stmt->execute([$folder_id, $_SESSION['user_id']]);
$folder = $stmt->fetch();

if(!$folder){
    echo "<p>".t('folder_not_found')."</p>";
    include "footer.php";
    exit;
}

// Wörter im Ordner laden
$stmt2 = $pdo->prepare("SELECT * FROM vocabulary WHERE folder_id = ? AND user_id = ? ORDER BY word ASC");
$stmt2->execute([$folder_id, $_SESSION['user_id']]);
$words = $stmt2->fetchAll();
?>

<h2>フォルダー: <?= htmlspecialchars($folder['name']) ?></h2>

<a href="add.php?folder_id=<?= $folder['id'] ?>" class="btn">単語を追加</a>
<form class="action-form" method="post" action="delete_folder.php" onsubmit="return confirm('<?php echo t('really_delete'); ?>')">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?= $folder['id'] ?>">
    <button type="submit" class="btn btn-delete">フォルダーを削除</button>
</form>
<a href="index.php" class="btn">戻る</a>

<?php if($words): ?>
<table>
    <thead>
        <tr>
            <th>単語</th>
            <th>読み方</th>
            <th>翻訳</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($words as $word): ?>
        <tr>
            <td><?= htmlspecialchars($word['word']) ?></td>
            <td><?= htmlspecialchars($word['reading'] ?? '') ?></td>
            <td><?= htmlspecialchars($word['translation']) ?></td>
            <td class="action-links">
                <a href="edit.php?id=<?= $word['id'] ?>">編集</a>
                <form class="action-form" method="post" action="delete.php" onsubmit="return confirm('<?php echo t('really_delete'); ?>')">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?= $word['id'] ?>">
                    <input type="hidden" name="folder_id" value="<?= $folder_id ?>">
                    <button type="submit" class="delete">削除</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p>このフォルダーにはまだ単語はありません。</p>
<?php endif; ?>

<?php include "footer.php"; ?>
