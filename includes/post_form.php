<?php
/**
 * Reusable Post Form Partial (used by post_create.php and post_edit.php)
 *
 * Expected variables:
 * - string $formAction
 * - string $submitLabel
 * - string $titleValue
 * - string $contentValue
 * - array<int, string> $errors
 */

declare(strict_types=1);
?>
<section class="form-card form-card-wide">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <ul class="error-list">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= e($formAction) ?>" method="post" class="stack-form" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="post-title" class="form-label">
                Post Title <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
                type="text"
                id="post-title"
                name="title"
                class="form-control"
                maxlength="150"
                required
                value="<?= e($titleValue) ?>"
                placeholder="Enter a clear, descriptive title (max 150 characters)"
                data-char-count="title-counter"
            >
            <div class="field-hint">
                <span>Maximum 150 characters.</span>
                <span id="title-counter" class="char-counter"><?= strlen($titleValue) ?> / 150</span>
            </div>
        </div>

        <div class="form-group">
            <label for="post-content" class="form-label">
                Post Content <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <textarea
                id="post-content"
                name="content"
                class="form-control form-textarea"
                rows="10"
                minlength="20"
                required
                placeholder="Write your article in plain text (at least 20 characters)..."
                data-char-count="content-counter"
            ><?= e($contentValue) ?></textarea>
            <div class="field-hint">
                <span>Plain text only; HTML tags are escaped automatically. Minimum 20 characters.</span>
                <span id="content-counter" class="char-counter"><?= strlen($contentValue) ?> chars</span>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= e($submitLabel) ?></button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</section>
