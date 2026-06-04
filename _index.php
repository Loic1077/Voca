<?php include "header.php"; ?>
<?php
include "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// Ordner-ID optional
$folder_id = (int)($_GET['folder_id'] ?? 0);

if($folder_id){
    // Wörter in diesem Ordner
    $stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=? AND folder_id=? ORDER BY word");
    $stmt->execute([$_SESSION['user_id'], $folder_id]);
    $words = $stmt->fetchAll();

    // Ordnername abrufen
    $stmtFolder = $pdo->prepare("SELECT name FROM folders WHERE id=? AND user_id=?");
    $stmtFolder->execute([$folder_id, $_SESSION['user_id']]);
    $folder = $stmtFolder->fetch();

    echo "<h2>Ordner: ".htmlspecialchars($folder['name'])."</h2>";
    echo "<div class='folder-actions'>";
    echo "<a href='add.php?folder_id=$folder_id' class='btn'>Wort hinzufügen</a> ";
    echo "<a href='delete_folder.php?id=$folder_id' class='btn btn-delete' onclick='return confirm(\"本当にこのフォルダーを削除しますか？\")'>Ordner löschen</a> ";
    echo "<a href='index.php' class='btn'>Zurück zu allen Ordnern</a>";
    echo "</div>";

    if(!$words){
        echo "<p>Dieser Ordner ist leer.</p>";
        include "footer.php";
        exit;
    }

    // Wörter-Tabelle
    echo "<table class='word-table'>";
    echo "<thead><tr><th>単語</th><th>意味</th><th>難易度</th><th>Aktionen</th></tr></thead><tbody>";
    foreach($words as $w){
        echo "<tr>";
        echo "<td>".htmlspecialchars($w['word'])."</td>";
        echo "<td>".htmlspecialchars($w['translation'])."</td>";
        echo "<td>".htmlspecialchars($w['difficulty_level'])."</td>";
        echo "<td class='action-links'>
                <a href='edit.php?id={$w['id']}'>編集</a>
                <a href='delete.php?id={$w['id']}&folder_id=$folder_id'>削除</a>
              </td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    include "footer.php";
    exit;
}

// --- Alle Ordner und Wörter ohne Ordner anzeigen ---
$stmt = $pdo->prepare("SELECT * FROM folders WHERE user_id=? ORDER BY name");
$stmt->execute([$_SESSION['user_id']]);
$folders = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM vocabulary WHERE user_id=? AND folder_id IS NULL ORDER BY word");
$stmt->execute([$_SESSION['user_id']]);
$wordsNoFolder = $stmt->fetchAll();
?>

<h2>Ordner</h2>
<div class="folders">
<?php if($folders): ?>
    <?php foreach($folders as $f): ?>
        <div class="folder-card">
            <div class="folder-header">
                <a href="index.php?folder_id=<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></a>
                <div class="actions">
                    <a href="delete_folder.php?id=<?= $f['id'] ?>" class="btn btn-delete" onclick="return confirm('本当に削除しますか？')">löschen</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>Keine Ordner vorhanden.</p>
<?php endif; ?>
</div>
<a href="add_folder.php" class="btn">Neuen Ordner erstellen</a>

<h2>Wörter ohne Ordner</h2>
<?php if($wordsNoFolder): ?>
    <div class="words-no-folder">
    <?php foreach($wordsNoFolder as $w): ?>
        <div class="word-card">
            <p><strong><?= htmlspecialchars($w['word']) ?></strong></p>
            <p><?= htmlspecialchars($w['translation']) ?></p>
            <p>難易度: <?= htmlspecialchars($w['difficulty_level']) ?></p>
            <div class="actions">
                <a href="edit.php?id=<?= $w['id'] ?>">編集</a>
                <a href="delete.php?id=<?= $w['id'] ?>" onclick="return confirm('本当に削除しますか？')">削除</a>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php else: ?>
    <p>Keine Wörter ohne Ordner.</p>
<?php endif; ?>
<a href="add.php" class="btn">Neues Wort hinzufügen</a>

<?php include "footer.php"; ?>
