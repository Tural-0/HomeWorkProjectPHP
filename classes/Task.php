<?php

require_once __DIR__ . '/Tag.php';

/**
 * Task entity and repository with full CRUD, filtering, sorting, and SQL analytics.
 */
class Task
{
    public int $idTask;
    public string $nameTask;
    public ?string $descriptionTask;
    public string $createdDate;
    public string $deadlineDate;
    public int $idPriority;
    public int $idCategory;
    public int $idStatus;

    // Joined display labels
    public string $labelPriority = '';
    public string $labelCategory = '';
    public string $labelStatus = '';

    /** @var Tag[] */
    public array $tags = [];

    public function __construct(array $data = [])
    {
        $this->idTask          = isset($data['idTask']) ? (int) $data['idTask'] : 0;
        $this->nameTask        = $data['nameTask'] ?? '';
        $this->descriptionTask = $data['descriptionTask'] ?? null;
        $this->createdDate     = $data['createdDate'] ?? date('Y-m-d');
        $this->deadlineDate    = $data['deadlineDate'] ?? date('Y-m-d');
        $this->idPriority      = isset($data['idPriority']) ? (int) $data['idPriority'] : 0;
        $this->idCategory      = isset($data['idCategory']) ? (int) $data['idCategory'] : 0;
        $this->idStatus        = isset($data['idStatus']) ? (int) $data['idStatus'] : 0;
        $this->labelPriority   = $data['labelPriority'] ?? '';
        $this->labelCategory   = $data['labelCategory'] ?? '';
        $this->labelStatus     = $data['labelStatus'] ?? '';
    }

    /**
     * Create a new task and its tag associations.
     *
     * @param int[] $tagIds
     */
    public static function create(PDO $pdo, self $task, array $tagIds = []): int
    {
        $pdo->beginTransaction();
        try {
            $sql = 'INSERT INTO task (nameTask, descriptionTask, createdDate, deadlineDate, idPriority, idCategory, idStatus)
                    VALUES (:nameTask, :descriptionTask, :createdDate, :deadlineDate, :idPriority, :idCategory, :idStatus)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nameTask'        => $task->nameTask,
                ':descriptionTask' => $task->descriptionTask !== '' ? $task->descriptionTask : null,
                ':createdDate'     => $task->createdDate,
                ':deadlineDate'    => $task->deadlineDate,
                ':idPriority'      => $task->idPriority,
                ':idCategory'      => $task->idCategory,
                ':idStatus'        => $task->idStatus,
            ]);

            $newId = (int) $pdo->lastInsertId();
            self::syncTags($pdo, $newId, $tagIds);

            $pdo->commit();
            return $newId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing task and its tag associations.
     *
     * @param int[] $tagIds
     */
    public static function update(PDO $pdo, self $task, array $tagIds = []): bool
    {
        $pdo->beginTransaction();
        try {
            $sql = 'UPDATE task
                    SET nameTask = :nameTask,
                        descriptionTask = :descriptionTask,
                        createdDate = :createdDate,
                        deadlineDate = :deadlineDate,
                        idPriority = :idPriority,
                        idCategory = :idCategory,
                        idStatus = :idStatus
                    WHERE idTask = :idTask';
            $stmt = $pdo->prepare($sql);
            $result = $stmt->execute([
                ':nameTask'        => $task->nameTask,
                ':descriptionTask' => $task->descriptionTask !== '' ? $task->descriptionTask : null,
                ':createdDate'     => $task->createdDate,
                ':deadlineDate'    => $task->deadlineDate,
                ':idPriority'      => $task->idPriority,
                ':idCategory'      => $task->idCategory,
                ':idStatus'        => $task->idStatus,
                ':idTask'          => $task->idTask,
            ]);

            self::syncTags($pdo, $task->idTask, $tagIds);

            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update only the status of a task.
     */
    public static function updateStatus(PDO $pdo, int $idTask, int $idStatus): bool
    {
        $stmt = $pdo->prepare('UPDATE task SET idStatus = :idStatus WHERE idTask = :idTask');
        return $stmt->execute([
            ':idStatus' => $idStatus,
            ':idTask'   => $idTask,
        ]);
    }

    /**
     * Delete a task and its many-to-many tag links.
     */
    public static function delete(PDO $pdo, int $idTask): bool
    {
        $pdo->beginTransaction();
        try {
            $stmtTags = $pdo->prepare('DELETE FROM task_tag WHERE idTask = :idTask');
            $stmtTags->execute([':idTask' => $idTask]);

            $stmtTask = $pdo->prepare('DELETE FROM task WHERE idTask = :idTask');
            $result = $stmtTask->execute([':idTask' => $idTask]);

            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Find a single task with its joined labels and tags.
     */
    public static function findById(PDO $pdo, int $idTask): ?self
    {
        $sql = 'SELECT t.*,
                       p.labelPriority,
                       c.labelCategory,
                       s.labelStatus
                FROM task t
                INNER JOIN priority p ON t.idPriority = p.idPriority
                INNER JOIN category c ON t.idCategory = c.idCategory
                INNER JOIN status s   ON t.idStatus   = s.idStatus
                WHERE t.idTask = :idTask';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':idTask' => $idTask]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $task = new self($row);
        $task->tags = Tag::getForTask($pdo, $task->idTask);
        return $task;
    }

    /**
     * Fetch tasks matching search, filter, and sort criteria via SQL.
     *
     * @return Task[]
     */
    public static function getFiltered(PDO $pdo, array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(t.nameTask LIKE :searchName OR t.descriptionTask LIKE :searchDesc)';
            $term = '%' . $filters['search'] . '%';
            $params[':searchName'] = $term;
            $params[':searchDesc'] = $term;
        }

        if (!empty($filters['priority']) && (int) $filters['priority'] > 0) {
            $where[] = 't.idPriority = :priority';
            $params[':priority'] = (int) $filters['priority'];
        }

        if (!empty($filters['category']) && (int) $filters['category'] > 0) {
            $where[] = 't.idCategory = :category';
            $params[':category'] = (int) $filters['category'];
        }

        if (!empty($filters['status']) && (int) $filters['status'] > 0) {
            $where[] = 't.idStatus = :status';
            $params[':status'] = (int) $filters['status'];
        }

        if (empty($filters['showCompleted'])) {
            $where[] = 's.labelStatus <> :completedLabel';
            $params[':completedLabel'] = 'Completed';
        }

        if (!empty($filters['dateFrom'])) {
            $where[] = 't.deadlineDate >= :dateFrom';
            $params[':dateFrom'] = $filters['dateFrom'];
        }

        if (!empty($filters['dateTo'])) {
            $where[] = 't.deadlineDate <= :dateTo';
            $params[':dateTo'] = $filters['dateTo'];
        }

        $tagJoin = '';
        if (!empty($filters['tag']) && (int) $filters['tag'] > 0) {
            $tagJoin = 'INNER JOIN task_tag tt_filter ON tt_filter.idTask = t.idTask AND tt_filter.idTag = :tagId';
            $params[':tagId'] = (int) $filters['tag'];
        }

        $sortMap = [
            'deadline_asc'  => 't.deadlineDate ASC, t.idTask ASC',
            'deadline_desc' => 't.deadlineDate DESC, t.idTask DESC',
            'created_desc'  => 't.createdDate DESC, t.idTask DESC',
            'priority_desc' => 't.idPriority DESC, t.deadlineDate ASC',
            'id_asc'        => 't.idTask ASC',
        ];
        $sortKey = $filters['sort'] ?? 'id_asc';
        $orderBy = $sortMap[$sortKey] ?? $sortMap['id_asc'];

        $sql = "SELECT DISTINCT t.*,
                       p.labelPriority,
                       c.labelCategory,
                       s.labelStatus
                FROM task t
                INNER JOIN priority p ON t.idPriority = p.idPriority
                INNER JOIN category c ON t.idCategory = c.idCategory
                INNER JOIN status s   ON t.idStatus   = s.idStatus
                $tagJoin";

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= " ORDER BY $orderBy";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return [];
        }

        // Batch-load tags for all returned tasks to avoid N+1 queries
        $taskIds = array_map(static fn($r) => (int) $r['idTask'], $rows);
        $tagsByTask = self::getTagsForTaskIds($pdo, $taskIds);

        $tasks = [];
        foreach ($rows as $row) {
            $task = new self($row);
            $task->tags = $tagsByTask[$task->idTask] ?? [];
            $tasks[] = $task;
        }

        return $tasks;
    }

    /**
     * Compute SQL-backed statistics and chart datasets with optional filters.
     */
    public static function getStatistics(PDO $pdo, array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['dateFrom'])) {
            $where[] = 't.createdDate >= :dateFrom';
            $params[':dateFrom'] = $filters['dateFrom'];
        }
        if (!empty($filters['dateTo'])) {
            $where[] = 't.createdDate <= :dateTo';
            $params[':dateTo'] = $filters['dateTo'];
        }
        if (!empty($filters['category']) && (int) $filters['category'] > 0) {
            $where[] = 't.idCategory = :category';
            $params[':category'] = (int) $filters['category'];
        }
        if (!empty($filters['priority']) && (int) $filters['priority'] > 0) {
            $where[] = 't.idPriority = :priority';
            $params[':priority'] = (int) $filters['priority'];
        }
        if (!empty($filters['status']) && (int) $filters['status'] > 0) {
            $where[] = 't.idStatus = :status';
            $params[':status'] = (int) $filters['status'];
        }

        $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

        // 1. Summary KPIs
        $kpiSql = "SELECT
                       COUNT(*) AS total,
                       SUM(CASE WHEN s.labelStatus = 'Completed' THEN 1 ELSE 0 END) AS completed,
                       SUM(CASE WHEN s.labelStatus <> 'Completed' AND t.deadlineDate < CURDATE() THEN 1 ELSE 0 END) AS overdue,
                       SUM(CASE WHEN s.labelStatus <> 'Completed' AND t.deadlineDate >= CURDATE() AND t.deadlineDate <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS upcoming
                   FROM task t
                   INNER JOIN status s ON t.idStatus = s.idStatus
                   $whereSql";
        $stmt = $pdo->prepare($kpiSql);
        $stmt->execute($params);
        $kpi = $stmt->fetch() ?: ['total' => 0, 'completed' => 0, 'overdue' => 0, 'upcoming' => 0];

        $total     = (int) ($kpi['total'] ?? 0);
        $completed = (int) ($kpi['completed'] ?? 0);
        $overdue   = (int) ($kpi['overdue'] ?? 0);
        $upcoming  = (int) ($kpi['upcoming'] ?? 0);
        $completionRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;

        // Helper for grouped counts with LEFT JOIN so zero-count labels still appear
        $joinCondition = !empty($where) ? (' AND ' . implode(' AND ', $where)) : '';

        $byStatusStmt = $pdo->prepare(
            "SELECT s.labelStatus AS label, COUNT(t.idTask) AS count
             FROM status s
             LEFT JOIN task t ON t.idStatus = s.idStatus $joinCondition
             GROUP BY s.idStatus, s.labelStatus
             ORDER BY s.idStatus ASC"
        );
        $byStatusStmt->execute($params);
        $byStatus = $byStatusStmt->fetchAll();

        $byPriorityStmt = $pdo->prepare(
            "SELECT p.labelPriority AS label, COUNT(t.idTask) AS count
             FROM priority p
             LEFT JOIN task t ON t.idPriority = p.idPriority $joinCondition
             GROUP BY p.idPriority, p.labelPriority
             ORDER BY p.idPriority ASC"
        );
        $byPriorityStmt->execute($params);
        $byPriority = $byPriorityStmt->fetchAll();

        $byCategoryStmt = $pdo->prepare(
            "SELECT c.labelCategory AS label, COUNT(t.idTask) AS count
             FROM category c
             LEFT JOIN task t ON t.idCategory = c.idCategory $joinCondition
             GROUP BY c.idCategory, c.labelCategory
             ORDER BY c.idCategory ASC"
        );
        $byCategoryStmt->execute($params);
        $byCategory = $byCategoryStmt->fetchAll();

        // Many-to-many Tag distribution
        $byTagStmt = $pdo->prepare(
            "SELECT tg.labelTag AS label, COUNT(t.idTask) AS count
             FROM tag tg
             LEFT JOIN task_tag tt ON tt.idTag = tg.idTag
             LEFT JOIN task t ON t.idTask = tt.idTask $joinCondition
             GROUP BY tg.idTag, tg.labelTag
             ORDER BY tg.idTag ASC"
        );
        $byTagStmt->execute($params);
        $byTag = $byTagStmt->fetchAll();

        // Monthly productivity (tasks created vs completed per month)
        $monthlyStmt = $pdo->prepare(
            "SELECT DATE_FORMAT(t.createdDate, '%Y-%m') AS month,
                    COUNT(*) AS created_count,
                    SUM(CASE WHEN s.labelStatus = 'Completed' THEN 1 ELSE 0 END) AS completed_count
             FROM task t
             INNER JOIN status s ON t.idStatus = s.idStatus
             $whereSql
             GROUP BY DATE_FORMAT(t.createdDate, '%Y-%m')
             ORDER BY month ASC"
        );
        $monthlyStmt->execute($params);
        $monthly = $monthlyStmt->fetchAll();

        return [
            'summary' => [
                'total'          => $total,
                'completed'      => $completed,
                'overdue'        => $overdue,
                'upcoming'       => $upcoming,
                'completionRate' => $completionRate,
            ],
            'byStatus'   => $byStatus,
            'byPriority' => $byPriority,
            'byCategory' => $byCategory,
            'byTag'      => $byTag,
            'monthly'    => $monthly,
        ];
    }

    /**
     * Replace all tag associations for a task.
     *
     * @param int[] $tagIds
     */
    private static function syncTags(PDO $pdo, int $idTask, array $tagIds): void
    {
        $del = $pdo->prepare('DELETE FROM task_tag WHERE idTask = :idTask');
        $del->execute([':idTask' => $idTask]);

        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $tagIds), static fn($v) => $v > 0)));
        if (empty($uniqueIds)) {
            return;
        }

        $ins = $pdo->prepare('INSERT INTO task_tag (idTask, idTag) VALUES (:idTask, :idTag)');
        foreach ($uniqueIds as $idTag) {
            $ins->execute([
                ':idTask' => $idTask,
                ':idTag'  => $idTag,
            ]);
        }
    }

    /**
     * Batch-fetch tags for multiple task IDs.
     *
     * @param int[] $taskIds
     * @return array<int, Tag[]>
     */
    private static function getTagsForTaskIds(PDO $pdo, array $taskIds): array
    {
        $placeholders = implode(',', array_fill(0, count($taskIds), '?'));
        $sql = "SELECT tt.idTask, tg.idTag, tg.labelTag
                FROM task_tag tt
                INNER JOIN tag tg ON tg.idTag = tt.idTag
                WHERE tt.idTask IN ($placeholders)
                ORDER BY tg.labelTag ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($taskIds);

        $map = [];
        while ($row = $stmt->fetch()) {
            $idTask = (int) $row['idTask'];
            $map[$idTask][] = new Tag((int) $row['idTag'], $row['labelTag']);
        }
        return $map;
    }
}
