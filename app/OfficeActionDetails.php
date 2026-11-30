<?php

namespace App;

use InvalidArgumentException;

final class OfficeActionDetails
{
    /**
     * @param  list<array{id: int|null, name: string}>  $applicants
     */
    public function __construct(
        public ?int $clientId,
        public ?string $newClientName,
        public ?string $clientReference,
        public ?string $applicationNumber,
        public ?string $applicationName,
        public ?string $hciReference,
        public array $applicants,
        public string $paperNumber,
        public string $type,
        public string $mailingDate,
        public int $responsePeriodMonths,
        public ?string $originalDeadline,
        public ?string $internalResponseDate,
        public ?string $reminderDate,
        public ?int $assigneeId,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function from(array $data): self
    {
        return new self(
            clientId: self::nullableInt($data['client_id'] ?? null),
            newClientName: self::nullableString($data['new_client_name'] ?? null),
            clientReference: self::nullableString($data['client_reference'] ?? null),
            applicationNumber: self::nullableString($data['application_number'] ?? null),
            applicationName: self::nullableString($data['application_name'] ?? null),
            hciReference: self::nullableString($data['hci_reference'] ?? null),
            applicants: self::applicants($data['applicants'] ?? null),
            paperNumber: self::requiredString($data['paper_number'] ?? null, 'paper_number'),
            type: self::requiredString($data['type'] ?? null, 'type'),
            mailingDate: self::requiredString($data['mailing_date'] ?? null, 'mailing_date'),
            responsePeriodMonths: (int) ($data['response_period_months'] ?? 0),
            originalDeadline: self::nullableString($data['original_deadline'] ?? null),
            internalResponseDate: self::nullableString($data['internal_response_date'] ?? null),
            reminderDate: self::nullableString($data['reminder_date'] ?? null),
            assigneeId: self::nullableInt($data['assignee_id'] ?? null),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * @return list<array{id: int|null, name: string}>
     */
    private static function applicants(mixed $value): array
    {
        if (! is_array($value) || $value === []) {
            throw new InvalidArgumentException('applicants is required.');
        }

        $applicants = [];

        foreach ($value as $applicant) {
            if (! is_array($applicant)) {
                throw new InvalidArgumentException('applicants is required.');
            }

            $name = self::nullableString($applicant['name'] ?? null);

            if ($name === null) {
                throw new InvalidArgumentException('applicants is required.');
            }

            $applicants[] = [
                'id' => self::nullableInt($applicant['id'] ?? null),
                'name' => $name,
            ];
        }

        return $applicants;
    }

    private static function requiredString(mixed $value, string $field): string
    {
        $string = self::nullableString(is_scalar($value) ? (string) $value : null);

        if ($string === null) {
            throw new InvalidArgumentException($field.' is required.');
        }

        return $string;
    }
}
