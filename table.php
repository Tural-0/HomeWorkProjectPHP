<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Tag.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$dbError = null;
$tasks = [];
$priorities = [];
$categories = [];
$statuses = [];
$tags = [];
$stats = [
    'summary'  => ['total' => 0, 'completed' => 0, 'overdue' => 0, 'upcoming' => 0, 'completionRate' => 0],
    'byStatus' => [],
];

// Handle reset filters
if (isset($_GET['reset'])) {
    unset($_SESSION['task_filters']);
    header('Location: table.php');
    exit;
}

// Read filters from GET or fall back to session
$hasGetFilter = isset($_GET['search']) || isset($_GET['priority']) || isset($_GET['category'])
    || isset($_GET['status']) || isset($_GET['tag']) || isset($_GET['dateFrom'])
    || isset($_GET['dateTo']) || isset($_GET['sort']) || isset($_GET['filter_submitted']);

if ($hasGetFilter) {
    $rawDateFrom = trim((string) ($_GET['dateFrom'] ?? ''));
    $rawDateTo   = trim((string) ($_GET['dateTo'] ?? ''));
    $filters = [
        'search'        => trim((string) ($_GET['search'] ?? '')),
        'priority'      => (int) ($_GET['priority'] ?? 0),
        'category'      => (int) ($_GET['category'] ?? 0),
        'status'        => (int) ($_GET['status'] ?? 0),
        'tag'           => (int) ($_GET['tag'] ?? 0),
        'dateFrom'      => isValidDate($rawDateFrom) ? $rawDateFrom : '',
        'dateTo'        => isValidDate($rawDateTo) ? $rawDateTo : '',
        'showCompleted' => isset($_GET['showCompleted']) && $_GET['showCompleted'] === '1',
        'sort'          => (string) ($_GET['sort'] ?? 'id_asc'),
    ];
    $_SESSION['task_filters'] = $filters;
} elseif (!empty($_SESSION['task_filters'])) {
    $filters = array_merge([
        'dateFrom' => '',
        'dateTo'   => '',
    ], $_SESSION['task_filters']);
} else {
    $filters = [
        'search'        => '',
        'priority'      => 0,
        'category'      => 0,
        'status'        => 0,
        'tag'           => 0,
        'dateFrom'      => '',
        'dateTo'        => '',
        'showCompleted' => true,
        'sort'          => 'id_asc',
    ];
}

try {
    $pdo = Database::getConnection();

    // Handle POST actions (Direct status update or Delete task)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('error', 'Invalid session token. Please try again.');
        } else {
            $action = $_POST['action'] ?? '';
            $idTask = (int) ($_POST['idTask'] ?? 0);

            if ($action === 'update_status' && $idTask > 0) {
                $newStatusId = (int) ($_POST['idStatus'] ?? 0);
                if (Status::findById($pdo, $newStatusId) !== null) {
                    Task::updateStatus($pdo, $idTask, $newStatusId);
                    setFlash('success', "Task #{$idTask} status updated.");
                } else {
                    setFlash('error', 'Invalid status selected.');
                }
            } elseif ($action === 'delete_task' && $idTask > 0) {
                Task::delete($pdo, $idTask);
                setFlash('success', "Task #{$idTask} deleted.");
            }
        }
        header('Location: table.php');
        exit;
    }

    $priorities = Priority::getAll($pdo);
    $categories = Category::getAll($pdo);
    $statuses   = Status::getAll($pdo);
    $tags       = Tag::getAll($pdo);
    $tasks      = Task::getFiltered($pdo, $filters);
    $stats      = Task::getStatistics($pdo);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'All Saved Tasks';
$activePage = 'table';
require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <?= e($dbError) ?>
  </div>
<?php endif; ?>

<section class="kpi-grid" aria-label="Task summary">
  <div class="kpi-card">
    <div class="kpi-label">Total Tasks</div>
    <div class="kpi-value"><?= (int) $stats['summary']['total'] ?></div>
  </div>
  <div class="kpi-card kpi-success">
    <div class="kpi-label">Completed</div>
    <div class="kpi-value"><?= (int) $stats['summary']['completed'] ?> (<?= e((string) $stats['summary']['completionRate']) ?>%)</div>
  </div>
  <div class="kpi-card kpi-danger">
    <div class="kpi-label">Overdue</div>
    <div class="kpi-value"><?= (int) $stats['summary']['overdue'] ?></div>
  </div>
  <div class="kpi-card kpi-warning">
    <div class="kpi-label">Due in 7 Days</div>
    <div class="kpi-value"><?= (int) $stats['summary']['upcoming'] ?></div>
  </div>
</section>

<?php if (!empty($stats['byStatus'])): ?>
<section class="status-counts-bar" aria-label="Tasks per status">
  <span class="status-counts-title">Tasks by Status:</span>
  <?php foreach ($stats['byStatus'] as $st): ?>
    <span class="status-count-pill">
      <?= e($st['label']) ?>: <strong><?= (int) $st['count'] ?></strong>
    </span>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="filter-panel" aria-label="Filter and sort tasks">
  <form method="get" action="table.php">
    <input type="hidden" name="filter_submitted" value="1">
    <div class="filter-bar">
      <div class="field">
        <label for="search">Search</label>
        <input
          type="search"
          id="search"
          name="search"
          placeholder="Title or description..."
          value="<?= e($filters['search']) ?>"
        >
      </div>

      <div class="field">
        <label for="filterPriority">Priority</label>
        <select id="filterPriority" name="priority">
          <option value="0">All Priorities</option>
          <?php foreach ($priorities as $p): ?>
            <option value="<?= (int) $p->idPriority ?>" <?= (int) $filters['priority'] === $p->idPriority ? 'selected' : '' ?>>
              <?= e($p->labelPriority) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="filterCategory">Category</label>
        <select id="filterCategory" name="category">
          <option value="0">All Categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c->idCategory ?>" <?= (int) $filters['category'] === $c->idCategory ? 'selected' : '' ?>>
              <?= e($c->labelCategory) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="filterStatus">Status</label>
        <select id="filterStatus" name="status">
          <option value="0">All Statuses</option>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= (int) $s->idStatus ?>" <?= (int) $filters['status'] === $s->idStatus ? 'selected' : '' ?>>
              <?= e($s->labelStatus) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="filterTag">Tag</label>
        <select id="filterTag" name="tag">
          <option value="0">All Tags</option>
          <?php foreach ($tags as $t): ?>
            <option value="<?= (int) $t->idTag ?>" <?= (int) $filters['tag'] === $t->idTag ? 'selected' : '' ?>>
              <?= e($t->labelTag) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="dateFrom">Deadline From</label>
        <input type="date" id="dateFrom" name="dateFrom" value="<?= e($filters['dateFrom']) ?>">
      </div>

      <div class="field">
        <label for="dateTo">Deadline To</label>
        <input type="date" id="dateTo" name="dateTo" value="<?= e($filters['dateTo']) ?>">
      </div>

      <div class="field">
        <label for="sort">Sort By</label>
        <select id="sort" name="sort">
          <option value="id_asc" <?= $filters['sort'] === 'id_asc' ? 'selected' : '' ?>>ID (Oldest first)</option>
          <option value="deadline_asc" <?= $filters['sort'] === 'deadline_asc' ? 'selected' : '' ?>>Deadline (Earliest)</option>
          <option value="deadline_desc" <?= $filters['sort'] === 'deadline_desc' ? 'selected' : '' ?>>Deadline (Latest)</option>
          <option value="created_desc" <?= $filters['sort'] === 'created_desc' ? 'selected' : '' ?>>Created (Newest)</option>
          <option value="priority_desc" <?= $filters['sort'] === 'priority_desc' ? 'selected' : '' ?>>Priority (Highest)</option>
        </select>
      </div>
    </div>

    <div class="filter-actions">
      <label class="checkbox-inline">
        <input type="checkbox" name="showCompleted" value="1" <?= !empty($filters['showCompleted']) ? 'checked' : '' ?>>
        Show Completed Tasks
      </label>

      <button type="submit" class="btn btn-sm">Apply Filters</button>
      <a href="table.php?reset=1" class="btn btn-sm btn-secondary">Reset</a>
      <a href="export_csv.php" class="btn btn-sm btn-secondary">Export CSV</a>
      <button type="button" class="btn btn-sm btn-secondary" onclick="window.print()">Print Summary</button>
    </div>
  </form>
</section>

<section class="table-wrapper" aria-label="Tasks table">
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Task Name</th>
        <th>Description</th>
        <th>Created</th>
        <th>Deadline</th>
        <th>Priority</th>
        <th>Category</th>
        <th>Tags</th>
        <th>Status (Direct Update)</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($tasks)): ?>
        <tr>
          <td colspan="10">No tasks match the current filters.</td>
        </tr>
      <?php else: ?>
        <?php $today = date('Y-m-d'); ?>
        <?php foreach ($tasks as $task): ?>
          <?php $isOverdue = ($task->labelStatus !== 'Completed' && $task->deadlineDate < $today); ?>
          <tr>
            <td><?= (int) $task->idTask ?></td>
            <td><strong><?= e($task->nameTask) ?></strong></td>
            <td><?= e($task->descriptionTask ?? '—') ?></td>
            <td><?= e($task->createdDate) ?></td>
            <td class="<?= $isOverdue ? 'overdue-date' : '' ?>">
              <?= e($task->deadlineDate) ?>
              <?= $isOverdue ? ' (Overdue)' : '' ?>
            </td>
            <td>
              <span class="priority-badge priority-<?= (int) $task->idPriority ?>">
                <?= e($task->labelPriority) ?>
              </span>
            </td>
            <td><?= e($task->labelCategory) ?></td>
            <td>
              <?php if (empty($task->tags)): ?>
                <span style="color: #999;">—</span>
              <?php else: ?>
                <?php foreach ($task->tags as $tag): ?>
                  <span class="tag-pill"><?= e($tag->labelTag) ?></span>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
            <td>
              <form method="post" action="table.php" class="status-group">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="idTask" value="<?= (int) $task->idTask ?>">
                <?php foreach ($statuses as $s): ?>
                  <?php $isCurrent = ($s->idStatus === $task->idStatus); ?>
                  <button
                    type="submit"
                    name="idStatus"
                    value="<?= (int) $s->idStatus ?>"
                    class="status-btn <?= $isCurrent ? 'status-active' : '' ?>"
                    <?= $isCurrent ? 'disabled' : '' ?>
                  >
                    <?= e($s->labelStatus) ?>
                  </button>
                <?php endforeach; ?>
              </form>
            </td>
            <td>
              <div class="row-actions">
                <a href="index.php?edit=<?= (int) $task->idTask ?>" class="btn btn-sm">Edit</a>
                <form method="post" action="table.php" onsubmit="return confirm('Delete task #<?= (int) $task->idTask ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="action" value="delete_task">
                  <input type="hidden" name="idTask" value="<?= (int) $task->idTask ?>">
                  <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
