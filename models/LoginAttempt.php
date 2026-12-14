
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Assistance with login attempt tracking and rate-limiting logic.
 * - Guidance on SHA-256 email hashing and prepared SQL statements.
 * - Debugging failed login detection and time-window validation.
 *
 * Independently developed:
 * - Integration with the authentication system.
 * - Configuration of login attempt limits.
 * - Database connection and class implementation.
 */
<?php

require_once __DIR__ . '/../config/database.php';

class LoginAttempt
{
    private $conn;

    private $maxAttempts = 5;
    private $timeWindow = 15;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Generate a consistent hash for the email address.
    private function hashEmail($email)
    {
        return hash('sha256', strtolower(trim($email)));
    }

    // Check whether the email and IP combination is blocked.
    public function isBlocked($email, $ipAddress)
    {
        $emailHash = $this->hashEmail($email);

        $sql = "SELECT COUNT(*) AS total
                FROM fp_login_attempts
                WHERE email_hash = ?
                AND ip_address = ?
                AND attempted_at >=
                    (UTC_TIMESTAMP() - INTERVAL " . (int) $this->timeWindow . " MINUTE)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $emailHash, $ipAddress);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        $stmt->close();

        return (int) $row['total'] >= $this->maxAttempts;
    }

    // Record a failed login attempt.
    public function recordAttempt($email, $ipAddress)
    {
        $emailHash = $this->hashEmail($email);

        $sql = "INSERT INTO fp_login_attempts
                (email_hash, ip_address)
                VALUES (?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $emailHash, $ipAddress);

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }

    // Clear failed attempts after a successful login.
    public function clearAttempts($email, $ipAddress)
    {
        $emailHash = $this->hashEmail($email);

        $sql = "DELETE FROM fp_login_attempts
                WHERE email_hash = ?
                AND ip_address = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $emailHash, $ipAddress);

        $success = $stmt->execute();

        $stmt->close();

        return $success;
    }
}
