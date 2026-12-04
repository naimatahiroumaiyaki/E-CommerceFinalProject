
<?php

require_once __DIR__ . '/db_cred.php';

class Database
{
    private $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        set_error_handler(function ($severity, $message) {
            if (error_reporting() & $severity) {
                throw new ErrorException($message, 0, $severity);
            }

            return false;
        });

        try {
            $this->conn = mysqli_init();
            $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
            $this->conn->options(MYSQLI_OPT_READ_TIMEOUT, 5);
            $this->conn->real_connect(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME
            );

            $this->conn->set_charset('utf8mb4');

        } catch (Throwable $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw new Exception('Unable to connect to the database.', 0, $e);
        } finally {
            restore_error_handler();
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}
