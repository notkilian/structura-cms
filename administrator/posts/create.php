<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

$input = ['title' => '', 'slug' => '', 'content' => '', 'published' => '0'];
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

    $result = post_validate_input($input, null);

    if ($result['errors'] === []) {
        try {
            $newId = post_create($result['data']);
            $title = $result['data']['title'];
            if ((int) $result['data']['published'] === 1) {
                flash('success', 'Beitrag „' . $title . '“ wurde erstellt und veröffentlicht.');
            } else {
                flash('success', 'Beitrag „' . $title . '“ wurde als Entwurf erstellt.');
            }
            redirect('administrator/posts/edit.php?id=' . $newId);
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

$post = null;
$formAction = url('administrator/posts/create.php');

$pageTitle = 'Neuer Beitrag';
$topbarTitle = 'Beiträge / Neuer Beitrag';
$activeNav = 'posts';
require STRUCTURA_INCLUDES . '/admin_header.php';
?>
<div class="page-head">
    <div class="page-head-text">
        <h1>Neuer Beitrag</h1>
        <p class="page-lead">Titel, Inhalt und Veröffentlichungsstatus festlegen.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('administrator/posts/')) ?>">Zur Übersicht</a>
    </div>
</div>
<?php require STRUCTURA_INCLUDES . '/post_form.php'; ?>
<?php require STRUCTURA_INCLUDES . '/admin_footer.php'; ?>
