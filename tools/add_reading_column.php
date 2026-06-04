<?php
// tools/add_reading_column.php
// Script to add 'reading' column to vocabulary table if it doesn't exist

require_once __DIR__ . '/../db.php';

try {
    // Check if column exists
    $checkSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='vocabulary' AND COLUMN_NAME='reading' AND TABLE_SCHEMA=DATABASE()";
    $stmt = $pdo->query($checkSql);
    $exists = $stmt->fetch();
    
    if($exists){
        echo "✓ Column 'reading' already exists in vocabulary table.\n";
    }else{
        // Add column
        $alterSql = "ALTER TABLE vocabulary ADD COLUMN reading VARCHAR(100) DEFAULT NULL AFTER word";
        $pdo->exec($alterSql);
        echo "✓ Column 'reading' successfully added to vocabulary table.\n";
    }
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
