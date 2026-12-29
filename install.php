<?php
declare(strict_types=1);

/**
 * Structura CMS – Installationsassistent
 *
 * Führt in vier Schritten durch die Einrichtung:
 * 1. Systemprüfung, 2. Datenbankverbindung, 3. Administrator und Website,
 * 4. Zusammenfassung und Abschluss.
 *
 * Nach erfolgreicher Installation sperrt sich der Assistent selbst:
 * Sobald includes/config.php existiert, ist er nicht mehr ausführbar.
 * Die Sprache lässt sich auf jeder Seite oben rechts umstellen; die gewählte
 * Sprache wird als Website-Sprache in der Datenbank gespeichert.
 */

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/schema.php';
structura_session_start();
send_security_headers(false, true);

/**
 * Namen der Installationsschritte in der aktuellen Sprache.
 *
 * @return array<string, string>
 */
function install_steps(): array
{
    return [
        '1' => t('install.step_1'),
        '2' => t('install.step_2'),
        '3' => t('install.step_3'),
        '4' => t('install.step_4'),
    ];
}

// ---------------------------------------------------------------------------
// Hilfsfunktionen des Installationsassistenten
// ---------------------------------------------------------------------------

function install_base(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/install.php'));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return ($dir === '.' || $dir === '') ? '' : $dir;
}

function install_link(string $path = ''): string
{
    $path = ltrim($path, '/');
    return $path === '' ? install_base() . '/' : install_base() . '/' . $path;
}

/**
 * @return list<array{label: string, ok: bool, detail: string}>
 */
function install_requirements(): array
{
    $includesDir = __DIR__ . '/includes';
    $pdo = extension_loaded('pdo_mysql');
    $mb = extension_loaded('mbstring');
    $writable = is_dir($includesDir) && is_writable($includesDir);

    return [
        [
            'label' => t('install.req_php'),
            'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'detail' => t('install.req_php_detail', ['version' => PHP_VERSION]),
        ],
        [
            'label' => t('install.req_pdo'),
            'ok' => $pdo,
            'detail' => $pdo ? t('install.req_pdo_ok') : t('install.req_pdo_missing'),
        ],
        [
            'label' => t('install.req_mb'),
            'ok' => $mb,
            'detail' => $mb ? t('install.req_mb_ok') : t('install.req_mb_missing'),
        ],
        [
            'label' => t('install.req_writable'),
            'ok' => $writable,
            'detail' => $writable ? t('install.req_writable_ok') : t('install.req_writable_missing'),
        ],
    ];
}

/**
 * @param array{host: string, port: int, name: string, user: string, pass: string} $db
 */
function install_connect(array $db): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'],
        $db['port'],
        $db['name']
    );

    return new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function install_db_error(PDOException $exception): string
{
    $driverCode = (int) ($exception->errorInfo[1] ?? 0);

    return match ($driverCode) {
        1045 => t('install.db_error_1045'),
        1049 => t('install.db_error_1049'),
        2002, 2005 => t('install.db_error_2002'),
        2006, 2013 => t('install.db_error_2006'),
        default => t('install.db_error_default', ['message' => $exception->getMessage()]),
    };
}

/**
 * @param array<string, mixed> $config
 */
function install_config_content(array $config): string
{
    return "<?php\n"
        . "declare(strict_types=1);\n\n"
        . "/**\n"
        . " * Structura CMS – Konfiguration\n"
        . " *\n"
        . " * Diese Datei wird vom Installationsassistenten erzeugt.\n"
        . " * Sie enthält Zugangsdaten und muss vor öffentlichem Zugriff geschützt bleiben.\n"
        . " */\n\n"
        . 'return ' . var_export($config, true) . ";\n";
}

/**
 * @param array<string, mixed> $config
 */
function install_write_config(array $config): void
{
    $file = STRUCTURA_CONFIG_FILE;
    $dir = dirname($file);

    if (!is_writable($dir)) {
        throw new RuntimeException(t('install.err_dir_writable'));
    }

    $tempFile = $file . '.tmp-' . bin2hex(random_bytes(4));
    $written = @file_put_contents($tempFile, install_config_content($config), LOCK_EX);
    if ($written === false) {
        throw new RuntimeException(t('install.err_config_write'));
    }

    @chmod($tempFile, 0640);
    if (!@rename($tempFile, $file)) {
        @unlink($tempFile);
        throw new RuntimeException(t('install.err_config_save'));
    }

    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }
}

function install_step_bar(?string $current): void
{
    $steps = install_steps();
    if ($current === null || !isset($steps[$current])) {
        return;
    }

    $keys = array_map('strval', array_keys($steps));
    $currentIndex = array_search($current, $keys, true);
    if ($currentIndex === false) {
        return;
    }

    echo '<ol class="setup-steps" aria-label="' . e(t('install.steps_aria')) . '">';
    $position = 0;
    foreach ($steps as $key => $label) {
        $state = $position < $currentIndex ? 'done' : ($position === $currentIndex ? 'current' : 'upcoming');
        echo '<li class="setup-step is-' . $state . '"' . ($state === 'current' ? ' aria-current="step"' : '') . '>';
        echo '<span class="setup-step-num">' . ($state === 'done' ? svg_icon('check-circle', 16) : e((string) $key)) . '</span>';
        echo '<span class="setup-step-label">' . e($label) . '</span>';
        echo '</li>';
        $position++;
    }
    echo '</ol>';
}

function install_page_start(string $title, ?string $currentStep): void
{
    $cssHref = install_link('administrator/assets/css/admin.css');
    ?><!doctype html>
<html lang="<?= e(language_html_code()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> – Structura <?= e(t('install.topbar_label')) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= e(install_link('public/assets/images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e($cssHref) ?>">
</head>
<body class="setup-body">
<header class="setup-topbar">
    <div class="setup-topbar-inner">
        <div class="brand brand--light">
            <?= brand_mark(28) ?>
            <span class="brand-text">
                <span class="brand-name">Structura</span>
                <span class="brand-tag">CMS</span>
            </span>
        </div>
        <div class="setup-topbar-right">
            <span class="setup-topbar-label"><?= e(t('install.topbar_label')) ?></span>
            <?= language_switcher('lang-switch--setup') ?>
        </div>
    </div>
</header>
<main class="setup-wrap">
    <div class="setup-head">
        <h1 class="setup-title"><?= e($title) ?></h1>
    </div>
    <?php install_step_bar($currentStep); ?>
    <div class="panel setup-card">
        <div class="panel-body">
<?php
}

function install_page_end(): void
{
    ?>
        </div>
    </div>
    <p class="setup-footer"><?= e(t('install.footer', ['version' => STRUCTURA_VERSION])) ?></p>
</main>
</body>
</html>
<?php
}

/**
 * @param list<string> $errors
 */
function install_error_box(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div class="alert alert-error" role="alert">
        <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
        <div class="alert-body">
            <p class="alert-title"><?= e(t('install.review')) ?></p>
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
}

function install_render_locked(): never
{
    http_response_code(403);
    install_page_start(t('install.locked_title'), null);
    ?>
    <div class="setup-result">
        <span class="setup-result-icon setup-result-icon--neutral"><?= svg_icon('lock', 28) ?></span>
        <h2 class="setup-result-title"><?= e(t('install.locked_heading')) ?></h2>
        <p class="setup-result-text"><?= e(t('install.locked_text_a')) ?><code>includes/config.php</code><?= e(t('install.locked_text_b')) ?></p>
    </div>
    <div class="setup-actions">
        <a class="btn btn-primary" href="<?= e(install_link('administrator/')) ?>"><?= e(t('install.goto_admin')) ?></a>
        <a class="btn btn-secondary" href="<?= e(install_link('')) ?>"><?= e(t('install.goto_site')) ?></a>
    </div>
    <div class="alert alert-info setup-note">
        <span class="alert-icon"><?= svg_icon('info', 18) ?></span>
        <p class="alert-text"><?= e(t('install.locked_note_a')) ?><code>includes/config.php</code><?= e(t('install.locked_note_b')) ?></p>
    </div>
    <?php
    install_page_end();
    exit;
}

/**
 * @param array{base_path: string, site_title: string, admin_username: string, db_name: string, language: string} $summary
 */
function install_render_success(array $summary): never
{
    $base = (string) $summary['base_path'];
    $siteUrl = $base . '/';
    $adminUrl = $base . '/administrator/';

    install_page_start(t('install.done_title'), null);
    ?>
    <div class="setup-result">
        <span class="setup-result-icon setup-result-icon--success"><?= svg_icon('check-circle', 28) ?></span>
        <h2 class="setup-result-title"><?= e(t('install.done_heading')) ?></h2>
        <p class="setup-result-text"><?= e(t('install.done_text')) ?></p>
    </div>

    <dl class="detail-list setup-summary">
        <div><dt><?= e(t('install.sum_site')) ?></dt><dd><?= e($summary['site_title']) ?></dd></div>
        <div><dt><?= e(t('install.sum_db')) ?></dt><dd><?= e($summary['db_name']) ?></dd></div>
        <div><dt><?= e(t('install.sum_admin')) ?></dt><dd><?= e($summary['admin_username']) ?></dd></div>
        <div><dt><?= e(t('install.sum_language')) ?></dt><dd><?= e(language_name((string) ($summary['language'] ?? ''))) ?></dd></div>
        <div><dt><?= e(t('install.sum_config')) ?></dt><dd>includes/config.php</dd></div>
    </dl>

    <div class="setup-actions">
        <a class="btn btn-primary" href="<?= e($adminUrl) ?>"><?= e(t('install.goto_admin')) ?></a>
        <a class="btn btn-secondary" href="<?= e($siteUrl) ?>"><?= e(t('install.goto_site')) ?></a>
    </div>

    <div class="alert alert-warning setup-note">
        <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
        <div class="alert-body">
            <p class="alert-title"><?= e(t('install.sec_title')) ?></p>
            <ul class="setup-list">
                <li><?= e(t('install.sec_1a')) ?><code>install.php</code><?= e(t('install.sec_1b')) ?><code>includes/config.php</code><?= e(t('install.sec_1c')) ?></li>
                <li><?= e(t('install.sec_2a')) ?><code>includes/config.php</code><?= e(t('install.sec_2b')) ?><code>includes/</code><?= e(t('install.sec_2c')) ?><code>.htaccess</code><?= e(t('install.sec_2d')) ?></li>
            </ul>
        </div>
    </div>
    <?php
    install_page_end();
    exit;
}

// ---------------------------------------------------------------------------
// Gesperrt, wenn bereits installiert
// ---------------------------------------------------------------------------

if (is_file(STRUCTURA_CONFIG_FILE)) {
    $completed = $_SESSION['install_complete'] ?? null;
    unset($_SESSION['install_complete'], $_SESSION['install_draft']);

    if (is_array($completed)) {
        install_render_success($completed);
    }
    install_render_locked();
}

// ---------------------------------------------------------------------------
// Zustand und Verarbeitung
// ---------------------------------------------------------------------------

$steps = install_steps();
$draft = isset($_SESSION['install_draft']) && is_array($_SESSION['install_draft']) ? $_SESSION['install_draft'] : [];
$requirements = install_requirements();
$requirementsOk = !in_array(false, array_column($requirements, 'ok'), true);

$step = is_string($_GET['step'] ?? null) ? $_GET['step'] : '1';
if (!isset($steps[$step])) {
    $step = '1';
}

$errors = [];
$fieldErrors = [];
$form = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $step = post_string('step', '1');
    if (!isset($steps[$step])) {
        $step = '1';
    }

    if (!csrf_valid()) {
        $errors[] = t('install.error_csrf');
    } elseif ($step === '1') {
        if (!$requirementsOk) {
            $errors[] = t('install.error_req_first');
        } else {
            redirect('install.php?step=2');
        }
    } elseif ($step === '2') {
        $form = [
            'host' => trim(post_string('host', 'localhost')),
            'port' => trim(post_string('port', '3306')),
            'name' => trim(post_string('name')),
            'user' => trim(post_string('user')),
        ];
        $password = post_string('password');

        if ($form['host'] === '' || preg_match('/^[A-Za-z0-9][A-Za-z0-9.\-]*$/', $form['host']) !== 1) {
            $fieldErrors['host'] = t('install.error_host');
        }
        if (!ctype_digit($form['port']) || (int) $form['port'] < 1 || (int) $form['port'] > 65535) {
            $fieldErrors['port'] = t('install.error_port');
        }
        if ($form['name'] === '' || preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $form['name']) !== 1) {
            $fieldErrors['name'] = t('install.error_db_name');
        }
        if ($form['user'] === '' || preg_match('/^[A-Za-z0-9_.\-]{1,80}$/', $form['user']) !== 1) {
            $fieldErrors['user'] = t('install.error_db_user');
        }

        if ($fieldErrors !== []) {
            $errors[] = t('install.error_db_general');
        } else {
            $connectionData = [
                'host' => $form['host'],
                'port' => (int) $form['port'],
                'name' => $form['name'],
                'user' => $form['user'],
                'pass' => $password,
            ];
            try {
                install_connect($connectionData);
                $draft['db'] = $connectionData;
                unset($draft['admin'], $draft['site']);
                $_SESSION['install_draft'] = $draft;
                redirect('install.php?step=3');
            } catch (PDOException $exception) {
                $errors[] = install_db_error($exception);
            }
        }
    } elseif ($step === '3') {
        if (empty($draft['db'])) {
            redirect('install.php?step=2');
        }

        $form = [
            'username' => trim(post_string('username', 'admin')),
            'site_title' => trim(post_string('site_title')),
            'site_tagline' => trim(post_string('site_tagline')),
        ];
        $password = post_string('password');
        $passwordConfirm = post_string('password_confirm');

        if (preg_match('/^[A-Za-z0-9._\-]{3,50}$/', $form['username']) !== 1) {
            $fieldErrors['username'] = t('install.error_username');
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            $fieldErrors['password'] = t('install.error_password_short');
        } elseif (strlen($password) > 72) {
            $fieldErrors['password'] = t('install.error_password_long');
        }
        if ($passwordConfirm === '') {
            $fieldErrors['password_confirm'] = t('install.error_password_confirm_required');
        } elseif ($passwordConfirm !== $password) {
            $fieldErrors['password_confirm'] = t('install.error_password_confirm_mismatch');
        }
        if ($form['site_title'] === '') {
            $fieldErrors['site_title'] = t('settings.error_title_required');
        } elseif (mb_strlen($form['site_title'], 'UTF-8') > 120) {
            $fieldErrors['site_title'] = t('settings.error_title_long');
        }
        if (mb_strlen($form['site_tagline'], 'UTF-8') > 250) {
            $fieldErrors['site_tagline'] = t('settings.error_tagline_long');
        }

        $passwordHash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : '';
        unset($password, $passwordConfirm);

        if ($fieldErrors === []) {
            $draft['admin'] = [
                'username' => $form['username'],
                'password_hash' => $passwordHash,
            ];
            $draft['site'] = [
                'site_title' => $form['site_title'],
                'site_tagline' => $form['site_tagline'],
            ];
            $_SESSION['install_draft'] = $draft;
            redirect('install.php?step=4');
        }
        $errors[] = t('install.error_fields');
    } elseif ($step === '4') {
        if (empty($draft['db']) || empty($draft['admin']) || empty($draft['site'])) {
            redirect('install.php?step=1');
        }

        if (!$requirementsOk) {
            $errors[] = t('install.error_req_missing');
        } else {
            try {
                $pdo = install_connect($draft['db']);

                foreach (structura_schema_statements() as $statement) {
                    $pdo->exec($statement);
                }

                $existingUsers = $pdo->query('SELECT id, username, password_hash FROM users')->fetchAll();
                if ($existingUsers === []) {
                    $insert = $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)');
                    $insert->execute([$draft['admin']['username'], $draft['admin']['password_hash'], now()]);
                } else {
                    $sameAdmin = count($existingUsers) === 1
                        && (string) $existingUsers[0]['username'] === (string) $draft['admin']['username']
                        && hash_equals((string) $existingUsers[0]['password_hash'], (string) $draft['admin']['password_hash']);
                    if (!$sameAdmin) {
                        throw new RuntimeException(t('install.err_users_exist'));
                    }
                }

                $installLanguage = current_language();
                $saveSetting = $pdo->prepare(
                    'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?'
                );
                $settingsToSave = [
                    'site_title' => (string) $draft['site']['site_title'],
                    'site_tagline' => (string) $draft['site']['site_tagline'],
                    'site_language' => $installLanguage,
                ];
                foreach ($settingsToSave as $key => $value) {
                    $saveSetting->execute([$key, $value, $value]);
                }

                $basePath = install_base();
                $config = [
                    'installed' => true,
                    'db' => [
                        'host' => (string) $draft['db']['host'],
                        'port' => (int) $draft['db']['port'],
                        'name' => (string) $draft['db']['name'],
                        'user' => (string) $draft['db']['user'],
                        'pass' => (string) $draft['db']['pass'],
                        'charset' => 'utf8mb4',
                    ],
                    'app' => [
                        'base_path' => $basePath,
                        'template' => 'default',
                        'timezone' => 'Europe/Berlin',
                    ],
                ];
                install_write_config($config);

                $_SESSION['install_complete'] = [
                    'base_path' => $basePath,
                    'site_title' => (string) $draft['site']['site_title'],
                    'admin_username' => (string) $draft['admin']['username'],
                    'db_name' => (string) $draft['db']['name'],
                    'language' => $installLanguage,
                ];
                unset($_SESSION['install_draft'], $_SESSION['csrf_token']);
                session_regenerate_id(true);
                redirect('install.php');
            } catch (PDOException $exception) {
                error_log('[Structura Installer] Datenbankfehler: ' . $exception->getMessage());
                $errors[] = install_db_error($exception);
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();
            }
        }
    }
}

// Schritt-Abhängigkeiten prüfen (gilt für GET-Aufrufe und fehlgeschlagene POST-Validierungen)
if (!$requirementsOk) {
    $step = '1';
} elseif ($step === '3' && empty($draft['db'])) {
    $step = '2';
} elseif ($step === '4' && (empty($draft['db']) || empty($draft['admin']) || empty($draft['site']))) {
    $step = empty($draft['db']) ? '2' : '3';
}

ob_start();
switch ($step) {
    case '1':
        ?>
        <p class="setup-lead"><?= e(t('install.lead_1')) ?></p>
        <?php install_error_box($errors); ?>
        <ul class="check-list">
            <?php foreach ($requirements as $requirement): ?>
                <li class="check-item <?= $requirement['ok'] ? 'is-ok' : 'is-fail' ?>">
                    <span class="check-icon"><?= svg_icon($requirement['ok'] ? 'check-circle' : 'alert', 19) ?></span>
                    <span class="check-body">
                        <span class="check-label"><?= e($requirement['label']) ?></span>
                        <span class="check-detail"><?= e($requirement['detail']) ?></span>
                    </span>
                    <span class="badge <?= $requirement['ok'] ? 'badge-published' : 'badge-failed' ?>"><?= e($requirement['ok'] ? t('install.req_ok') : t('install.req_missing')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (!$requirementsOk): ?>
            <div class="alert alert-warning">
                <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                <p class="alert-text"><?= e(t('install.req_warning')) ?></p>
            </div>
        <?php endif; ?>
        <form class="setup-actions" method="post" action="<?= e(install_link('install.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="1">
            <button type="submit" class="btn btn-primary"<?= $requirementsOk ? '' : ' disabled' ?>><?= e(t('install.next_db')) ?></button>
        </form>
        <?php
        break;

    case '2':
        if ($form === [] && !empty($draft['db'])) {
            $form = [
                'host' => (string) $draft['db']['host'],
                'port' => (string) $draft['db']['port'],
                'name' => (string) $draft['db']['name'],
                'user' => (string) $draft['db']['user'],
            ];
        }
        $form += ['host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => ''];
        ?>
        <p class="setup-lead"><?= e(t('install.lead_2')) ?></p>
        <?php install_error_box($errors); ?>
        <form class="setup-form" method="post" action="<?= e(install_link('install.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="2">
            <div class="form-row">
                <div class="form-group form-group--grow">
                    <label for="db-host"><?= e(t('install.db_host')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['host']) ? ' is-invalid' : '' ?>" type="text" id="db-host" name="host"
                           value="<?= e($form['host']) ?>" maxlength="253" required autocomplete="off" spellcheck="false"
                           <?= isset($fieldErrors['host']) ? 'aria-invalid="true" aria-describedby="db-host-error"' : 'aria-describedby="db-host-hint"' ?>>
                    <?php if (isset($fieldErrors['host'])): ?>
                        <p class="form-error" id="db-host-error"><?= e($fieldErrors['host']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="db-host-hint"><?= e(t('install.db_host_hint_1')) ?><code>localhost</code><?= e(t('install.db_host_hint_2')) ?><code>127.0.0.1</code><?= e(t('install.db_host_hint_3')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group form-group--port">
                    <label for="db-port"><?= e(t('install.db_port')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['port']) ? ' is-invalid' : '' ?>" type="text" id="db-port" name="port"
                           value="<?= e($form['port']) ?>" maxlength="5" inputmode="numeric" required autocomplete="off"
                           <?= isset($fieldErrors['port']) ? 'aria-invalid="true" aria-describedby="db-port-error"' : '' ?>>
                    <?php if (isset($fieldErrors['port'])): ?>
                        <p class="form-error" id="db-port-error"><?= e($fieldErrors['port']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label for="db-name"><?= e(t('install.db_name')) ?> <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control<?= isset($fieldErrors['name']) ? ' is-invalid' : '' ?>" type="text" id="db-name" name="name"
                       value="<?= e($form['name']) ?>" maxlength="64" required autocomplete="off" spellcheck="false"
                       <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="db-name-error"' : 'aria-describedby="db-name-hint"' ?>>
                <?php if (isset($fieldErrors['name'])): ?>
                    <p class="form-error" id="db-name-error"><?= e($fieldErrors['name']) ?></p>
                <?php else: ?>
                    <p class="form-hint" id="db-name-hint"><?= e(t('install.db_name_hint')) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="db-user"><?= e(t('install.db_user')) ?> <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control<?= isset($fieldErrors['user']) ? ' is-invalid' : '' ?>" type="text" id="db-user" name="user"
                       value="<?= e($form['user']) ?>" maxlength="80" required autocomplete="off" spellcheck="false" autocapitalize="none"
                       <?= isset($fieldErrors['user']) ? 'aria-invalid="true" aria-describedby="db-user-error"' : '' ?>>
                <?php if (isset($fieldErrors['user'])): ?>
                    <p class="form-error" id="db-user-error"><?= e($fieldErrors['user']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="db-password"><?= e(t('install.db_password')) ?></label>
                <input class="form-control" type="password" id="db-password" name="password" autocomplete="off">
                <p class="form-hint"><?= e(t('install.db_password_hint')) ?></p>
            </div>
            <div class="setup-actions">
                <button type="submit" class="btn btn-primary"><?= e(t('install.db_submit')) ?></button>
                <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=1')) ?>"><?= e(t('common.back')) ?></a>
            </div>
        </form>
        <?php
        break;

    case '3':
        if ($form === [] && !empty($draft['admin']) && !empty($draft['site'])) {
            $form = [
                'username' => (string) $draft['admin']['username'],
                'site_title' => (string) $draft['site']['site_title'],
                'site_tagline' => (string) $draft['site']['site_tagline'],
            ];
        }
        $form += ['username' => 'admin', 'site_title' => '', 'site_tagline' => ''];
        ?>
        <p class="setup-lead"><?= e(t('install.lead_3')) ?></p>
        <?php install_error_box($errors); ?>
        <form class="setup-form" method="post" action="<?= e(install_link('install.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="3">
            <fieldset class="setup-fieldset">
                <legend><?= e(t('install.admin_legend')) ?></legend>
                <div class="form-group">
                    <label for="admin-username"><?= e(t('login.username')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['username']) ? ' is-invalid' : '' ?>" type="text" id="admin-username" name="username"
                           value="<?= e($form['username']) ?>" maxlength="50" required autocomplete="username" autocapitalize="none" spellcheck="false"
                           <?= isset($fieldErrors['username']) ? 'aria-invalid="true" aria-describedby="admin-username-error"' : 'aria-describedby="admin-username-hint"' ?>>
                    <?php if (isset($fieldErrors['username'])): ?>
                        <p class="form-error" id="admin-username-error"><?= e($fieldErrors['username']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="admin-username-hint"><?= e(t('install.username_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-row">
                    <div class="form-group form-group--grow">
                        <label for="admin-password"><?= e(t('login.password')) ?> <span class="req" aria-hidden="true">*</span></label>
                        <input class="form-control<?= isset($fieldErrors['password']) ? ' is-invalid' : '' ?>" type="password" id="admin-password" name="password"
                               autocomplete="new-password" required
                               <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="admin-password-error"' : 'aria-describedby="admin-password-hint"' ?>>
                        <?php if (isset($fieldErrors['password'])): ?>
                            <p class="form-error" id="admin-password-error"><?= e($fieldErrors['password']) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="admin-password-hint"><?= e(t('install.password_hint')) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group form-group--grow">
                        <label for="admin-password-confirm"><?= e(t('install.password_confirm')) ?> <span class="req" aria-hidden="true">*</span></label>
                        <input class="form-control<?= isset($fieldErrors['password_confirm']) ? ' is-invalid' : '' ?>" type="password" id="admin-password-confirm" name="password_confirm"
                               autocomplete="new-password" required
                               <?= isset($fieldErrors['password_confirm']) ? 'aria-invalid="true" aria-describedby="admin-password-confirm-error"' : '' ?>>
                        <?php if (isset($fieldErrors['password_confirm'])): ?>
                            <p class="form-error" id="admin-password-confirm-error"><?= e($fieldErrors['password_confirm']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="setup-fieldset">
                <legend><?= e(t('install.site_legend')) ?></legend>
                <div class="form-group">
                    <label for="site-title"><?= e(t('settings.site_title_label')) ?> <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['site_title']) ? ' is-invalid' : '' ?>" type="text" id="site-title" name="site_title"
                           value="<?= e($form['site_title']) ?>" maxlength="120" required
                           <?= isset($fieldErrors['site_title']) ? 'aria-invalid="true" aria-describedby="site-title-error"' : 'aria-describedby="site-title-hint"' ?>>
                    <?php if (isset($fieldErrors['site_title'])): ?>
                        <p class="form-error" id="site-title-error"><?= e($fieldErrors['site_title']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="site-title-hint"><?= e(t('install.site_title_hint')) ?></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="site-tagline"><?= e(t('settings.tagline_label')) ?></label>
                    <textarea class="form-control<?= isset($fieldErrors['site_tagline']) ? ' is-invalid' : '' ?>" id="site-tagline" name="site_tagline"
                              rows="2" maxlength="250"
                              <?= isset($fieldErrors['site_tagline']) ? 'aria-invalid="true" aria-describedby="site-tagline-error"' : 'aria-describedby="site-tagline-hint"' ?>><?= e($form['site_tagline']) ?></textarea>
                    <?php if (isset($fieldErrors['site_tagline'])): ?>
                        <p class="form-error" id="site-tagline-error"><?= e($fieldErrors['site_tagline']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="site-tagline-hint"><?= e(t('install.tagline_hint')) ?></p>
                    <?php endif; ?>
                </div>
            </fieldset>

            <div class="setup-actions">
                <button type="submit" class="btn btn-primary"><?= e(t('install.next_summary')) ?></button>
                <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=2')) ?>"><?= e(t('common.back')) ?></a>
            </div>
        </form>
        <?php
        break;

    case '4':
        ?>
        <p class="setup-lead"><?= e(t('install.lead_4')) ?></p>
        <?php install_error_box($errors); ?>
        <dl class="detail-list setup-summary">
            <div><dt><?= e(t('install.sum_db')) ?></dt><dd><?= e(t('install.sum_db_on', ['name' => (string) $draft['db']['name'], 'host' => (string) $draft['db']['host'], 'port' => (int) $draft['db']['port']])) ?></dd></div>
            <div><dt><?= e(t('install.sum_db_user')) ?></dt><dd><?= e((string) $draft['db']['user']) ?></dd></div>
            <div><dt><?= e(t('install.sum_admin')) ?></dt><dd><?= e((string) $draft['admin']['username']) ?></dd></div>
            <div><dt><?= e(t('settings.site_title_label')) ?></dt><dd><?= e((string) $draft['site']['site_title']) ?></dd></div>
            <div><dt><?= e(t('settings.tagline_label')) ?></dt><dd><?= $draft['site']['site_tagline'] !== '' ? e((string) $draft['site']['site_tagline']) : '–' ?></dd></div>
            <div><dt><?= e(t('install.sum_language')) ?></dt><dd><?= e(language_name()) ?></dd></div>
        </dl>
        <div class="alert alert-info">
            <span class="alert-icon"><?= svg_icon('info', 18) ?></span>
            <p class="alert-text"><?= e(t('install.sum_info_1')) ?><code>users</code><?= e(t('install.sum_info_2')) ?><code>posts</code><?= e(t('install.sum_info_3')) ?><code>settings</code><?= e(t('install.sum_info_4')) ?><code>includes/config.php</code><?= e(t('install.sum_info_5')) ?></p>
        </div>
        <form class="setup-actions" method="post" action="<?= e(install_link('install.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="4">
            <button type="submit" class="btn btn-primary"><?= e(t('install.finish')) ?></button>
            <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=3')) ?>"><?= e(t('install.edit')) ?></a>
        </form>
        <?php
        break;
}
$content = (string) ob_get_clean();

install_page_start($steps[$step], $step);
echo $content;
install_page_end();
