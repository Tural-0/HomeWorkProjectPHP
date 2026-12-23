<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$dbError = null;
$priorities = [];
$categories = [];
$statuses = [];

$filters = [
    'dateFrom' => isset($_GET['dateFrom']) && isValidDate((string) $_GET['dateFrom']) ? (string) $_GET['dateFrom'] : '',
    'dateTo'   => isset($_GET['dateTo']) && isValidDate((string) $_GET['dateTo']) ? (string) $_GET['dateTo'] : '',
    'category' => (int) ($_GET['category'] ?? 0),
    'priority' => (int) ($_GET['priority'] ?? 0),
    'status'   => (int) ($_GET['status'] ?? 0),
];

$stats = [
    'summary'    => ['total' => 0, 'completed' => 0, 'overdue' => 0, 'upcoming' => 0, 'completionRate' => 0],
    'byStatus'   => [],
    'byPriority' => [],
    'byCategory' => [],
    'byTag'      => [],
    'monthly'    => [],
];

try {
    $pdo = Database::getConnection();
    $priorities = Priority::getAll($pdo);
    $categories = Category::getAll($pdo);
    $statuses   = Status::getAll($pdo);
    $stats      = Task::getStatistics($pdo, $filters);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'Task Analytics & Reports';
$activePage = 'analytics';
require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <?= e($dbError) ?>
  </div>
<?php endif; ?>

<section class="filter-panel" aria-label="Filter analytics">
  <form method="get" action="analytics.php">
    <div class="filter-bar">
      <div class="field">
        <label for="dateFrom">Created From</label>
        <input type="date" id="dateFrom" name="dateFrom" value="<?= e($filters['dateFrom']) ?>">
      </div>

      <div class="field">
        <label for="dateTo">Created To</label>
        <input type="date" id="dateTo" name="dateTo" value="<?= e($filters['dateTo']) ?>">
      </div>

      <div class="field">
        <label for="category">Category</label>
        <select id="category" name="category">
          <option value="0">All Categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c->idCategory ?>" <?= $filters['category'] === $c->idCategory ? 'selected' : '' ?>>
              <?= e($c->labelCategory) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
          <option value="0">All Priorities</option>
          <?php foreach ($priorities as $p): ?>
            <option value="<?= (int) $p->idPriority ?>" <?= $filters['priority'] === $p->idPriority ? 'selected' : '' ?>>
              <?= e($p->labelPriority) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="0">All Statuses</option>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= (int) $s->idStatus ?>" <?= $filters['status'] === $s->idStatus ? 'selected' : '' ?>>
              <?= e($s->labelStatus) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="filter-actions">
      <button type="submit" class="btn btn-sm">Update Reports</button>
      <a href="analytics.php" class="btn btn-sm btn-secondary">Reset</a>
    </div>
  </form>
</section>

<section class="kpi-grid" aria-label="Key performance indicators">
  <div class="kpi-card">
    <div class="kpi-label">Filtered Tasks</div>
    <div class="kpi-value"><?= (int) $stats['summary']['total'] ?></div>
  </div>
  <div class="kpi-card kpi-success">
    <div class="kpi-label">Completion Rate</div>
    <div class="kpi-value"><?= e((string) $stats['summary']['completionRate']) ?>%</div>
  </div>
  <div class="kpi-card kpi-danger">
    <div class="kpi-label">Overdue Tasks</div>
    <div class="kpi-value"><?= (int) $stats['summary']['overdue'] ?></div>
  </div>
  <div class="kpi-card kpi-warning">
    <div class="kpi-label">Upcoming (7 Days)</div>
    <div class="kpi-value"><?= (int) $stats['summary']['upcoming'] ?></div>
  </div>
</section>

<section class="charts-grid" aria-label="Statistical charts">
  <article class="chart-card">
    <h3>Tasks by Status</h3>
    <div class="chart-box">
      <canvas id="statusChart"></canvas>
    </div>
  </article>

  <article class="chart-card">
    <h3>Tasks by Priority</h3>
    <div class="chart-box">
      <canvas id="priorityChart"></canvas>
    </div>
  </article>

  <article class="chart-card">
    <h3>Tasks by Category</h3>
    <div class="chart-box">
      <canvas id="categoryChart"></canvas>
    </div>
  </article>

  <article class="chart-card">
    <h3>Tasks by Tag (Many-to-Many)</h3>
    <div class="chart-box">
      <canvas id="tagChart"></canvas>
    </div>
  </article>

  <article class="chart-card" style="grid-column: 1 / -1;">
    <h3>Monthly Productivity (Created vs Completed)</h3>
    <div class="chart-box">
      <canvas id="monthlyChart"></canvas>
    </div>
  </article>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
  const statusData   = <?= json_encode($stats['byStatus'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const priorityData = <?= json_encode($stats['byPriority'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const categoryData = <?= json_encode($stats['byCategory'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const tagData      = <?= json_encode($stats['byTag'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const monthlyData  = <?= json_encode($stats['monthly'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

  const palette = ['#4a90e2', '#f39c12', '#9b59b6', '#1abc9c', '#2ecc71', '#e74c3c'];

  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
      labels: statusData.map(r => r.label),
      datasets: [{
        data: statusData.map(r => Number(r.count)),
        backgroundColor: palette
      }]
    },
    options: { responsive: true, maintainAspectRatio: false }
  });

  new Chart(document.getElementById('priorityChart'), {
    type: 'bar',
    data: {
      labels: priorityData.map(r => r.label),
      datasets: [{
        label: 'Tasks',
        data: priorityData.map(r => Number(r.count)),
        backgroundColor: ['#95a5a6', '#5dade2', '#f5b041', '#e67e22', '#e74c3c']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
      labels: categoryData.map(r => r.label),
      datasets: [{
        label: 'Tasks',
        data: categoryData.map(r => Number(r.count)),
        backgroundColor: '#4a90e2'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('tagChart'), {
    type: 'bar',
    data: {
      labels: tagData.map(r => r.label),
      datasets: [{
        label: 'Tagged Tasks',
        data: tagData.map(r => Number(r.count)),
        backgroundColor: '#1abc9c'
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
      labels: monthlyData.map(r => r.month),
      datasets: [
        {
          label: 'Created Tasks',
          data: monthlyData.map(r => Number(r.created_count)),
          borderColor: '#4a90e2',
          backgroundColor: 'rgba(74, 144, 226, 0.15)',
          fill: true,
          tension: 0.3
        },
        {
          label: 'Completed Tasks',
          data: monthlyData.map(r => Number(r.completed_count)),
          borderColor: '#2ecc71',
          backgroundColor: 'rgba(46, 204, 113, 0.15)',
          fill: true,
          tension: 0.3
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
