/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Assistance with secure authentication and remember-me token handling.
 * - Debugging password reset logic and token expiration validation.
 * - Guidance on SQL transactions, rollback, and prepared statements.
 * - Assistance with preventing token reuse and securing password updates.
 *
 * Independently developed:
 * - User model structure and database integration.
 * - Customer registration and account retrieval methods.
 * - Integration with the website's authentication system.
 */
<?php

require_once __DIR__ . '/../config/database.php';

class User
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Find a user using their email address
    public function findByEmail($email)
    {
        $sql = "SELECT user_id, first_name, last_name, email, phone,
                       password_hash, account_role, customer_type,
                       wholesale_status, account_status
                FROM fp_users
                WHERE email = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user ?: null;
    }

    // Find a user using their ID
    public function findById($userId)
    {
        $sql = "SELECT user_id, first_name, last_name, email, phone,
                       account_role, customer_type, wholesale_status,
                       account_status
                FROM fp_users
                WHERE user_id = ?
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user ?: null;
    }

    // Register a new retail customer
    public function createCustomer(
        $firstName,
        $lastName,
        $email,
        $phone,
        $passwordHash
    ) {
        $sql = "INSERT INTO fp_users
                (first_name, last_name, email, phone, password_hash)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "sssss",
            $firstName,
            $lastName,
            $email,
            $phone,
            $passwordHash
        );

        $stmt->execute();

        $newUserId = $this->conn->insert_id;

        $stmt->close();

        return $newUserId;
    }

    public function createRememberToken($userId, $tokenHash, $expiresAt)
    {
        $sql = "INSERT INTO fp_remember_tokens (user_id, token_hash, expires_at)
                VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iss", $userId, $tokenHash, $expiresAt);
        $stmt->execute();
        $stmt->close();
    }

    public function findByRememberTokenHash($tokenHash)
    {
        $sql = "SELECT u.user_id, u.first_name, u.last_name, u.account_role,
                       u.customer_type, u.wholesale_status, u.account_status,
                       t.token_id
                FROM fp_remember_tokens t
                JOIN fp_users u ON u.user_id = t.user_id
                WHERE t.token_hash = ? AND t.expires_at > UTC_TIMESTAMP()
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $tokenHash);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || $user['account_status'] !== 'active') {
            return null;
        }

        return $user;
    }

    public function deleteRememberToken($tokenHash)
    {
        $sql = "DELETE FROM fp_remember_tokens WHERE token_hash = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $tokenHash);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

    public function createPasswordReset($userId, $tokenHash, $expiresAt)
    {
        $this->conn->begin_transaction();

        try {
            $deleteSql = "DELETE FROM fp_password_resets WHERE user_id = ?";
            $deleteStmt = $this->conn->prepare($deleteSql);
            $deleteStmt->bind_param("i", $userId);
            $deleteStmt->execute();
            $deleteStmt->close();

            $insertSql = "INSERT INTO fp_password_resets (user_id, token_hash, expires_at)
                          VALUES (?, ?, ?)";
            $insertStmt = $this->conn->prepare($insertSql);
            $insertStmt->bind_param("iss", $userId, $tokenHash, $expiresAt);
            $insertStmt->execute();
            $insertStmt->close();

            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function canRequestPasswordReset($userId)
    {
        $sql = "SELECT COUNT(*) AS total
                FROM fp_password_resets
                WHERE user_id = ?
                AND created_at >= (UTC_TIMESTAMP() - INTERVAL 1 MINUTE)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return (int) $row['total'] === 0;
    }

    public function updatePasswordWithResetToken($tokenHash, $passwordHash)
    {
        $this->conn->begin_transaction();

        try {
            $selectSql = "SELECT user_id FROM fp_password_resets
                          WHERE token_hash = ? AND used_at IS NULL
                          AND expires_at > UTC_TIMESTAMP()
                          FOR UPDATE";
            $selectStmt = $this->conn->prepare($selectSql);
            $selectStmt->bind_param("s", $tokenHash);
            $selectStmt->execute();
            $result = $selectStmt->get_result();
            $reset = $result->fetch_assoc();
            $selectStmt->close();

            if (!$reset) {
                $this->conn->rollback();
                return false;
            }

            $userId = (int) $reset['user_id'];
            $updateSql = "UPDATE fp_users SET password_hash = ? WHERE user_id = ?";
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->bind_param("si", $passwordHash, $userId);
            $updateStmt->execute();
            $updateStmt->close();

            $usedSql = "UPDATE fp_password_resets SET used_at = UTC_TIMESTAMP()
                        WHERE user_id = ? AND used_at IS NULL";
            $usedStmt = $this->conn->prepare($usedSql);
            $usedStmt->bind_param("i", $userId);
            $usedStmt->execute();
            $usedStmt->close();

            $rememberSql = "DELETE FROM fp_remember_tokens WHERE user_id = ?";
            $rememberStmt = $this->conn->prepare($rememberSql);
            $rememberStmt->bind_param("i", $userId);
            $rememberStmt->execute();
            $rememberStmt->close();

            $this->conn->commit();

            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
