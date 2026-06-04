# Import/Export Format Guide

## Export-Formate

### CSV (Comma-separated)
```
単語,読み方,翻訳,フォルダ,難易度
猫,ねこ,Katze,Tiere,1
犬,いぬ,Hund,Tiere,2
学校,,Schule,,1
```

### TXT (Tab-separated)
```
word	reading	translation	folder	difficulty_level
猫	ねこ	Katze	Tiere	1
犬	いぬ	Hund	Tiere	2
学校		Schule		1
```

## Import-Formate (flexibel)

Das Import-Script akzeptiert folgende Spalten-Variationen:

### Format 1: Vollständig (5 Spalten)
```
word, reading, translation, folder, difficulty_level
猫,ねこ,Katze,Tiere,1
```

### Format 2: Ohne Reading (4 Spalten)
```
word, translation, folder, difficulty_level
猫,Katze,Tiere,1
```

### Format 3: Minimal (2 Spalten)
```
word, translation
猫,Katze
犬,Hund
```

### Format 4: Mit Schwierigkeit (3 Spalten)
```
word, translation, difficulty_level
猫,Katze,2
犬,Hund,1
```

### Format 5: Mit Ordner (3 Spalten)
```
word, translation, folder
猫,Katze,Tiere
犬,Hund,Tiere
```

## Notizen

- **Reading** (Hiragana): Optional, kann leer sein
- **Folder** (Ordner): Wird automatisch erstellt, falls nicht existiert
- **Difficulty** (Schwierigkeit): Muss numerisch sein (1-5), Standard ist 1
- Das Script erkennt automatisch, ob die 3./4. Spalte ein Ordnername oder eine Zahl ist
- Beim Autodetekt: Wenn Reading nicht angegeben, wird die 2. Spalte als Translation behandelt

## Beispiel-Datei (vocabulary_example.txt)

```
単語	読み方	翻訳	フォルダ	難易度
猫	ねこ	Katze	Tiere	1
犬	いぬ	Hund	Tiere	2
木	き	Baum	Natur	1
水	みず	Wasser	Natur	1
学校	がっこう	Schule		2
```

Speichere als `vocabulary_example.txt` und importiere mit Format: **TXT (タブ区切り)**
