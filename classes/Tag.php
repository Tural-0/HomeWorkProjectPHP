<?php

/**
 * Tag entity and repository (many-to-many with Task via task_tag).
 */
class Tag
{
    public int $idTag;
    public string $labelTag;

    public function __construct(int $idTag = 0, string $labelTag = '')
    {
        $this->idTag = $idTag;
        $this->labelTag = $labelTag;
    }

    /**
     * Fetch all tags ordered by label.
     *
     * @return Tag[]
     */
    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idTag, labelTag FROM tag ORDER BY idTag ASC');
        $tags = [];
        while ($row = $stmt->fetch()) {
            $tags[] = new self((int) $row['idTag'], $row['labelTag']);
        }
        return $tags;
    }

    /**
     * Find a tag by its primary key.
     */
    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT idTag, labelTag FROM tag WHERE idTag = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? new self((int) $row['idTag'], $row['labelTag']) : null;
    }

    /**
     * Create a new tag if it does not already exist, returning its ID.
     */
    public static function create(PDO $pdo, string $label): int
    {
        $stmt = $pdo->prepare('SELECT idTag FROM tag WHERE LOWER(labelTag) = LOWER(:label)');
        $stmt->execute([':label' => $label]);
        $existing = $stmt->fetch();
        if ($existing) {
            return (int) $existing['idTag'];
        }

        $insert = $pdo->prepare('INSERT INTO tag (labelTag) VALUES (:label)');
        $insert->execute([':label' => $label]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Fetch all tags associated with a given task ID.
     *
     * @return Tag[]
     */
    public static function getForTask(PDO $pdo, int $idTask): array
    {
        $sql = 'SELECT tg.idTag, tg.labelTag
                FROM tag tg
                INNER JOIN task_tag tt ON tt.idTag = tg.idTag
                WHERE tt.idTask = :idTask
                ORDER BY tg.labelTag ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':idTask' => $idTask]);

        $tags = [];
        while ($row = $stmt->fetch()) {
            $tags[] = new self((int) $row['idTag'], $row['labelTag']);
        }
        return $tags;
    }
}
