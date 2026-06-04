<?php
declare(strict_types=1);

// Usage:
// php tools/import_jmdict_to_vocabulary.php data/JMdict_e.gz 1 感情

$path   = $argv[1] ?? null;
$userId = (int)($argv[2] ?? 0);
$folder = $argv[3] ?? 'JMdict';

if (!$path || !file_exists($path) || $userId <= 0) {
    echo "Usage: php import_jmdict_to_vocabulary.php <JMdict.gz> <user_id> [folder]\n";
    exit(1);
}

require_once __DIR__ . '/../db.php';

/* ---------- Folder ---------- */
$getFolder = $pdo->prepare(
    "SELECT id FROM folders WHERE user_id = ? AND name = ?"
);
$createFolder = $pdo->prepare(
    "INSERT INTO folders (user_id, name) VALUES (?, ?)"
);

$getFolder->execute([$userId, $folder]);
$folderId = $getFolder->fetchColumn();

if (!$folderId) {
    $createFolder->execute([$userId, $folder]);
    $folderId = (int)$pdo->lastInsertId();
}

/* ---------- Insert ---------- */
$insert = $pdo->prepare(
    "INSERT INTO vocabulary
     (user_id, folder_id, word, reading, translation, difficulty_level)
     VALUES (?, ?, ?, ?, ?, 1)"
);

$reader = new XMLReader();
$reader->open(
    str_ends_with($path, '.gz')
        ? 'compress.zlib://' . $path
        : $path
);

$count = 0;
$inserted = 0;

while ($reader->read()) {
    if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'entry') {
        $outer = $reader->readOuterXML();
        if (!$outer) continue;

        try {
            $e = new SimpleXMLElement($outer);
        } catch (Exception) {
            continue;
        }

        // Wort (Kanji bevorzugt)
        $word = null;
        if (isset($e->k_ele[0]->keb)) {
            $word = (string)$e->k_ele[0]->keb;
        } elseif (isset($e->r_ele[0]->reb)) {
            $word = (string)$e->r_ele[0]->reb;
        }
        if (!$word) continue;

        // Reading
        $reading = isset($e->r_ele[0]->reb)
            ? (string)$e->r_ele[0]->reb
            : null;

        // Erste englische Übersetzung
        $translation = null;
        foreach ($e->sense as $s) {
            foreach ($s->gloss as $g) {
                if ((string)$g['xml:lang'] === 'en' || !$g['xml:lang']) {
                    $translation = trim((string)$g);
                    break 2;
                }
            }
        }
        if (!$translation) continue;

        try {
            $insert->execute([
                $userId,
                $folderId,
                $word,
                $reading,
                $translation
            ]);
            $inserted++;
        } catch (Exception) {
            // Duplikate ignorieren
        }

        if (++$count % 5000 === 0) {
            echo "Processed $count entries, inserted $inserted\n";
        }
    }
}

$reader->close();
echo "✅ Fertig: $inserted Wörter importiert\n";
