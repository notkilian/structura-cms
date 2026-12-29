<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_post_id'));
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', t('flash.post_not_found'));
    redirect('administrator/posts/');
}

$categories = categories_all();
$input = [
    'title' => (string) $post['title'],
    'slug' => (string) $post['slug'],
    'content' => (string) $post['content'],
    'published' => (int) $post['published'] === 1 ? '1' : '0',
    'category_id' => $post['category_id'] !== null ? (string) (int) $post['category_id'] : '',
];
$errors = [];
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $input = [
        'title' => post_string('title'),
        'slug' => post_string('slug'),
        'content' => post_string('content'),
        'published' => post_string('published', '0'),
        'category_id' => post_string('category_id'),
    ];

    $result = post_validate_input($input, $id);

    if ($result['errors'] === []) {
        try {
            post_update($id, $result['data']);
            flash('success', t('flash.post_updated', ['title' => quote_text($result['data']['title'])]));
            redirect('administrator/posts/edit.php?id=' . $id);
        } catch (PDOException $exception) {
            if (!is_unique_violation($exception)) {
                throw $exception;
            }
            $message = t('validation.slug_taken_choose', ['slug' => $result['data']['slug']]);
            $result['errors'][] = $message;
            $result['fieldErrors']['slug'] = $message;
        }
    }

    $errors = $result['errors'];
    $fieldErrors = $result['fieldErrors'];
    http_response_code(422);
}

$formAction = url('administrator/posts/edit.php?id=' . $id);

$pageTitle = t('posts.edit_title');
$topbarTitle = t('posts.topbar_edit');
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1><?= e(t('posts.edit_title')) ?></h1>
        <p class="page-lead"><?= e(quote_text((string) $post['title'])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>"><?= e(t('posts.back_overview')) ?></a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/post_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
