<?php

require_once __DIR__ . '/../models/Address.php';

class AccountController
{
    private mysqli $connection;
    private Address $addresses;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->addresses = new Address($connection);
    }

    public function profile(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT first_name, last_name, email, phone, account_role,
                    customer_type, wholesale_status, account_status, created_at
             FROM fp_users
             WHERE user_id = ? AND account_status = 'active'
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user !== null) {
            $user['addresses'] = $this->addresses->listForUser($userId);
        }

        return $user ?: null;
    }

    public function updateProfile(int $userId, array $data): void
    {
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($firstName === '' || $lastName === '') {
            throw new DomainException('First name and last name are required.');
        }

        if (
            mb_strlen($firstName, 'UTF-8') > 80 ||
            mb_strlen($lastName, 'UTF-8') > 80
        ) {
            throw new DomainException('Your name is too long.');
        }

        if (mb_strlen($phone, 'UTF-8') > 25) {
            throw new DomainException('Phone number is too long.');
        }

        $phoneValue = $phone !== '' ? $phone : null;
        $stmt = $this->connection->prepare(
            "UPDATE fp_users
             SET first_name = ?, last_name = ?, phone = ?
             WHERE user_id = ? AND account_status = 'active'"
        );
        $stmt->bind_param('sssi', $firstName, $lastName, $phoneValue, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function wholesaleApplication(int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT business_name, business_type, city, region,
                    website_social_url, estimated_monthly_order_volume,
                    application_note, submitted_at
             FROM fp_wholesale_applications
             WHERE user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $application = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $application ?: null;
    }

    public function requestWholesaleAccess(int $userId, array $data): bool
    {
        $readString = static function (string $key) use ($data): string {
            $value = $data[$key] ?? '';
            if (!is_string($value)) {
                throw new DomainException('Invalid wholesale application data.');
            }

            return trim($value);
        };
        $businessName = $readString('business_name');
        $businessType = $readString('business_type');
        $city = $readString('city');
        $region = $readString('region');
        $websiteSocialUrl = $readString('website_social_url');
        $estimatedOrderVolume = $readString('estimated_monthly_order_volume');
        $applicationNote = $readString('application_note');

        if ($businessName === '' || $businessType === '' || $city === '' || $region === '') {
            throw new DomainException(
                'Business name, type, city, and region are required.'
            );
        }

        if (
            mb_strlen($businessName, 'UTF-8') > 180 ||
            mb_strlen($businessType, 'UTF-8') > 100 ||
            mb_strlen($city, 'UTF-8') > 100 ||
            mb_strlen($region, 'UTF-8') > 100 ||
            mb_strlen($websiteSocialUrl, 'UTF-8') > 255 ||
            mb_strlen($estimatedOrderVolume, 'UTF-8') > 120 ||
            mb_strlen($applicationNote, 'UTF-8') > 500
        ) {
            throw new DomainException(
                'One or more wholesale application fields are too long.'
            );
        }

        if ($websiteSocialUrl !== '') {
            $scheme = strtolower((string) parse_url($websiteSocialUrl, PHP_URL_SCHEME));
            if (
                filter_var($websiteSocialUrl, FILTER_VALIDATE_URL) === false ||
                !in_array($scheme, ['http', 'https'], true)
            ) {
                throw new DomainException(
                    'Enter a valid website or social profile URL beginning with http or https.'
                );
            }
        }

        $websiteSocialValue = $websiteSocialUrl !== ''
            ? $websiteSocialUrl
            : null;
        $estimatedOrderValue = $estimatedOrderVolume !== ''
            ? $estimatedOrderVolume
            : null;
        $applicationNoteValue = $applicationNote !== ''
            ? $applicationNote
            : null;

        $this->connection->begin_transaction();

        try {
            $userStmt = $this->connection->prepare(
                "SELECT wholesale_status
                 FROM fp_users
                 WHERE user_id = ?
                   AND account_role = 'customer'
                   AND account_status = 'active'
                 FOR UPDATE"
            );
            $userStmt->bind_param('i', $userId);
            $userStmt->execute();
            $user = $userStmt->get_result()->fetch_assoc();
            $userStmt->close();

            if (!$user) {
                throw new DomainException(
                    'Your customer account is unavailable. Please sign in again.'
                );
            }
            if (!in_array($user['wholesale_status'], ['not_applicable', 'rejected'], true)) {
                throw new DomainException(
                    'A wholesale request is already pending or approved.'
                );
            }

            $applicationStmt = $this->connection->prepare(
                "INSERT INTO fp_wholesale_applications
                    (user_id, business_name, business_type, city, region,
                     website_social_url, estimated_monthly_order_volume,
                     application_note)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    business_name = VALUES(business_name),
                    business_type = VALUES(business_type),
                    city = VALUES(city),
                    region = VALUES(region),
                    website_social_url = VALUES(website_social_url),
                    estimated_monthly_order_volume =
                        VALUES(estimated_monthly_order_volume),
                    application_note = VALUES(application_note),
                    submitted_at = CURRENT_TIMESTAMP"
            );
            $applicationStmt->bind_param(
                'isssssss',
                $userId,
                $businessName,
                $businessType,
                $city,
                $region,
                $websiteSocialValue,
                $estimatedOrderValue,
                $applicationNoteValue
            );
            $applicationStmt->execute();
            $applicationStmt->close();

            $updateStmt = $this->connection->prepare(
                "UPDATE fp_users
                 SET customer_type = 'wholesale', wholesale_status = 'pending'
                 WHERE user_id = ? AND account_status = 'active'"
            );
            $updateStmt->bind_param('i', $userId);
            $updateStmt->execute();
            $updated = $updateStmt->affected_rows === 1;
            $updateStmt->close();

            if (!$updated) {
                throw new RuntimeException(
                    'The wholesale application status could not be updated.'
                );
            }

            $this->connection->commit();
            return true;
        } catch (Throwable $exception) {
            $this->connection->rollback();
            throw $exception;
        }
    }
}