<?php

/**
 * Category entity and repository.
 */
class Category
{
    public int $idCategory;
    public string $labelCategory;

    public function __construct(int $idCategory = 0, string $labelCategory = '')
    {
        $this->idCategory = $idCategory;
        $this->labelCategory = $labelCategory;
    }

    /**
     * Fetch all categories ordered by ID.
     *
     * @return Category[]
     */
    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idCategory, labelCategory FROM category ORDER BY idCategory ASC');
        $categories = [];
        while ($row = $stmt->fetch()) {
            $categories[] = new self((int) $row['idCategory'], $row['labelCategory']);
        }
        return $categories;
    }

    /**
     * Find a category by its primary key.
     */
    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT idCategory, labelCategory FROM category WHERE idCategory = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? new self((int) $row['idCategory'], $row['labelCategory']) : null;
    }
}
