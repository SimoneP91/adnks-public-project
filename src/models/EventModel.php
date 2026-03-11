<?php

require_once __DIR__ . '/../classes/Database.php';

class EventModel
{
	private $pdo;

	public function __construct()
	{
		$this->pdo = getDB();
	}

	/**
	 * Filter events by search, type and status, with registration counts
	 *
	 * @param string|null $search  Free text on nome/categoria/ID
	 * @param string|null $type    'in presenza' | 'virtuale'
	 * @param string|null $status  'futuro' | 'passato' | 'attivo' | 'archiviato'
	 * @return array<int,array<string,mixed>>
	 */
	public function filterEvents(?string $search = null, ?string $type = null, ?string $status = null): array
	{
		$where = [
			'e.deletedAt IS NULL',
		];
		$params = [];

		if ($search !== null && trim($search) !== '') {
			$params[':q'] = '%' . trim($search) . '%';
			$where[] = '(
                UPPER(e.nome) LIKE UPPER(:q)
            )';
		}

		if ($type !== null && trim($type) !== '') {
			$params[':tipo'] = trim($type);
			$where[] = 'e.tipo = :tipo';
		}

		if ($status !== null && trim($status) !== '') {
			$s = strtolower(trim($status));
			if ($s === 'futuro' || $s === 'attivo' || $s === 'active') {
				$where[] = 'e.archivedAt IS NULL';
				$where[] = 'e.dataEvento > NOW()';
			} elseif ($s === 'passato' || $s === 'past') {
				$where[] = 'e.archivedAt IS NULL';
				$where[] = 'e.dataEvento < NOW()';
			} elseif ($s === 'archiviato' || $s === 'archiviati' || $s === 'archived') {
				$where[] = 'e.archivedAt IS NOT NULL';
			}
		}

		$sql = "
            SELECT
                e.adnkronosId as ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                e.createdAt,
                e.updatedAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.adnkronosId = ie.idEvento
            WHERE " . implode(' AND ', $where) . "
            GROUP BY e.adnkronosId
            ORDER BY e.dataEvento ASC
        ";

		//var_dump($sql, $params); die();

		try {
			$stmt = $this->pdo->prepare($sql);
			foreach ($params as $k => $v) {
				$stmt->bindValue($k, $v, PDO::PARAM_STR);
			}
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error filtering events: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Get all events with registration counts
	 */
	public function getAllEvents()
	{
		$sql = "
            SELECT
                e.adnkronosId as ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                e.createdAt,
                e.updatedAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.adnkronosId = ie.idEvento
	            WHERE e.deletedAt IS NULL
            GROUP BY e.adnkronosId
            ORDER BY e.dataEvento ASC
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error fetching events: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Filter events with pagination (LIMIT/OFFSET)
	 *
	 * @param string|null $search
	 * @param string|null $type
	 * @param string|null $status  futuro|passato|attivo|archiviato
	 * @param int $page           1-based page index
	 * @param int $perPage        items per page
	 * @return array{items: array<int,array<string,mixed>>, total:int, page:int, per_page:int}
	 */
	public function filterEventsPaginated(?string $search, ?string $type, ?string $status, int $page = 1, int $perPage = 10, ?string $sortField = null, ?string $sortDirection = null): array
	{
		$page = max(1, (int)$page);
		$perPage = max(1, (int)$perPage);
		$offset = ($page - 1) * $perPage;
		$direction = strtoupper($sortDirection ?? '');
		if ($direction !== 'ASC' && $direction !== 'DESC') {
			$direction = 'ASC';
		}
		$sortKey = $sortField !== null ? strtolower($sortField) : null;
		$sortMap = [
			'id' => ['e.adnkronosId'],
			'nome' => ['e.nome'],
			'data' => ['e.dataEvento'],
			'iscrizioni' => ['iscrizioni_count'],
			'checkins' => ['checkins_validi'],
			'stato' => ['status_rank'],
		];
		$orderColumns = $sortMap[$sortKey] ?? ['e.dataEvento'];
		$orderParts = array_map(static function (string $column) use ($direction): string {
			return $column . ' ' . $direction;
		}, $orderColumns);
		if (!in_array('e.adnkronosId', $orderColumns, true)) {
			$orderParts[] = 'e.adnkronosId ' . $direction;
		}
		$orderSql = implode(', ', $orderParts);

		$where = [
			'e.deletedAt IS NULL',
		];
		$params = [];

		if ($search !== null && trim($search) !== '') {
			$params[':q'] = '%' . trim($search) . '%';
			$where[] = '(
                UPPER(e.nome) LIKE UPPER(:q) 
            )';
		}

		if ($type !== null && trim($type) !== '') {
			$params[':tipo'] = trim($type);
			$where[] = 'e.tipo = :tipo';
		}

		if ($status !== null && trim($status) !== '') {
			$s = strtolower(trim($status));
			if ($s === 'futuro' || $s === 'attivo' || $s === 'active') {
				$where[] = 'e.archivedAt IS NULL';
				$where[] = 'e.dataEvento > NOW()';
			} elseif ($s === 'passato' || $s === 'past') {
				$where[] = 'e.archivedAt IS NULL';
				$where[] = 'e.dataEvento < NOW()';
			} elseif ($s === 'archiviato' || $s === 'archiviati' || $s === 'archived') {
				$where[] = 'e.archivedAt IS NOT NULL';
			}
		}

		$whereSql = implode(' AND ', $where);

		// Total count (distinct events)
		$sqlTotal = "SELECT COUNT(*) AS total FROM Eventi e WHERE {$whereSql}";
		$total = 0;
		try {
			$stmtT = $this->pdo->prepare($sqlTotal);
			foreach ($params as $k => $v) {
				$stmtT->bindValue($k, $v, PDO::PARAM_STR);
			}
			$stmtT->execute();
			$rowT = $stmtT->fetch(PDO::FETCH_ASSOC);
			$total = (int)($rowT['total'] ?? 0);
		} catch (PDOException $e) {
			error_log("Error counting filtered events: " . $e->getMessage());
		}

		// Page items
		$sql = "
            SELECT
                e.adnkronosId as ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                e.createdAt,
                e.updatedAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na,
                CASE
                    WHEN e.archivedAt IS NOT NULL THEN 2
                    WHEN e.dataEvento > NOW() THEN 0
                    ELSE 1
                END AS status_rank
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.adnkronosId = ie.idEvento
            WHERE {$whereSql}
            GROUP BY e.adnkronosId
            ORDER BY {$orderSql}
            LIMIT :limit OFFSET :offset
        ";

		$items = [];
		try {
			$stmt = $this->pdo->prepare($sql);
			foreach ($params as $k => $v) {
				$stmt->bindValue($k, $v, PDO::PARAM_STR);
			}
			$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
			$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
			$stmt->execute();
			$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error fetching filtered events page: " . $e->getMessage());
		}

		return [
			'items' => $items,
			'total' => $total,
			'page' => $page,
			'per_page' => $perPage,
		];
	}

	/**
	 * Get upcoming events (future events)
	 */
	public function getUpcomingEvents($limit = 10)
	{
		$sql = "
            SELECT
                e.adnkronosId as ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.adnkronosId = ie.idEvento
            WHERE e.deletedAt IS NULL
                AND e.archivedAt IS NULL
                AND e.dataEvento > NOW()
            GROUP BY e.adnkronosId
            ORDER BY e.dataEvento ASC
            LIMIT :limit
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error fetching upcoming events: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Get event by ID
	 */
	public function getEventById($eventId)
	{
		$sql = "
            SELECT
                e.ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                e.createdAt,
                e.updatedAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.ID = ie.idEvento
            WHERE e.ID = :eventId
                AND e.deletedAt IS NULL
                AND e.archivedAt IS NULL
            GROUP BY e.ID
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->bindValue(':eventId', $eventId, PDO::PARAM_INT);
			$stmt->execute();
			return $stmt->fetch(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error fetching event by ID: " . $e->getMessage());
			return null;
		}
	}

	/**
	 * Get total events count
	 */
	public function getTotalEventsCount()
	{
		$sql = "SELECT COUNT(*) as total FROM Eventi WHERE deletedAt IS NULL AND archivedAt IS NULL";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			$result = $stmt->fetch(PDO::FETCH_ASSOC);
			return (int) $result['total'];
		} catch (PDOException $e) {
			error_log("Error counting events: " . $e->getMessage());
			return 0;
		}
	}

	/**
	 * Get events by status (future, past, today, archived)
	 */
	public function getEventsByStatus($status = 'all')
	{
		$whereClause = "e.deletedAt IS NULL";

		switch ($status) {
			case 'future':
				$whereClause .= " AND e.archivedAt IS NULL AND e.dataEvento > NOW()";
				break;
			case 'past':
				$whereClause .= " AND e.archivedAt IS NULL AND e.dataEvento < NOW()";
				break;
			case 'today':
				$whereClause .= " AND e.archivedAt IS NULL AND DATE(e.dataEvento) = CURDATE()";
				break;
			case 'archived':
			case 'archiviato':
			case 'archiviati':
				$whereClause .= " AND e.archivedAt IS NOT NULL";
				break;
		}

		$sql = "
            SELECT
                e.ID,
                e.nome,
                e.dataEvento,
                e.categoria,
                e.tipo,
                e.archivedAt,
                e.createdAt,
                COUNT(ie.ID) as iscrizioni_count,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND ie.checkin IS NOT NULL
                        AND ie.checkin <> ''
                        AND UPPER(ie.checkin) <> 'NA'
                    THEN 1 ELSE 0
                END) as checkins_validi,
                SUM(CASE
                    WHEN ie.ID IS NOT NULL
                        AND (ie.checkin IS NULL OR ie.checkin = '' OR UPPER(ie.checkin) = 'NA')
                    THEN 1 ELSE 0
                END) as checkins_na
            FROM Eventi e
            LEFT JOIN Iscrizione_Eventi ie ON e.adnkronosId = ie.idEvento
            WHERE {$whereClause}
            GROUP BY e.adnkronosId
            ORDER BY e.dataEvento DESC
        ";

		try {
			$stmt = $this->pdo->prepare($sql);
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log("Error fetching events by status: " . $e->getMessage());
			return [];
		}
	}

	/**
	 * Create new event
	 */
	public function createEvent($data)
	{
		$sql = "INSERT INTO Eventi (nome, dataEvento, categoria, tipo, createdAt, updatedAt)
                VALUES (:nome, :dataEvento, :categoria, :tipo, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

		try {
			$stmt = $this->pdo->prepare($sql);

			// Convert date format if needed
			$dataEvento = $data['dataEvento'];
			if (strpos($dataEvento, 'T') !== false) {
				$date = DateTime::createFromFormat('Y-m-d\TH:i', $dataEvento);
				if ($date) {
					$dataEvento = $date->format('Y-m-d H:i:s');
				}
			}

			$params = [
				':nome' => trim($data['nome']),
				':dataEvento' => $dataEvento,
				':categoria' => trim($data['categoria']),
				':tipo' => $data['tipo']
			];

			$stmt->execute($params);
			return $this->pdo->lastInsertId();
		} catch (PDOException $e) {
			error_log("Error creating event: " . $e->getMessage());
			throw new Exception("Errore durante la creazione dell'evento");
		}
	}
}
