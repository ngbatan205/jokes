# Internet Joke Database – COMP1842

Nguyen Ba Tan (GCS230446)

## Setup (XAMPP)

1. Copy the `COMP1842_Jokes_Full` folder into `C:\xampp\htdocs\`.
2. Import `database/comp1842_jokes.sql` in phpMyAdmin.
3. Open http://localhost/COMP1842_Jokes_Full/

Database settings are in `includes/DatabaseConnection.php` (user `root`, no password).
Confirmation and password-reset emails are saved as text files in `storage/mail`.

## Test accounts

| Role | Email | Password |
|---|---|---|
| Administrator | admin@jokes.test | Admin2026! |
| Author | alice@jokes.test | Jokes2026! |
| Author | bob@jokes.test | Jokes2026! |
