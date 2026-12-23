<?php
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Category.php';
require_once __DIR__ . '/classes/Priority.php';
require_once __DIR__ . '/classes/Status.php';
require_once __DIR__ . '/classes/Tag.php';
require_once __DIR__ . '/classes/Task.php';
require_once __DIR__ . '/includes/helpers.php';

$errors = [];
$priorities = [];
$categories = [];
$statuses = [];
$allTags = [];
$dbError = null;

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$isEdit = $editId > 0;

$formData = [
    'nameTask'        => '',
    'descriptionTask' => '',
    'createdDate'     => date('Y-m-d'),
    'deadlineDate'    => date('Y-m-d'),
    'idPriority'      => 0,
    'idCategory'      => 0,
    'idStatus'        => 0,
];
$selectedTagIds = [];

try {
    $pdo = Database::getConnection();

    $priorities = Priority::getAll($pdo);
    $categories = Category::getAll($pdo);
    $statuses   = Status::getAll($pdo);
    $allTags    = Tag::getAll($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Invalid session token. Please refresh and try again.';
        } else {
            $postedEditId = (int) ($_POST['idTask'] ?? 0);
            $isEdit = $postedEditId > 0;
            $editId = $postedEditId;

            // Optional inline new tag creation
            $newTagLabel = trim((string) ($_POST['newTag'] ?? ''));
            $validation = validateTaskInput($_POST, $pdo);
            $errors = $validation['errors'];
            $formData = $validation['data'];
            $selectedTagIds = $validation['tagIds'];

            if (empty($errors)) {
                if ($newTagLabel !== '') {
                    if (mb_strlen($newTagLabel) > 50) {
                        $errors[] = 'New tag name must not exceed 50 characters.';
                    } else {
                        $createdTagId = Tag::create($pdo, $newTagLabel);
                        $selectedTagIds[] = $createdTagId;
                        $selectedTagIds = array_values(array_unique($selectedTagIds));
                    }
                }
            }

            if (empty($errors)) {
                $task = new Task($formData);
                if ($isEdit) {
                    $task->idTask = $editId;
                    Task::update($pdo, $task, $selectedTagIds);
                    setFlash('success', 'Task updated successfully.');
                } else {
                    Task::create($pdo, $task, $selectedTagIds);
                    setFlash('success', 'Task created successfully.');
                }
                header('Location: table.php');
                exit;
            }
        }
    } elseif ($isEdit) {
        $existingTask = Task::findById($pdo, $editId);
        if ($existingTask === null) {
            setFlash('error', 'Requested task was not found.');
            header('Location: table.php');
            exit;
        }

        $formData = [
            'nameTask'        => $existingTask->nameTask,
            'descriptionTask' => $existingTask->descriptionTask ?? '',
            'createdDate'     => $existingTask->createdDate,
            'deadlineDate'    => $existingTask->deadlineDate,
            'idPriority'      => $existingTask->idPriority,
            'idCategory'      => $existingTask->idCategory,
            'idStatus'        => $existingTask->idStatus,
        ];
        $selectedTagIds = array_map(static fn(Tag $t) => $t->idTag, $existingTask->tags);
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = $isEdit ? 'Edit Task' : 'To-Do List - Add Task';
$activePage = 'form';
require __DIR__ . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
  <div class="alert alert-error" role="alert">
    <?= e($dbError) ?>
  </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error" role="alert">
    <strong>Please fix the following errors:</strong>
    <ul>
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<section class="form-container">
  <form class="task-form" method="post" action="index.php<?= $isEdit ? '?edit=' . (int) $editId : '' ?>" novalidate>
    <h2><?= $isEdit ? 'Edit Task #' . (int) $editId : 'Create New Task' ?></h2>

    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <?php if ($isEdit): ?>
      <input type="hidden" name="idTask" value="<?= (int) $editId ?>">
    <?php endif; ?>

    <div class="field">
      <label for="nameTask">Task Name <span class="required-mark">*</span></label>
      <input
        type="text"
        id="nameTask"
        name="nameTask"
        maxlength="100"
        placeholder="Enter task name"
        value="<?= e($formData['nameTask']) ?>"
        required
      >
    </div>

    <div class="field">
      <label for="descriptionTask">Task Description (Optional)</label>
      <textarea
        id="descriptionTask"
        name="descriptionTask"
        maxlength="255"
        placeholder="Enter task description"
      ><?= e($formData['descriptionTask']) ?></textarea>
    </div>

    <div class="form-row-2">
      <div class="field">
        <label for="createdDate">Created Date <span class="required-mark">*</span></label>
        <input
          type="date"
          id="createdDate"
          name="createdDate"
          value="<?= e($formData['createdDate']) ?>"
          required
        >
      </div>

      <div class="field">
        <label for="deadlineDate">Deadline Date <span class="required-mark">*</span></label>
        <input
          type="date"
          id="deadlineDate"
          name="deadlineDate"
          value="<?= e($formData['deadlineDate']) ?>"
          required
        >
      </div>
    </div>

    <div class="field">
      <label for="idPriority">Priority <span class="required-mark">*</span></label>
      <select id="idPriority" name="idPriority" required>
        <option value="">-- Select Priority --</option>
        <?php foreach ($priorities as $priority): ?>
          <option
            value="<?= (int) $priority->idPriority ?>"
            <?= (int) $formData['idPriority'] === $priority->idPriority ? 'selected' : '' ?>
          >
            <?= e($priority->labelPriority) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="idCategory">Category <span class="required-mark">*</span></label>
      <select id="idCategory" name="idCategory" required>
        <option value="">-- Select Category --</option>
        <?php foreach ($categories as $category): ?>
          <option
            value="<?= (int) $category->idCategory ?>"
            <?= (int) $formData['idCategory'] === $category->idCategory ? 'selected' : '' ?>
          >
            <?= e($category->labelCategory) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="idStatus">Status <span class="required-mark">*</span></label>
      <select id="idStatus" name="idStatus" required>
        <option value="">-- Select Status --</option>
        <?php foreach ($statuses as $status): ?>
          <option
            value="<?= (int) $status->idStatus ?>"
            <?= (int) $formData['idStatus'] === $status->idStatus ? 'selected' : '' ?>
          >
            <?= e($status->labelStatus) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label>Tags (Many-to-Many)</label>
      <div class="tag-checkbox-group">
        <?php foreach ($allTags as $tag): ?>
          <label class="tag-option">
            <input
              type="checkbox"
              name="tags[]"
              value="<?= (int) $tag->idTag ?>"
              <?= in_array($tag->idTag, $selectedTagIds, true) ? 'checked' : '' ?>
            >
            <span><?= e($tag->labelTag) ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="new-tag-row">
        <input
          type="text"
          id="newTag"
          name="newTag"
          maxlength="50"
          placeholder="Or add a new tag (e.g. Exam)"
          aria-label="New tag name"
        >
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn"><?= $isEdit ? 'Save Changes' : 'Add Task' ?></button>
      <?php if ($isEdit): ?>
        <a href="table.php" class="btn btn-secondary">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
