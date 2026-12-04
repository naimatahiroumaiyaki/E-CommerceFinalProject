# Local setup

1. Start MySQL and create a database named `binta_time_tell`.
2. Copy `config/db_cred.example.php` to `config/db_cred.php` and set the
   credentials for your environment. The local credentials file is ignored by
   Git and must not be committed.
3. Import `database/binta_time_tell_local_schema.sql`. Re-run it after pulling
   updates so the remember-me and password reset tables are created; the script
   uses `CREATE TABLE IF NOT EXISTS`.
4. Set `APP_BASE_URL` to the full site URL, including any install subdirectory
   (for example `http://localhost/binta_time_tell`).
5. Configure PHP's `mail()` transport and set `APP_MAIL_FROM` to a valid sender
   address to deliver password reset links. Reset links expire after one hour.

The registration and password reset forms require passwords of at least 12
characters with uppercase and lowercase letters, a number, and a special
character. “Remember me” persists a login for up to 30 days.