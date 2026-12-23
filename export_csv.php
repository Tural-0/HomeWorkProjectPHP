<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$filters = $_SESSION['task_filters'] ?? ['showCompleted' => true, 'sort' => 'id_asc'];

try {
    $pdo = Database::getConnection();
    $tasks = Task::getFiltered($pdo, $filters);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tasks_export_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Task Name', 'Description', 'Created Date', 'Deadline Date', 'Priority', 'Category', 'Status', 'Tags']);

    foreach ($tasks as $task) {
        $tagNames = implode(', ', array_map(static fn(Tag $t) => $t->labelTag, $task->tags));
        fputcsv($out, [
            $task->idTask,
            $task->nameTask,
            $task->descriptionTask ?? '',
            $task->createdDate,
            $task->deadlineDate,
            $task->labelPriority,
            $task->labelCategory,
            $task->labelStatus,
            $tagNames,
        ]);
    }
    fclose($out);
    exit;
} catch (Throwable $e) {
    setFlash('error', 'Failed to export CSV: ' . $e->getMessage());
    header('Location: table.php');
    exit;
}
