<?php
declare(strict_types=1);

require dirname(__DIR__) . '/_init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('administrator/posts/');
}

verify_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    flash('error', t('flash.invalid_post_id'));
    redirect('administrator/posts/');
}

$post = post_find($id);
if ($post === null) {
    flash('error', t('flash.post_not_found'));
    redirect('administrator/posts/');
}

$publish = (int) $post['published'] !== 1;
post_set_published($id, $publish);

$quotedTitle = quote_text((string) $post['title']);
if ($publish) {
    flash('success', t('flash.post_published', ['title' => $quotedTitle]));
} else {
    flash('success', t('flash.post_unpublished', ['title' => $quotedTitle]));
}

$search = post_string('q');
if (mb_strlen($search, 'UTF-8') > 200) {
    $search = mb_substr($search, 0, 200, 'UTF-8');
}
$status = post_string('status');
if (!in_array($status, ['published', 'draft'], true)) {
    $status = '';
}
$category = filter_var($_POST['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($category === false || $category === null) {
    $category = '';
} else {
    $category = (string) $category;
}

$params = array_filter(['q' => trim($search), 'status' => $status, 'category' => $category], static fn (string $value): bool => $value !== '');
$target = 'administrator/posts/' . ($params !== [] ? '?' . http_build_query($params) : '');
redirect($target);
