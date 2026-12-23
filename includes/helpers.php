<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape output for HTML to prevent Cross-Site Scripting (XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate or return the current session CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash message in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Validate YYYY-MM-DD date string.
 */
function isValidDate(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Validate and sanitize task form input.
 *
 * @return array{errors: string[], data: array, tagIds: int[]}
 */
function validateTaskInput(array $post, PDO $pdo): array
{
    $errors = [];

    $nameTask        = trim((string) ($post['nameTask'] ?? ''));
    $descriptionTask = trim((string) ($post['descriptionTask'] ?? ''));
    $createdDate     = trim((string) ($post['createdDate'] ?? ''));
    $deadlineDate    = trim((string) ($post['deadlineDate'] ?? ''));
    $idPriority      = (int) ($post['idPriority'] ?? 0);
    $idCategory      = (int) ($post['idCategory'] ?? 0);
    $idStatus        = (int) ($post['idStatus'] ?? 0);

    if ($nameTask === '') {
        $errors[] = 'Task name is required.';
    } elseif (mb_strlen($nameTask) > 100) {
        $errors[] = 'Task name must not exceed 100 characters.';
    }

    if (mb_strlen($descriptionTask) > 255) {
        $errors[] = 'Task description must not exceed 255 characters.';
    }

    if (!isValidDate($createdDate)) {
        $errors[] = 'A valid Created Date is required.';
    }

    if (!isValidDate($deadlineDate)) {
        $errors[] = 'A valid Deadline Date is required.';
    }

    if (isValidDate($createdDate) && isValidDate($deadlineDate) && $deadlineDate < $createdDate) {
        $errors[] = 'Deadline Date cannot be earlier than Created Date.';
    }

    if ($idPriority <= 0 || Priority::findById($pdo, $idPriority) === null) {
        $errors[] = 'Please select a valid Priority.';
    }

    if ($idCategory <= 0 || Category::findById($pdo, $idCategory) === null) {
        $errors[] = 'Please select a valid Category.';
    }

    if ($idStatus <= 0 || Status::findById($pdo, $idStatus) === null) {
        $errors[] = 'Please select a valid Status.';
    }

    $tagIds = [];
    if (!empty($post['tags']) && is_array($post['tags'])) {
        foreach ($post['tags'] as $rawTagId) {
            $tid = (int) $rawTagId;
            if ($tid > 0 && Tag::findById($pdo, $tid) !== null) {
                $tagIds[] = $tid;
            }
        }
    }

    return [
        'errors' => $errors,
        'data'   => [
            'nameTask'        => $nameTask,
            'descriptionTask' => $descriptionTask,
            'createdDate'     => $createdDate,
            'deadlineDate'    => $deadlineDate,
            'idPriority'      => $idPriority,
            'idCategory'      => $idCategory,
            'idStatus'        => $idStatus,
        ],
        'tagIds' => array_values(array_unique($tagIds)),
    ];
}
