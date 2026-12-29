<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

if (!categories_ensure_schema()) {
    flash('error', t('categories.error_schema'));
    redirect('administrator/categories/');
}

$input = ['name' => '', 'slug' => ''];
$errors = [];
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'name' => post_string('name'),
        'slug' => post_string('slug'),
    ];

    $result = category_validate_input($input, null);

    if ($result['errors'] === []) {
        try {
            category_create($result['data']);
            flash('success', t('flash.category_created', ['name' => quote_text($result['data']['name'])]));
            redirect('administrator/categories/');
        } catch (PDOException $exception) {
            if (!is_unique_violation($exception)) {
                throw $exception;
            }
            if (str_contains($exception->getMessage(), 'uq_categories_name')) {
                $message = t('categories.error_name_taken');
                $result['fieldErrors']['name'] = $message;
            } else {
                $message = t('categories.error_slug_taken_choose', ['slug' => $result['data']['slug']]);
                $result['fieldErrors']['slug'] = $message;
            }
            $result['errors'][] = $message;
        } catch (RuntimeException $exception) {
            $result['errors'][] = $exception->getMessage();
        }
    }

    $errors = $result['errors'];
    $fieldErrors = $result['fieldErrors'];
    http_response_code(422);
}

$category = null;
$formAction = url('administrator/categories/create.php');

$pageTitle = t('categories.create_title');
$topbarTitle = t('categories.create_title');
$activeNav = 'categories';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('categories.create_title')) ?></h1>
        <p class="page-lead"><?= e(t('categories.create_lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('categories.back_overview')) ?></a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/category_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
