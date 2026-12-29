<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

if (!categories_ensure_schema()) {
    flash('error', t('categories.error_schema'));
    redirect('administrator/categories/');
}

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_category_id'));
    redirect('administrator/categories/');
}

$category = category_find($id);
if ($category === null) {
    flash('error', t('flash.category_not_found'));
    redirect('administrator/categories/');
}

$input = [
    'name' => (string) $category['name'],
    'slug' => (string) $category['slug'],
];
$errors = [];
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'name' => post_string('name'),
        'slug' => post_string('slug'),
    ];

    $result = category_validate_input($input, $id);

    if ($result['errors'] === []) {
        try {
            category_update($id, $result['data']);
            flash('success', t('flash.category_updated', ['name' => quote_text($result['data']['name'])]));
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

$formAction = url('administrator/categories/edit.php?id=' . (int) $id);

$pageTitle = t('categories.edit_title');
$topbarTitle = t('categories.edit_title');
$activeNav = 'categories';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('categories.edit_title')) ?></h1>
        <p class="page-lead"><?= e(quote_text((string) $category['name'])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/categories/')) ?>"><?= e(t('categories.back_overview')) ?></a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/category_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
