<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('administrator/posts/');
}

verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', 'Ungültige Beitrags-ID.');
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', 'Der Beitrag wurde nicht gefunden.');
    redirect('administrator/posts/');
}

$publish = (int) $post['published'] !== 1;
post_set_published($id, $publish);

if ($publish) {
    flash('success', 'Beitrag „' . $post['title'] . '“ wurde veröffentlicht.');
} else {
    flash('success', 'Beitrag „' . $post['title'] . '“ wurde auf Entwurf gesetzt.');
}

$search = post_string('q');
if (mb_strlen($search, 'UTF-8') > 200) {
    $search = mb_substr($search, 0, 200, 'UTF-8');
}
$status = post_string('status');
if (!in_array($status, ['published', 'draft'], true)) {
    $status = '';
}

$params = array_filter(['q' => trim($search), 'status' => $status], static fn (string $value): bool => $value !== '');
$target = 'administrator/posts/' . ($params !== [] ? '?' . http_build_query($params) : '');
redirect($target);
