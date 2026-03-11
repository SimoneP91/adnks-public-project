<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class MailchimpWebhookLogger
{
    /**
     * Persist a structured snapshot of Mailchimp-related events.
     */
    public static function log(
        \PDO $pdo,
        string $type,
        ?string $email,
        array $eventData = [],
        bool $processed = false,
        ?string $errorMessage = null,
        ?string $mailchimpId = null
    ): ?int {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO Mailchimp_Webhook_Log
                (webhook_type, email, mailchimp_id, event_data, processed, error_message, received_at)
                VALUES (:type, :email, :mailchimp_id, :event_data, :processed, :error_message, CURRENT_TIMESTAMP)'
            );

            $statement->bindValue(':type', $type, PDO::PARAM_STR);
            $statement->bindValue(':email', self::normalizeEmail($email), PDO::PARAM_STR);

            $mailchimpIdNormalized = self::normalizeNullableString($mailchimpId);
            if ($mailchimpIdNormalized === null) {
                $statement->bindValue(':mailchimp_id', null, PDO::PARAM_NULL);
            } else {
                $statement->bindValue(':mailchimp_id', $mailchimpIdNormalized, PDO::PARAM_STR);
            }

            $statement->bindValue(':event_data', self::encodeEventData($eventData), PDO::PARAM_STR);
            $statement->bindValue(':processed', $processed ? 1 : 0, PDO::PARAM_INT);

            $errorValue = self::normalizeNullableString($errorMessage);
            if ($errorValue === null) {
                $statement->bindValue(':error_message', null, PDO::PARAM_NULL);
            } else {
                $statement->bindValue(':error_message', $errorValue, PDO::PARAM_STR);
            }

            $statement->execute();

            $lastInsertId = $pdo->lastInsertId();
            if (is_string($lastInsertId)) {
                return (int)$lastInsertId;
            }

            return $lastInsertId ?: null;
        } catch (\Throwable $exception) {
            error_log('[MailchimpWebhookLogger] Unable to persist log entry: ' . $exception->getMessage());
            return null;
        }
    }

    private static function normalizeEmail(?string $email): string
    {
        $normalized = self::normalizeNullableString($email);
        return $normalized ?? 'unknown';
    }

    private static function normalizeNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }

    private static function encodeEventData(array $eventData): string
    {
        if ($eventData === []) {
            return '{}';
        }

        try {
            return json_encode(
                $eventData,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            error_log('[MailchimpWebhookLogger] JSON encode failed: ' . $exception->getMessage());
            return '{}';
        }
    }
}
