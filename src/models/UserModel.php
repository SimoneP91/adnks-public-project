<?php

use InvalidArgumentException;

require_once __DIR__ . '/../classes/Database.php';

class UserModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = getDB();
    }

    /**
     * Filter users by search, company and status, with registration counts
     */
    public function filterUsers(?string $search = null, ?string $company = null, ?string $status = null): array
    {
        $where = [ 'u.deletedAt IS NULL' ];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $params[':q'] = '%' . trim($search) . '%';
            $where[] = " CONCAT_WS(' ', u.nome, u.cognome, u.email, u.Azienda, u.ID) LIKE :q ";
        }

        if ($company !== null && trim($company) !== '') {
            $params[':az'] = trim($company);
            $where[] = 'u.Azienda = :az';
        }

        if ($status !== null && trim($status) !== '') {
            $s = strtolower(trim($status));
            if ($s === 'active' || $s === 'attivo') {
                $where[] = "(u.status = 'active' OR u.status IS NULL)";
            } elseif ($s === 'inactive' || $s === 'inattivo') {
                $where[] = "u.status = 'inactive'";
            }
        }

        $sql = "
            SELECT
                u.ID,
                u.nome,
                u.cognome,
                u.email,
                u.telefono,
                u.ruolo,
                u.Azienda as azienda,
                u.status,
                u.createdAt,
                u.updatedAt,
                COUNT(ie.ID) as registrations_count,
                MAX(ie.dataiscrizione) as last_registration
            FROM Utenti u
            LEFT JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
            WHERE " . implode(' AND ', $where) . "
            GROUP BY u.ID
            ORDER BY u.cognome ASC, u.nome ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, PDO::PARAM_STR);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error filtering users: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Filter users with pagination and total count
     *
     * @return array{items: array<int,array<string,mixed>>, total:int, page:int, per_page:int}
     */
    public function filterUsersPaginated(?string $search, ?string $company, ?string $status, int $page = 1, int $perPage = 10, ?string $sortField = null, ?string $sortDirection = null): array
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
            'id' => ['u.ID'],
            'nome' => ['u.cognome', 'u.nome'],
            'email' => ['u.email'],
            'azienda' => ['u.Azienda'],
            'telefono' => ['u.telefono'],
            'ruolo' => ['u.ruolo'],
            'registrazioni' => ['registrations_count'],
            'status' => ['u.status'],
        ];
        $orderColumns = $sortMap[$sortKey] ?? ['u.cognome', 'u.nome'];
        $orderParts = array_map(static function (string $column) use ($direction): string {
            return $column . ' ' . $direction;
        }, $orderColumns);
        if (!in_array('u.ID', $orderColumns, true)) {
            $orderParts[] = 'u.ID ' . $direction;
        }
        $orderSql = implode(', ', $orderParts);

        $where = [ "u.deletedAt IS NULL" ];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $params[':q'] = '%' . trim($search) . '%';
            $where[] = " CONCAT_WS(' ', u.nome, u.cognome, u.email, u.Azienda, u.ID) LIKE :q ";
        }

        if ($company !== null && trim($company) !== '') {
            $params[':az'] = trim($company);
            $where[] = 'u.Azienda = :az';
        }

        if ($status !== null && trim($status) !== '') {
            $s = strtolower(trim($status));
            if ($s === 'active' || $s === 'attivo') {
                $where[] = "(u.status = 'active' OR u.status IS NULL)";
            } elseif ($s === 'unactive' || $s === 'inattivo') {
                $where[] = "u.status = 'unactive'";
            }
        }

        $whereSql = implode(' AND ', $where);

        // Total count
        $sqlTotal = "SELECT COUNT(*) AS total FROM Utenti u WHERE {$whereSql}";
        $total = 0;
        try {
            $stT = $this->pdo->prepare($sqlTotal);
            foreach ($params as $k => $v) { $stT->bindValue($k, $v, PDO::PARAM_STR); }
            $stT->execute();
            $rowT = $stT->fetch(PDO::FETCH_ASSOC);
            $total = (int)($rowT['total'] ?? 0);
        } catch (PDOException $e) {
            error_log("Error counting filtered users: " . $e->getMessage());
        }

        // Page items
        $sql = "
            SELECT
                u.ID,
                u.nome,
                u.cognome,
                u.email,
                u.telefono,
                u.ruolo,
                u.Azienda as azienda,
                u.status,
                u.createdAt,
                u.updatedAt,
                COUNT(ie.ID) as registrations_count,
                MAX(ie.dataiscrizione) as last_registration
            FROM Utenti u
            LEFT JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
            WHERE {$whereSql}
            GROUP BY u.ID
            ORDER BY {$orderSql}
            LIMIT :limit OFFSET :offset
        ";

        $items = [];
        try {
            $st = $this->pdo->prepare($sql);
            foreach ($params as $k => $v) { $st->bindValue($k, $v, PDO::PARAM_STR); }
            $st->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $st->bindValue(':offset', $offset, PDO::PARAM_INT);
            $st->execute();
            $items = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching filtered users page: " . $e->getMessage());
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }


    /**
     * Get all users with registration counts
     */
    public function getAllUsers()
    {
        $sql = "
            SELECT
                u.ID,
                u.nome,
                u.cognome,
                u.email,
                u.telefono,
                u.ruolo,
                u.Azienda as azienda,
                u.status,
                u.createdAt,
                u.updatedAt,
                COUNT(ie.ID) as registrations_count,
                MAX(ie.dataiscrizione) as last_registration
            FROM Utenti u
            LEFT JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
            WHERE u.deletedAt IS NULL
            GROUP BY u.ID
            ORDER BY u.cognome ASC, u.nome ASC
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get user by ID
     */
    public function getUserById($userId)
    {
        $sql = "
            SELECT
                u.ID,
                u.nome,
                u.cognome,
                u.email,
                u.telefono,
                u.ruolo,
                u.Azienda as azienda,
                u.status,
                u.createdAt,
                u.updatedAt,
                COUNT(ie.ID) as registrations_count
            FROM Utenti u
            LEFT JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
            WHERE u.ID = :userId AND u.deletedAt IS NULL
            GROUP BY u.ID
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching user by ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get total users count
     */
    public function getTotalUsersCount()
    {
        $sql = "SELECT COUNT(*) as total FROM Utenti WHERE deletedAt IS NULL";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting users: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get active users count
     */
    public function getActiveUsersCount()
    {
        $sql = "SELECT COUNT(*) as total FROM Utenti WHERE deletedAt IS NULL AND (status = 'active' OR status IS NULL)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting active users: " . $e->getMessage());
            return 0;
        }
    }

        /**
     * Get inactive users count
     */
    public function getInactiveUsersCount()
    {
        $sql = "SELECT COUNT(*) as total FROM Utenti WHERE deletedAt IS NULL AND (status = 'unactive' OR status IS NULL)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting unactive users: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get new users count (created in last N days)
     */
    public function getNewUsersCount($days = 30)
    {
        $sql = "SELECT COUNT(*) as total FROM Utenti WHERE deletedAt IS NULL AND createdAt >= DATE_SUB(NOW(), INTERVAL :days DAY)";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting new users: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get users with registrations count
     */
    public function getUsersWithRegistrationsCount()
    {
        $sql = "
            SELECT COUNT(DISTINCT u.ID) as total
            FROM Utenti u
            INNER JOIN Iscrizione_Eventi ie ON u.ID = ie.idUtente
            WHERE u.deletedAt IS NULL
        ";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting users with registrations: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get unique companies
     */
    public function getUniqueCompanies()
    {
        $sql = "SELECT DISTINCT Azienda FROM Utenti WHERE deletedAt IS NULL AND Azienda IS NOT NULL AND Azienda != '' ORDER BY Azienda";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return array_column($results, 'Azienda');
        } catch (PDOException $e) {
            error_log("Error fetching unique companies: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create new user
     */
    public function createUser($data)
    {
        $telefono = $this->normalizePhone($data['telefono'] ?? null);
        $sql = "INSERT INTO Utenti (nome, cognome, email, telefono, ruolo, Azienda, status, createdAt, updatedAt)
                VALUES (:nome, :cognome, :email, :telefono, :ruolo, :azienda, :status, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

        try {
            $stmt = $this->pdo->prepare($sql);

            $params = [
                ':nome' => trim($data['nome']),
                ':cognome' => trim($data['cognome']),
                ':email' => trim($data['email']),
                ':telefono' => $telefono,
                ':ruolo' => !empty($data['ruolo']) ? trim($data['ruolo']) : null,
                ':azienda' => trim($data['azienda']),
                ':status' => $data['status'] ?? 'active'
            ];

            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating user: " . $e->getMessage());
            throw new Exception("Errore durante la creazione dell'utente");
        }
    }

    /**
     * Update user fields (nome, cognome, email, telefono, ruolo, azienda, note)
     */
    public function updateUser(int $userId, array $data): bool
    {
        $telefono = $this->normalizePhone($data['telefono'] ?? null);
        $ruolo = isset($data['ruolo']) ? trim((string)$data['ruolo']) : '';
        $note = isset($data['note']) ? trim((string)$data['note']) : '';

        $sql = "UPDATE Utenti SET 
                    nome = :nome,
                    cognome = :cognome,
                    email = :email,
                    telefono = :telefono,
                    ruolo = :ruolo,
                    Azienda = :azienda,
                    note = :note,
                    updatedAt = CURRENT_TIMESTAMP
                WHERE ID = :userId";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':nome', isset($data['nome']) ? trim((string)$data['nome']) : '', PDO::PARAM_STR);
            $stmt->bindValue(':cognome', isset($data['cognome']) ? trim((string)$data['cognome']) : '', PDO::PARAM_STR);
            $stmt->bindValue(':email', isset($data['email']) ? trim((string)$data['email']) : '', PDO::PARAM_STR);
            $stmt->bindValue(':telefono', $telefono, $telefono !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':ruolo', $ruolo !== '' ? $ruolo : null, $ruolo !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':azienda', isset($data['azienda']) ? trim((string)$data['azienda']) : '', PDO::PARAM_STR);
            $stmt->bindValue(':note', $note !== '' ? $note : null, $note !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating user: " . $e->getMessage());
            throw new Exception("Errore durante l'aggiornamento dell'utente");
        }
    }

    /**
     * Update user status
     */
    public function updateUserStatus($userId, $status)
    {
        $sql = "UPDATE Utenti SET status = :status, updatedAt = CURRENT_TIMESTAMP WHERE ID = :userId";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error updating user status: " . $e->getMessage());
            throw new Exception("Errore durante l'aggiornamento dello status dell'utente");
        }
    }

    private function normalizePhone($telefono)
    {
        if ($telefono === null) {
            return null;
        }

        $tel = trim((string)$telefono);
        if ($tel === '') {
            return null;
        }

        if (strlen($tel) > 30 || !preg_match('/^[0-9\s\+\-\(\)]+$/', $tel)) {
            throw new InvalidArgumentException('Il telefono può contenere solo numeri, spazi, +, -, ( ).');
        }

        return $tel;
    }
}
