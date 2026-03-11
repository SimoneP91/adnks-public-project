<?php

declare(strict_types=1);

/**
 * Costruisce le proprietà evento Mailchimp a partire dai dati di registrazione estratti dal database.
 */
function buildMailchimpEventPropertiesFromRegistration(array $registration): array
{
    $eventIdCandidates = [
        $registration['evento_adnkronos_id'] ?? null,
        $registration['registration_event_adnkronos_id'] ?? null,
        $registration['evento']['adnkronos_id'] ?? null,
        $registration['evento']['id'] ?? null,
        $registration['evento_id'] ?? null,
    ];

    $eventId = null;
    foreach ($eventIdCandidates as $candidate) {
        if ($candidate === null) {
            continue;
        }

        if (is_string($candidate) && trim($candidate) === '') {
            continue;
        }

        $eventId = $candidate;
        break;
    }

    $properties = [
        'event_id' => $eventId !== null ? (string)$eventId : null,
        'event_name' => $registration['nomeEvento']
            ?? ($registration['evento']['nome'] ?? null),
        'event_date' => $registration['dataEvento']
            ?? ($registration['evento']['dataEvento'] ?? null),
        'registration_ref' => $registration['evento_ref']
            ?? ($registration['event_ref'] ?? null),
        'userEventHash' => $registration['registration_hash'] ?? null,
    ];

    if (array_key_exists('event_date', $properties) && $properties['event_date'] !== null) {
        $formattedDate = formatHumanReadableEventDate($properties['event_date']);
        if ($formattedDate !== null) {
            $properties['event_date'] = $formattedDate;
        }
    }

    $result = [];
    foreach ($properties as $key => $value) {
        if ($value === null) {
            continue;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                continue;
            }
            $result[$key] = $trimmed;
            continue;
        }

        if (is_scalar($value)) {
            $result[$key] = $value;
        }
    }

    return $result;
}

/**
 * Converte una data ISO (o riconoscibile) in una descrizione estesa italiana per gli eventi Mailchimp.
 */
function formatHumanReadableEventDate($dateValue): ?string
{
    if ($dateValue === null) {
        return null;
    }

    if ($dateValue instanceof \DateTimeInterface) {
        $dateTime = (new \DateTimeImmutable('@' . $dateValue->getTimestamp()))
            ->setTimezone($dateValue->getTimezone());
    } else {
        $raw = trim((string)$dateValue);
        if ($raw === '') {
            return null;
        }

        $rawNormalized = str_replace('T', ' ', $raw);

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'Y-m-d',
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'd/m/Y',
        ];

        $dateTime = null;
        foreach ($formats as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $rawNormalized);
            if ($dt !== false) {
                $dateTime = $dt;
                break;
            }
        }

        if ($dateTime === null) {
            try {
                $dateTime = new \DateTime($raw);
            } catch (\Exception $e) {
                return null;
            }
        }
    }

    $dayNames = [
        'Monday' => 'Lunedì',
        'Tuesday' => 'Martedì',
        'Wednesday' => 'Mercoledì',
        'Thursday' => 'Giovedì',
        'Friday' => 'Venerdì',
        'Saturday' => 'Sabato',
        'Sunday' => 'Domenica',
    ];

    $monthNames = [
        1 => 'gennaio',
        2 => 'febbraio',
        3 => 'marzo',
        4 => 'aprile',
        5 => 'maggio',
        6 => 'giugno',
        7 => 'luglio',
        8 => 'agosto',
        9 => 'settembre',
        10 => 'ottobre',
        11 => 'novembre',
        12 => 'dicembre',
    ];

    $dayName = $dayNames[$dateTime->format('l')] ?? $dateTime->format('l');
    $dayNumber = (int)$dateTime->format('j');
    $monthName = $monthNames[(int)$dateTime->format('n')] ?? $dateTime->format('F');
    $year = $dateTime->format('Y');
    $time = $dateTime->format('H:i');

    return sprintf('%s %d %s %s alle ore %s', $dayName, $dayNumber, $monthName, $year, $time);
}

function mailchimpNormalizeEventIdForTag($eventId): ?string
{
	if ($eventId === null) {
		return null;
	}

	if (is_array($eventId)) {
		return null;
	}

	$raw = trim((string) $eventId);
	if ($raw === '') {
		return null;
	}

	$normalized = preg_replace('/[^a-z0-9]+/i', '-', $raw);
	if ($normalized === null) {
		$normalized = $raw;
	}

	$normalized = trim($normalized, '-');
	if ($normalized === '') {
		$normalized = 'unknown';
	}

	return strtolower($normalized);
}

function mailchimpBuildStatusTag($eventId, string $status): ?string
{
	$eventIdNormalized = mailchimpNormalizeEventIdForTag($eventId);
	if ($eventIdNormalized === null) {
		return null;
	}

	$statusNormalized = strtolower(trim($status));
	if ($statusNormalized === '') {
		return null;
	}

	return $eventIdNormalized . '_status_' . $statusNormalized;
}

function mailchimpBuildStatusTagsSet($eventId): array
{
	$statuses = ['pending', 'confirmed', 'forced', 'cancelled'];
	$result = [];

	foreach ($statuses as $status) {
		$result[$status] = mailchimpBuildStatusTag($eventId, $status);
	}

	return $result;
}

/**
 * Synchronizes the event status tags for a Mailchimp subscriber.
 *
 * @param object $mailchimpService  Service implementing syncTagsForSubscriber
 * @param string $emailHash        Subscriber hash (lowercase md5 email)
 * @param mixed  $eventId          Event identifier used for tag names
 * @param string $statusToActivate Status to activate (pending, confirmed, forced, cancelled)
 * @param array  $extraDeactivate  Additional tags to deactivate
 * @param bool   $preservePendingOnConfirm Keeps the pending tag active when switching to confirmed
 */
function mailchimpSyncStatusTag(
	$mailchimpService,
	$emailHash,
	$eventId,
	string $statusToActivate,
	array $extraDeactivate = [],
	bool $preservePendingOnConfirm = false
): bool
{
	if (!is_object($mailchimpService) || !method_exists($mailchimpService, 'syncTagsForSubscriber')) {
		return false;
	}

	$emailHash = is_string($emailHash) ? trim($emailHash) : '';
	if ($emailHash === '') {
		return false;
	}

	$statusKey = strtolower(trim($statusToActivate));
	if ($statusKey === '') {
		return false;
	}

	$statusTags = mailchimpBuildStatusTagsSet($eventId);
	if (empty($statusTags)) {
		return false;
	}

	$activeTag = $statusTags[$statusKey] ?? mailchimpBuildStatusTag($eventId, $statusKey);
	if ($activeTag === null) {
		return false;
	}

	$inactiveTags = [];
	foreach ($statusTags as $key => $tagValue) {
		if ($key === $statusKey || $tagValue === null) {
			continue;
		}

		if (
			$preservePendingOnConfirm
			&& $statusKey === 'confirmed'
			&& $key === 'pending'
		) {
			continue;
		}
		$inactiveTags[] = $tagValue;
	}

	foreach ($extraDeactivate as $tagValue) {
		if (!is_string($tagValue)) {
			continue;
		}
		$tagValueTrimmed = trim($tagValue);
		if ($tagValueTrimmed === '') {
			continue;
		}
		$inactiveTags[] = $tagValueTrimmed;
	}

	$activeTags = array_values(array_unique([$activeTag]));
	$inactiveTags = array_values(array_unique(array_filter($inactiveTags, static function ($value) {
		return is_string($value) && $value !== '';
	})));

	return $mailchimpService->syncTagsForSubscriber($emailHash, $activeTags, $inactiveTags);
}
