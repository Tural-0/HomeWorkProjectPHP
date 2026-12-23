<?php

/**
 * Priority entity and repository.
 */
class Priority
{
    public int $idPriority;
    public string $labelPriority;

    public function __construct(int $idPriority = 0, string $labelPriority = '')
    {
        $this->idPriority = $idPriority;
        $this->labelPriority = $labelPriority;
    }

    /**
     * Fetch all priorities ordered by ID.
     *
     * @return Priority[]
     */
    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idPriority, labelPriority FROM priority ORDER BY idPriority ASC');
        $priorities = [];
        while ($row = $stmt->fetch()) {
            $priorities[] = new self((int) $row['idPriority'], $row['labelPriority']);
        }
        return $priorities;
    }

    /**
     * Find a priority by its primary key.
     */
    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT idPriority, labelPriority FROM priority WHERE idPriority = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? new self((int) $row['idPriority'], $row['labelPriority']) : null;
    }
}
