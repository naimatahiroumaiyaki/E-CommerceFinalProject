<?php

class Address
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->connection->prepare(
            "SELECT address_id, recipient_name, phone, address_line,
                    city, region, delivery_notes, is_default, created_at
             FROM fp_addresses
             WHERE user_id = ?
             ORDER BY is_default DESC, created_at DESC"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $addresses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $addresses;
    }

    public function findForUser(int $addressId, int $userId): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT address_id, recipient_name, phone, address_line,
                    city, region, delivery_notes, is_default
             FROM fp_addresses
             WHERE address_id = ? AND user_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('ii', $addressId, $userId);
        $stmt->execute();
        $address = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $address ?: null;
    }

    public function createForUser(int $userId, array $data): int
    {
        $recipient = (string) ($data['recipient_name'] ?? '');
        $phone = (string) ($data['phone'] ?? '');
        $addressLine = (string) ($data['address_line'] ?? '');
        $city = (string) ($data['city'] ?? '');
        $region = (string) ($data['region'] ?? '');
        $deliveryNotes = (string) ($data['delivery_notes'] ?? '');

        $stmt = $this->connection->prepare(
            "INSERT INTO fp_addresses
                (user_id, recipient_name, phone, address_line, city, region, delivery_notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'issssss',
            $userId,
            $recipient,
            $phone,
            $addressLine,
            $city,
            $region,
            $deliveryNotes
        );
        $stmt->execute();
        $addressId = (int) $this->connection->insert_id;
        $stmt->close();

        return $addressId;
    }
}