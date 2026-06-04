# Voca - Japanese Vocabulary Trainer (PHP + MySQL)

A web-based vocabulary trainer for Japanese learners.
This project was built as a practical full-stack learning app with user authentication, folder-based organization, quiz modes, and CSV/TXT import-export.

## Why This Project

I am currently job hunting in Japan (就職活動), and this repository demonstrates:
- Full-stack web development with PHP and MySQL
- Practical CRUD design and secure session-based authentication
- Internationalization (Japanese and German UI)
- Data portability with import/export
- Product thinking for language learning workflows

## Main Features

- User registration and login
- Vocabulary CRUD (add, edit, delete)
- Folder management
- Flashcard mode
- Multiple-choice quiz mode
- Difficulty level tracking
- CSV/TXT import and export
- Language switcher (Japanese / German)
- CSRF protection for sensitive form actions

## Tech Stack

- Backend: PHP (PDO)
- Database: MySQL / MariaDB
- Frontend: HTML, CSS, vanilla JavaScript
- Runtime: XAMPP (Apache + MySQL)

## Project Structure

- `index.php`: dashboard and folder overview
- `add.php`, `edit.php`, `delete.php`: vocabulary CRUD
- `quiz.php`: flashcard and multiple-choice learning
- `import.php`, `export.php`: data migration features
- `lang.php`: translations and language handling
- `security.php`: CSRF + flash messaging helpers
- `mysql.sql`: initial schema

## Local Setup

1. Clone this repository into your web root (example: `c:/xampp/htdocs/Voca`).
2. Start Apache and MySQL in XAMPP.
3. Create the database and tables:
   - Open phpMyAdmin or MySQL CLI.
   - Execute `mysql.sql`.
4. Configure database credentials:
   - Default settings are in `db.php`.
   - Optionally set environment variables (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`).
5. Open in browser:
   - `http://localhost/Voca/login.php`

## Demo Flow (For Recruiters)

1. Register a new account.
2. Create one or two folders (for example: "JLPT N5", "Daily").
3. Add vocabulary with optional reading and difficulty.
4. Run quiz mode (flashcard + multiple-choice).
5. Export data, then import it again to verify portability.

## Screenshots

Add screenshots to show key user flows.

- Login and registration page
- Folder dashboard
- Add/edit vocabulary form
- Flashcard mode
- Multiple-choice mode
- Import/export page

Recommended screenshot file names:

- docs/screenshots/01-login.png
- docs/screenshots/02-dashboard.png
- docs/screenshots/03-add-word.png
- docs/screenshots/04-flashcard.png
- docs/screenshots/05-multiple-choice.png
- docs/screenshots/06-import-export.png

Markdown example:

![Login](docs/screenshots/01-login.png)
![Dashboard](docs/screenshots/02-dashboard.png)

## Interview Story (Problem -> Solution -> Result)

Problem:
- Japanese learners often manage vocabulary in scattered notes and cannot review efficiently.
- Existing methods do not connect input, review, and backup in one simple workflow.

Solution:
- Built a full-stack web app with account-based personal vocabulary storage.
- Added folder organization, quiz learning modes, and import/export for portability.
- Implemented secure fundamentals with password hashing, CSRF protection, and prepared SQL statements.

Result:
- Delivered an end-to-end learning workflow from registration to practice to backup.
- Demonstrated practical PHP-MySQL engineering ability for portfolio and interviews.
- Established a base architecture that can be extended with SRS, testing, and CI.

## Security Notes

- Passwords are stored as hashes.
- CSRF tokens are used for state-changing form requests.
- SQL access is handled through prepared statements (PDO).

## Possible Next Improvements

- Add unit/integration tests
- Add spaced-repetition scheduling (SRS)
- Add audio pronunciation support
- Add Docker setup for one-command startup
- Add CI workflow (lint + basic tests)

## Language

Current UI languages:
- Japanese
- German

English UI can be added as a future enhancement.

## License

MIT. See LICENSE.
