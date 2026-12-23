<?php

/**
 * Status entity and repository.
 */
class Status
{
    public int $idStatus;
    public string $labelStatus;

    public function __construct(int $idStatus = 0, string $labelStatus = '')
    {
        $this->idStatus = $idStatus;
        $this->labelStatus = $labelStatus;
    }

    /**
     * Fetch all statuses ordered by ID.
     *
     * @return Status[]
     */
    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idStatus, labelStatus FROM status ORDER BY idStatus ASC');
        $statuses = [];
        while ($row = $stmt->fetch()) {
            $statuses[] = new self((int) $row['idStatus'], $row['labelStatus']);
        }
        return $statuses;
    }

    /**
     * Find a status by its primary key.
     */
    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT idStatus, labelStatus FROM status WHERE idStatus = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? new self((int) $row['idStatus'], $row['labelStatus']) : null;
    }
}
