<?php

require_once __DIR__ . '/../classes/Database.php';

class RegistrationModel
{
	private $pdo;

	public function __construct()
	{
		$this->pdo = getDB();
	}

	/**
	 * Filter registrations by search, event, checkin, date, user
	 *
	 * @param string|null $search  text on user name/surname/email/company or event name
	 * @param int|null    $eventId filter by event id
	 * @param string|null $checkin NA|presenza|virtuale
	 * @param string|null $date    YYYY-MM-DD (DATE of ie.dataiscrizione)
	 * @param int|null    $userId  filter by user id
	 * @param string|null $status  filter by registration status
	 * @return array<int,array<string,mixed>>
	 */
	public function filterRegistrations(?string $search, ?int $eventId, ?string $checkin, ?string $date, ?int $userId = null, ?string $status = null): array
	{
		// Base query senza join con Eventi
		$sql = "
            SELECT
                ie.ID as id,
                ie.idEvento as event_id,
                ie.ref as ref,
                ie.status as registration_status,
                ie.checkin,
                ie.dataiscrizione as created_at,
                u.ID as user_id,
                u.nome as user_nome,
                u.cognome as user_cognome,
                u.email as user_email,
                u.telefono as user_telefono,
                u.Azienda as user_azienda,
                u.note as user_note,
                u.ruolo as ruolo
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            WHERE u.deletedAt IS NULL
        ";

		$params = [];

		// Ogni filtro gestito con variabile separata
		$whereSearch = '';
		$whereEvent  = '';
		$whereUser   = '';
		$whereChk    = '';
		$whereDate   = '';
		$whereStatus = '';

		if ($search !== null && trim($search) !== '') {
			$params[':q'] = '%' . trim($search) . '%';
			// Include anche ricerca su nome evento via subquery (no JOIN)
			$whereSearch = ' AND (
                u.nome LIKE :q OR u.cognome LIKE :q OR u.email LIKE :q OR u.Azienda LIKE :q
                OR EXISTS (
                   SELECT 1 FROM Eventi e
                   WHERE e.adnkronosId = ie.idEvento
                     AND e.nome LIKE :q
                     AND e.deletedAt IS NULL
                     AND e.archivedAt IS NULL
                )
            )';
		}

		if (!empty($eventId)) {
			$params[':eventId'] = (int)$eventId;
			$whereEvent = ' AND ie.idEvento = :eventId';
		}

		if (!empty($userId)) {
			$params[':userId'] = (int)$userId;
			$whereUser = ' AND u.ID = :userId';
		}

		if ($checkin !== null && $checkin !== '') {
			$c = strtolower($checkin);
			if ($c === 'na') {
				$whereChk = ' AND (ie.checkin IS NULL OR ie.checkin = "" OR ie.checkin = "NA")';
			} elseif ($c === 'presenza' || $c === 'virtuale') {
				$params[':checkin'] = $checkin;
				$whereChk = ' AND ie.checkin = :checkin';
			} elseif ($c === 'assigned') {
				$whereChk = ' AND (ie.checkin IS NOT NULL AND ie.checkin <> "" AND ie.checkin <> "NA")';
			}
		}

		if ($date !== null && $date !== '') {
			$params[':date'] = $date; // YYYY-MM-DD
			$whereDate = ' AND DATE(ie.dataiscrizione) = :date';
		}

		if ($status !== null && $status !== '') {
			$s = strtolower(trim($status));
			$allowed = ['pending', 'forced', 'confirmed', 'cancelled', 'bounced'];
			if (in_array($s, $allowed, true)) {
				if ($s === 'confirmed') {
					$whereStatus = " AND ie.status IN ('confirmed','forced')";
				} else {
					$params[':rstatus'] = $s;
					$whereStatus = ' AND ie.status = :rstatus';
				}
			}
		}

		// Compose SQL finale senza array di where
		$sql .= $whereSearch . $whereEvent . $whereUser . $whereChk . $whereDate . $whereStatus . ' ORDER BY ie.dataiscrizione DESC';

		try {
			$stmt = $this->pdo->prepare($sql);
			foreach ($params as $k => $v) {
				$type = is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR;
				$stmt->bindValue($k, $v, $type);
			}
			$stmt->execute();
			$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

			// Enrichment: fetch Eventi names without JOIN
			$eventMap = [];
			if ($results) {
				$ids = array_values(array_unique(array_filter(array_map(function ($r) {
					return (int)($r['event_id'] ?? 0);
				}, $results))));
				if (!empty($ids)) {
					$ph = [];
					$bind = [];
					foreach ($ids as $i => $id) {
						$k = ':e' . $i;
						$ph[] = $k;
						$bind[$k] = $id;
					}
					$sqlEv = "SELECT ID, nome, dataEvento FROM Eventi WHERE deletedAt IS NULL AND archivedAt IS NULL AND ID IN (" . implode(',', $ph) . ")";
					$stEv = $this->pdo->prepare($sqlEv);
					foreach ($bind as $k => $v) {
						$stEv->bindValue($k, $v, PDO::PARAM_INT);
					}
					if ($stEv->execute()) {
						while ($row = $stEv->fetch(PDO::FETCH_ASSOC)) {
							$eventMap[(int)$row['ID']] = [
								'nome' => $row['nome'],
								'dataEvento' => $row['dataEvento'],
							];
						}
					}
				}
			}

			return array_map(function ($row) use ($eventMap) {
				$eid = (int)($row['event_id'] ?? 0);
				$ev = $eventMap[$eid] ?? ['nome' => null, 'dataEvento' => null];
				return [
					'id' => $row['id'],
					'ref' => $row['ref'],
					'status' => $row['registration_status'],
					'utente' => [
						'id' => $row['user_id'],
						'nome' => $row['user_nome'],
						'cognome' => $row['user_cognome'],
						'email' => $row['user_email'],
						'telefono' => $row['user_telefono'],
						'azienda' => $row['user_azienda'],
						'note' => $row['user_note'] ?? null
					],
					'evento' => [
						'id' => $eid,
						'nome' => $ev['nome'],
						'dataEvento' => $ev['dataEvento'],
					],
					'ruolo' => $row['ruolo'],
					'checkin' => $row['checkin'] ?: 'NA',
					'created_at' => $row['created_at']
				];
			}, $results);
		} catch (PDOException $e) {
			error_log("Error filtering registrations: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Same as filterRegistrations but with pagination and total count
	 *
	 * @return array{items: array<int,array<string,mixed>>, total:int, page:int, per_page:int}
	 */
	public function filterRegistrationsPaginated(
		?string $search,
		?int $eventId,
		?string $checkin,
		?string $date,
		?int $userId = null,
		?string $status = null,
		int $page = 1,
		int $perPage = 10,
		?string $sortField = null,
		?string $sortDirection = null
	): array
	{
		$page = max(1, (int)$page);
		$perPage = max(1, (int)$perPage);
		$offset = ($page - 1) * $perPage;
		$direction = strtoupper($sortDirection ?? '');
		if ($direction !== 'ASC' && $direction !== 'DESC') {
			$direction = 'DESC';
		}
		$sortKey = $sortField !== null ? strtolower($sortField) : null;
		$sortMap = [
			'id' => ['ie.ID'],
			'created' => ['ie.dataiscrizione'],
			'partecipante' => ['u.cognome', 'u.nome'],
			'email' => ['u.email'],
			'azienda' => ['u.Azienda'],
				'evento' => ["COALESCE(e.nome, '')"],
			'ref' => ['ie.ref'],
			'ruolo' => ['ie.ruolo'],
			'status' => ['ie.status'],
			'checkin' => ['ie.checkin'],
		];
		$orderColumns = $sortMap[$sortKey] ?? ['ie.dataiscrizione'];
		$orderParts = array_map(static function (string $column) use ($direction): string {
			return $column . ' ' . $direction;
		}, $orderColumns);
		if (!in_array('ie.ID', $orderColumns, true)) {
			$orderParts[] = 'ie.ID ' . $direction;
		}
		$orderSql = implode(', ', $orderParts);

		// Base WHERE pieces
		$baseWhere = 'u.deletedAt IS NULL';
		$params = [];
		$whereSearch = '';
		$whereEvent  = '';
		$whereUser   = '';
		$whereChk    = '';
		$whereStatus = '';
		$whereDate   = '';

		if ($search !== null && trim($search) !== '') {
			$params[':q'] = '%' . trim($search) . '%';
			$whereSearch = " AND (
                CONCAT_WS(' ', u.nome, u.cognome, u.email, u.Azienda) LIKE :q
                OR COALESCE(e.nome, '') LIKE :q
            )";
		}

		if (!empty($eventId)) {
			$params[':eventId'] = (int)$eventId;
			$whereEvent = ' AND ie.idEvento = :eventId';
		}

		if (!empty($userId)) {
			$params[':userId'] = (int)$userId;
			$whereUser = ' AND u.ID = :userId';
		}

		if ($checkin !== null && $checkin !== '') {
			$c = strtolower($checkin);
			if ($c === 'na') {
				$whereChk = ' AND (ie.checkin IS NULL OR ie.checkin = "" OR ie.checkin = "NA")';
			} elseif ($c === 'presenza' || $c === 'virtuale') {
				$params[':checkin'] = $checkin;
				$whereChk = ' AND ie.checkin = :checkin';
			} elseif ($c === 'assigned') {
				$whereChk = ' AND (ie.checkin IS NOT NULL AND ie.checkin <> "" AND ie.checkin <> "NA")';
			}
		}

		if ($date !== null && $date !== '') {
			$params[':date'] = $date;
			$whereDate = ' AND DATE(ie.dataiscrizione) = :date';
		}

		if ($status !== null && $status !== '') {
			$s = strtolower(trim($status));
			$allowed = ['pending', 'forced', 'confirmed', 'cancelled', 'bounced'];
			if (in_array($s, $allowed, true)) {
				if ($s === 'confirmed') {
					$whereStatus = " AND ie.status IN ('confirmed','forced')";
				} else {
					$params[':rstatus'] = $s;
					$whereStatus = ' AND ie.status = :rstatus';
				}
			}
		}

		$whereSql = $baseWhere . $whereSearch . $whereEvent . $whereUser . $whereChk . $whereDate . $whereStatus;

		// Total count
		$sqlTotal = "
            SELECT COUNT(*) AS total
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            LEFT JOIN Eventi e ON e.adnkronosId = ie.idEvento
            WHERE {$whereSql}
        ";
		$total = 0;
		try {
			$stT = $this->pdo->prepare($sqlTotal);
			foreach ($params as $k => $v) {
				$stT->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
			}
			$stT->execute();
			$rowT = $stT->fetch(PDO::FETCH_ASSOC);
			$total = (int)($rowT['total'] ?? 0);
		} catch (PDOException $e) {
			error_log("Error counting registrations: " . $e->getMessage());
		}

		// Page items
		$sql = "
            SELECT
                ie.ID as id,
                ie.idEvento as event_id,
                e.nome as event_nome,
                e.dataEvento as event_date,
                ie.ref as ref,
                ie.status as registration_status,
                ie.checkin,
                ie.dataiscrizione as created_at,
                u.ID as user_id,
                u.nome as user_nome,
                u.cognome as user_cognome,
                u.email as user_email,
                u.telefono as user_telefono,
                u.Azienda as user_azienda,
                u.note as user_note,
                u.ruolo as ruolo
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            LEFT JOIN Eventi e ON e.adnkronosId = ie.idEvento
            WHERE {$whereSql}
            ORDER BY {$orderSql}
            LIMIT :limit OFFSET :offset
        ";

		$items = [];
		try {
			$stmt = $this->pdo->prepare($sql);
			foreach ($params as $k => $v) {
				$stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
			}
			$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
			$stmt->execute();
			$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($results as $row) {
				$eid = $row['event_id'] !== null ? (int)$row['event_id'] : null;
				$items[] = [
					'id' => (int)$row['id'],
					'ref' => $row['ref'],
					'utente' => [
						'id' => (int)$row['user_id'],
						'nome' => $row['user_nome'],
						'cognome' => $row['user_cognome'],
						'email' => $row['user_email'],
						'telefono' => $row['user_telefono'],
						'azienda' => $row['user_azienda'],
						'note' => $row['user_note']
					],
					'evento' => [
						'id' => $eid,
						'nome' => $row['event_nome'] ?? null,
						'dataEvento' => $row['event_date'] ?? null,
					],
					'ruolo' => $row['ruolo'],
					'status' => $row['registration_status'],
					'checkin' => $row['checkin'] ?: 'NA',
					'created_at' => $row['created_at'],
				];
			}
		} catch (PDOException $e) {
			error_log("Error fetching registrations page: " . $e->getMessage());
		}

		return [
			'items' => $items,
			'total' => $total,
			'page' => $page,
			'per_page' => $perPage,
		];
	}

	/**
	 * Get all registrations with user and event details
	 */
	public function getAllRegistrations()
	{
		$sql = "
            SELECT
                ie.ID as id,
                ie.status as registration_status,
                ie.checkin,
                ie.dataiscrizione as created_at,
                ie.ref as ref,
                u.ID as user_id,
                u.nome as user_nome,
                u.cognome as user_cognome,
                u.email as user_email,
                u.telefono as user_telefono,
                u.Azienda as user_azienda,
                u.note as user_note,
                u.ruolo as ruolo,
                e.adnkronosId as event_id,
                e.nome as event_nome,
                e.dataEvento as event_data,
                e.tipo as event_tipo
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            INNER JOIN Eventi e ON ie.idEvento = e.adnkronosId
            WHERE u.deletedAt IS NULL
                AND e.deletedAt IS NULL
                AND e.archivedAt IS NULL
            ORDER BY ie.dataiscrizione DESC
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

			// Transform data for template
			return array_map(function ($row) {
				return [
					'id' => $row['id'],
					'ref' => $row['ref'],
					'utente' => [
						'id' => $row['user_id'],
						'nome' => $row['user_nome'],
						'cognome' => $row['user_cognome'],
						'email' => $row['user_email'],
						'telefono' => $row['user_telefono'],
						'azienda' => $row['user_azienda'],
						'note' => $row['user_note'] ?? null
					],
					'evento' => [
						'id' => $row['event_id'],
						'nome' => $row['event_nome'],
						'dataEvento' => $row['event_data']
					],
					'ruolo' => $row['ruolo'],
					'checkin' => $row['checkin'] ?: 'NA',
					'created_at' => $row['created_at']
				];
			}, $results);
		} catch (PDOException $e) {
			error_log("Error fetching registrations: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Get registrations by event ID
	 */
	public function getRegistrationsByEventId($eventId)
	{
		$sql = "
            SELECT
                ie.ID as id,
                ie.status as registration_status,
                ie.checkin,
                ie.dataiscrizione as created_at,
                ie.ref as ref,
                u.ID as user_id,
                u.nome as user_nome,
                u.cognome as user_cognome,
                u.email as user_email,
                u.telefono as user_telefono,
                u.Azienda as user_azienda,
                u.note as user_note,
                u.ruolo as ruolo,
                e.adnkronosId as event_id,
                e.nome as event_nome,
                e.dataEvento as event_data,
                e.tipo as event_tipo
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            INNER JOIN Eventi e ON ie.idEvento = e.adnkronosId
            WHERE ie.idEvento = :eventId
                AND u.deletedAt IS NULL
                AND e.deletedAt IS NULL
                AND e.archivedAt IS NULL
            ORDER BY ie.dataiscrizione DESC
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':eventId', $eventId, PDO::PARAM_INT);
			$stmt->execute();
			$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

			// Transform data for template (same structure as getAllRegistrations)
			return array_map(function ($row) {
				return [
					'id' => $row['id'],
					'ref' => $row['ref'],
					'utente' => [
						'id' => $row['user_id'],
						'nome' => $row['user_nome'],
						'cognome' => $row['user_cognome'],
						'email' => $row['user_email'],
						'telefono' => $row['user_telefono'],
						'azienda' => $row['user_azienda'],
						'note' => $row['user_note'] ?? null
					],
					'evento' => [
						'id' => $row['event_id'],
						'nome' => $row['event_nome'],
						'dataEvento' => $row['event_data']
					],
					'ruolo' => $row['ruolo'],
					'checkin' => $row['checkin'] ?: 'NA',
					'created_at' => $row['created_at']
				];
			}, $results);
		} catch (PDOException $e) {
			error_log("Error fetching registrations by event: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Get total registrations count
	 */
	public function getTotalRegistrationsCount()
	{
		$sql = "
            SELECT COUNT(*) as total
            FROM Iscrizione_Eventi ie
            	INNER JOIN Utenti u
						ON ie.idUtente = u.ID
            	INNER JOIN Eventi e
						ON ie.idEvento = e.adnkronosId
            	WHERE u.deletedAt IS NULL
						AND e.deletedAt IS NULL
						AND e.archivedAt IS NULL
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			$result = $stmt->fetch(PDO::FETCH_ASSOC);
			return (int) $result['total'];
		} catch (PDOException $e) {
			error_log("Error counting registrations: " . $e->getMessage());
			return 0;
		}
	}

	/**
	 * Get checkins count for today
	 */
	public function getTodayCheckinsCount()
	{
		$sql = "
            SELECT COUNT(*) as total
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            INNER JOIN Eventi e ON ie.idEvento = e.adnkronosId
            WHERE u.deletedAt IS NULL
						AND e.deletedAt IS NULL
						AND e.archivedAt IS NULL
						AND DATE(e.dataEvento) = CURDATE()
						AND ie.checkin IN ('presenza', 'virtuale')
			";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			$result = $stmt->fetch(PDO::FETCH_ASSOC);
			return (int) $result['total'];
		} catch (PDOException $e) {
			error_log("Error counting today checkins: " . $e->getMessage());
			return 0;
		}
	}

	/**
	 * Get recent activity (registrations)
	 */
	public function getRecentActivity($limit = 10)
	{
		$sql = "
            SELECT
                ie.dataiscrizione,
                u.nome,
                u.cognome,
                e.nome as event_nome,
                ie.checkin
            FROM Iscrizione_Eventi ie
            INNER JOIN Utenti u ON ie.idUtente = u.ID
            INNER JOIN Eventi e ON ie.idEvento = e.adnkronosId
            WHERE u.deletedAt IS NULL
                AND e.deletedAt IS NULL
                AND e.archivedAt IS NULL
            ORDER BY ie.dataiscrizione DESC
            LIMIT :limit
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->execute();
			$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

			// Transform for activity feed
			return array_map(function ($row) {
				$title = "Nuova iscrizione: {$row['nome']} {$row['cognome']} a {$row['event_nome']}";
				$icon = 'bi-person-plus';

				if ($row['checkin'] === 'presenza') {
					$title = "Check-in presenza: {$row['nome']} {$row['cognome']}";
					$icon = 'bi-check-circle';
				} elseif ($row['checkin'] === 'virtuale') {
					$title = "Check-in virtuale: {$row['nome']} {$row['cognome']}";
					$icon = 'bi-camera-video';
				}

				return [
					'title' => $title,
					'time' => $this->timeAgo($row['dataiscrizione']),
					'icon' => $icon
				];
			}, $results);
		} catch (PDOException $e) {
			error_log("Error fetching recent activity: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Update registration check-in and optionally status/mailchimp status.
	 */
	public function updateCheckin($registrationId, $checkin, $ruolo = null, $note = null, bool $noteProvided = false, ?string $newStatus = null, ?string $newMailchimpStatus = null)
	{
		$sql = "UPDATE Iscrizione_Eventi SET checkin = :checkin";
		$params = [':checkin' => $checkin];

		if ($newStatus !== null) {
			$sql .= ', status = :status';
			$params[':status'] = $newStatus;
		}

		if ($newMailchimpStatus !== null) {
			$sql .= ', mailchimp_status = :mailchimp_status, mailchimp_synced_at = CURRENT_TIMESTAMP';
			$params[':mailchimp_status'] = $newMailchimpStatus;
		}

		if ($ruolo !== null || $noteProvided) {
			$setParts = [];
			$userSqlParams = [':registrationId' => $registrationId];
			if ($ruolo !== null) {
				$setParts[] = 'u.ruolo = :ruolo';
				$userSqlParams[':ruolo'] = $ruolo;
			}
			if ($noteProvided) {
				$setParts[] = 'u.note = :note';
				$userSqlParams[':note'] = $note;
			}

			if (!empty($setParts)) {
				$userSql = 'UPDATE Utenti u
                      INNER JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
                      SET ' . implode(', ', $setParts) . '
                      WHERE ie.ID = :registrationId';

				try {
					$userStmt = $this->pdo->prepare($userSql);
					foreach ($userSqlParams as $key => $value) {
						if ($key === ':note') {
							if ($value === null) {
								$userStmt->bindValue($key, null, PDO::PARAM_NULL);
							} else {
								$userStmt->bindValue($key, $value, PDO::PARAM_STR);
							}
						} elseif ($key === ':ruolo') {
							$userStmt->bindValue($key, $value, PDO::PARAM_STR);
						} else {
							$userStmt->bindValue($key, $value, PDO::PARAM_INT);
						}
					}
					$userStmt->execute();
				} catch (PDOException $e) {
					error_log("Error updating user data (ruolo/note): " . $e->getMessage());
				}
			}
		}

		$sql .= " WHERE ID = :registrationId";
		$params[':registrationId'] = $registrationId;

		try {
			$stmt = $this->pdo->prepare($sql);
			foreach ($params as $key => $value) {
				$stmt->bindValue($key, $value);
			}
			return $stmt->execute();
		} catch (PDOException $e) {
			error_log("Error updating checkin: " . $e->getMessage());
			throw new Exception("Errore durante l'aggiornamento del check-in");
		}
	}

	public function updateMailchimpStatus(int $registrationId, string $mailchimpStatus): bool
	{
		$sql = "UPDATE Iscrizione_Eventi
				SET mailchimp_status = :mailchimp_status,
					mailchimp_synced_at = CURRENT_TIMESTAMP
				WHERE ID = :registrationId";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':mailchimp_status', $mailchimpStatus, PDO::PARAM_STR);
			$stmt->bindValue(':registrationId', $registrationId, PDO::PARAM_INT);
			return $stmt->execute();
		} catch (PDOException $e) {
			error_log('Error updating Mailchimp status: ' . $e->getMessage());
			return false;
		}
	}

	public function logStatusChange(int $registrationId, ?string $oldStatus, string $newStatus, string $source, ?string $note = null, ?string $mailchimpEvent = null, $mailchimpData = null): void
	{
		$sql = "INSERT INTO Iscrizione_Eventi_Log
				(idIscrizione, oldStatus, newStatus, source, note, mailchimp_event, mailchimp_data, changedAt)
				VALUES (:registrationId, :oldStatus, :newStatus, :source, :note, :mailchimpEvent, :mailchimpData, CURRENT_TIMESTAMP)";

		$mailchimpDataValue = null;
		if ($mailchimpData !== null) {
			$mailchimpDataValue = is_string($mailchimpData)
				? $mailchimpData
				: json_encode($mailchimpData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		}

		try {
			$stmt = $this->pdo->prepare($sql);
			if ($oldStatus === null) {
				$stmt->bindValue(':oldStatus', null, PDO::PARAM_NULL);
			} else {
				$stmt->bindValue(':oldStatus', $oldStatus, PDO::PARAM_STR);
			}
			$stmt->bindValue(':newStatus', $newStatus, PDO::PARAM_STR);
			$stmt->bindValue(':source', $source, PDO::PARAM_STR);
			$stmt->bindValue(':registrationId', $registrationId, PDO::PARAM_INT);
			if ($note === null) {
				$stmt->bindValue(':note', null, PDO::PARAM_NULL);
			} else {
				$stmt->bindValue(':note', $note, PDO::PARAM_STR);
			}
			if ($mailchimpEvent === null) {
				$stmt->bindValue(':mailchimpEvent', null, PDO::PARAM_NULL);
			} else {
				$stmt->bindValue(':mailchimpEvent', $mailchimpEvent, PDO::PARAM_STR);
			}
			if ($mailchimpDataValue === null) {
				$stmt->bindValue(':mailchimpData', null, PDO::PARAM_NULL);
			} else {
				$stmt->bindValue(':mailchimpData', $mailchimpDataValue, PDO::PARAM_STR);
			}
			$stmt->execute();
		} catch (PDOException $e) {
			error_log('Error logging status change: ' . $e->getMessage());
		}
	}

	public function getRegistrationForMailchimp(int $registrationId): ?array
	{
		$sql = "
			SELECT
				ie.ID AS registration_id,
				ie.checkin,
				ie.ref,
				ie.idEvento AS registration_event_adnkronos_id,
				ie.userEventHash AS registration_hash,
				ie.status AS registration_status,
				ie.mailchimp_status AS registration_mailchimp_status,
				ie.dataIscrizione AS registration_created_at,
				# ie.tipoRegistrazione AS tipo_registrazione,
				u.ID AS user_id,
				u.nome AS user_nome,
				u.cognome AS user_cognome,
				u.email AS user_email,
				u.Azienda AS user_azienda,
				u.ruolo AS user_ruolo,
				u.note AS user_note,
				e.ID AS event_id,
				e.adnkronosId AS event_adnkronos_id,
				e.nome AS event_nome,
				e.dataEvento AS event_data,
				e.categoria AS event_categoria,
				e.organizzatore AS event_organizzatore,
				e.sponsor AS event_sponsor
			FROM Iscrizione_Eventi ie
			INNER JOIN Utenti u ON u.ID = ie.idUtente
			LEFT JOIN Eventi e ON e.adnkronosId = ie.idEvento
			WHERE ie.ID = :registrationId AND u.deletedAt IS NULL
			LIMIT 1
		";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':registrationId', $registrationId, PDO::PARAM_INT);
			$stmt->execute();
			$row = $stmt->fetch(PDO::FETCH_ASSOC);
			if (!$row) {
				return null;
			}

			$eventAdnk = $row['event_adnkronos_id'] ?? $row['registration_event_adnkronos_id'] ?? null;
			return [
				'checkin' => $row['checkin'] ?: 'NA',
				'checkin_raw' => $row['checkin'],
				'ruolo' => $row['user_ruolo'] ?? null,
				'note' => $row['user_note'] ?? null,
				'registration_id' => (int)$row['registration_id'],
				'event_ref' => $row['ref'],
				'evento_ref' => $row['ref'],
				'event_register_status' => $row['registration_status'],
				'event_mailchimp_status' => $row['registration_mailchimp_status'],
				'event_registered_at' => $row['registration_created_at'],
				'registration_hash' => $row['registration_hash'],
				'utente' => [
					'id' => (int)$row['user_id'],
					'nome' => $row['user_nome'],
					'cognome' => $row['user_cognome'],
					'email' => $row['user_email'],
					'azienda' => $row['user_azienda'],
					'ruolo' => $row['user_ruolo'],
					'note' => $row['user_note'],
				],
				'evento' => [
					'id' => $row['event_id'] !== null ? (int)$row['event_id'] : null,
					'adnkronos_id' => $eventAdnk,
					'nome' => $row['event_nome'],
					'dataEvento' => $row['event_data'],
					'categoria' => $row['event_categoria'],
					'organizzatore' => $row['event_organizzatore'],
					'sponsor' => $row['event_sponsor'],
				],
				'evento_id' => $row['event_id'] !== null ? (int)$row['event_id'] : null,
				'evento_adnkronos_id' => $eventAdnk,
				'nomeEvento' => $row['event_nome'],
				'dataEvento' => $row['event_data'],
				'categoriaEvento' => $row['event_categoria'],
				'organizzatore' => $row['event_organizzatore'],
				'sponsor' => $row['event_sponsor'],
				'evento_ref' => $row['ref'],
				//'tipoRegistrazione' => $row['tipo_registrazione'] ?? null,
				'tipoRegistrazione' => null,
				'email' => $row['user_email'],
				'azienda' => $row['user_azienda'],
				'nome' => $row['user_nome'],
				'cognome' => $row['user_cognome'],
				'utente_id' => (int)$row['user_id'],
				'utente_note' => $row['user_note'],
			];
		} catch (PDOException $e) {
			error_log('Error fetching registration for Mailchimp: ' . $e->getMessage());
			return null;
		}
	}

	/**
	 * Helper function to calculate time ago
	 */
	private function timeAgo($datetime)
	{
		$time = time() - strtotime($datetime);

		if ($time < 60) {
			return 'Pochi secondi fa';
		} elseif ($time < 3600) {
			$minutes = floor($time / 60);
			return $minutes . ' minuto' . ($minutes > 1 ? 'i' : '') . ' fa';
		} elseif ($time < 86400) {
			$hours = floor($time / 3600);
			return $hours . ' ora' . ($hours > 1 ? 'e' : '') . ' fa';
		} else {
			$days = floor($time / 86400);
			return $days . ' giorno' . ($days > 1 ? 'i' : '') . ' fa';
		}
	}
}
