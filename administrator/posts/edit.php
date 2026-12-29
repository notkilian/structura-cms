<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', 'Ungültige Beitrags-ID.');
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', 'Der Beitrag wurde nicht gefunden.');
    redirect('administrator/posts/');
}

$input = [
    'title' => (string) $post['title'],
    'slug' => (string) $post['slug'],
    'content' => (string) $post['content'],
    'published' => (int) $post['published'] === 1 ? '1' : '0',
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
    ];

    $result = post_validate_input($input, $id);

    if ($result['errors'] === []) {
        try {
            post_update($id, $result['data']);
            flash('success', 'Änderungen an „' . $result['data']['title'] . '“ wurden gespeichert.');
            redirect('administrator/posts/edit.php?id=' . $id);
        } catch (PDOException $exception) {
            if (!is_unique_violation($exception)) {
                throw $exception;
            }
            $message = 'Der Slug „' . $result['data']['slug'] . '“ wird bereits von einem anderen Beitrag verwendet. Bitte einen anderen Slug wählen.';
            $result['errors'][] = $message;
            $result['fieldErrors']['slug'] = $message;
        }
    }

    $errors = $result['errors'];
    $fieldErrors = $result['fieldErrors'];
    http_response_code(422);
}

$formAction = url('administrator/posts/edit.php?id=' . $id);

$pageTitle = 'Beitrag bearbeiten';
$topbarTitle = 'Beiträge / Beitrag bearbeiten';
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Beitrag bearbeiten</h1>
        <p class="page-lead">„<?= e($post['title']) ?>“</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>">Zur Übersicht</a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/post_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
