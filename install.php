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
 */

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/schema.php';
structura_session_start();
send_security_headers(false, true);

const INSTALL_STEPS = [
    '1' => 'Systemprüfung',
    '2' => 'Datenbank',
    '3' => 'Administrator',
    '4' => 'Abschluss',
];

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
            'label' => 'PHP 8.3 oder neuer',
            'ok' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'detail' => 'Erkannt: PHP ' . PHP_VERSION,
        ],
        [
            'label' => 'PDO mit MySQL-Treiber (pdo_mysql)',
            'ok' => $pdo,
            'detail' => $pdo ? 'PDO und pdo_mysql sind verfügbar.' : 'Die PHP-Erweiterung pdo_mysql muss aktiviert sein.',
        ],
        [
            'label' => 'mbstring-Erweiterung',
            'ok' => $mb,
            'detail' => $mb ? 'mbstring ist verfügbar.' : 'Die PHP-Erweiterung mbstring muss aktiviert sein.',
        ],
        [
            'label' => 'Verzeichnis includes/ beschreibbar',
            'ok' => $writable,
            'detail' => $writable
                ? 'Die Konfigurationsdatei kann geschrieben werden.'
                : 'includes/ muss für den Webserver beschreibbar sein (für includes/config.php).',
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
        1045 => 'Zugriff verweigert: Der Benutzername oder das Passwort für die Datenbank ist nicht korrekt.',
        1049 => 'Die angegebene Datenbank existiert nicht. Bitte legen Sie sie zuerst an (z. B. über die Verwaltung Ihres Hosters).',
        2002, 2005 => 'Der Datenbankserver ist nicht erreichbar. Bitte prüfen Sie Host und Port.',
        2006, 2013 => 'Die Verbindung zum Datenbankserver wurde unterbrochen. Bitte prüfen Sie Host und Port.',
        default => 'Die Datenbankverbindung ist fehlgeschlagen: ' . $exception->getMessage(),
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
        throw new RuntimeException('Das Verzeichnis includes/ ist nicht beschreibbar. Die Konfigurationsdatei konnte nicht angelegt werden.');
    }

    $tempFile = $file . '.tmp-' . bin2hex(random_bytes(4));
    $written = @file_put_contents($tempFile, install_config_content($config), LOCK_EX);
    if ($written === false) {
        throw new RuntimeException('Die Konfigurationsdatei konnte nicht geschrieben werden. Bitte prüfen Sie die Schreibrechte von includes/.');
    }

    @chmod($tempFile, 0640);
    if (!@rename($tempFile, $file)) {
        @unlink($tempFile);
        throw new RuntimeException('Die Konfigurationsdatei konnte nicht gespeichert werden. Bitte prüfen Sie die Schreibrechte von includes/.');
    }

    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }
}

function install_step_bar(?string $current): void
{
    if ($current === null || !isset(INSTALL_STEPS[$current])) {
        return;
    }

    $keys = array_map('strval', array_keys(INSTALL_STEPS));
    $currentIndex = array_search($current, $keys, true);
    if ($currentIndex === false) {
        return;
    }

    echo '<ol class="setup-steps" aria-label="Installationsschritte">';
    $position = 0;
    foreach (INSTALL_STEPS as $key => $label) {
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
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> – Structura Installation</title>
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
        <span class="setup-topbar-label">Installation</span>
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
    <p class="setup-footer">Structura CMS, Version <?= e(STRUCTURA_VERSION) ?>, Installationsassistent</p>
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
            <p class="alert-title">Bitte prüfen Sie Ihre Angaben:</p>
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
    install_page_start('Installation gesperrt', null);
    ?>
    <div class="setup-result">
        <span class="setup-result-icon setup-result-icon--neutral"><?= svg_icon('lock', 28) ?></span>
        <h2 class="setup-result-title">Structura ist bereits installiert</h2>
        <p class="setup-result-text">Der Installationsassistent ist gesperrt, damit die vorhandene Installation nicht verändert wird. Die Sperre bleibt aktiv, solange die Datei <code>includes/config.php</code> vorhanden ist.</p>
    </div>
    <div class="setup-actions">
        <a class="btn btn-primary" href="<?= e(install_link('administrator/')) ?>">Zur Administration</a>
        <a class="btn btn-secondary" href="<?= e(install_link('')) ?>">Zur Website</a>
    </div>
    <div class="alert alert-info setup-note">
        <span class="alert-icon"><?= svg_icon('info', 18) ?></span>
        <p class="alert-text">Für eine Neuinstallation entfernen Sie zuerst <code>includes/config.php</code> und leeren Sie die betroffene Datenbank.</p>
    </div>
    <?php
    install_page_end();
    exit;
}

/**
 * @param array{base_path: string, site_title: string, admin_username: string, db_name: string} $summary
 */
function install_render_success(array $summary): never
{
    $base = (string) $summary['base_path'];
    $siteUrl = $base . '/';
    $adminUrl = $base . '/administrator/';

    install_page_start('Installation abgeschlossen', null);
    ?>
    <div class="setup-result">
        <span class="setup-result-icon setup-result-icon--success"><?= svg_icon('check-circle', 28) ?></span>
        <h2 class="setup-result-title">Structura wurde erfolgreich installiert</h2>
        <p class="setup-result-text">Die Datenbanktabellen wurden angelegt, das Administratorkonto und die Grundeinstellungen wurden gespeichert.</p>
    </div>

    <dl class="detail-list setup-summary">
        <div><dt>Website</dt><dd><?= e($summary['site_title']) ?></dd></div>
        <div><dt>Datenbank</dt><dd><?= e($summary['db_name']) ?></dd></div>
        <div><dt>Administrator</dt><dd><?= e($summary['admin_username']) ?></dd></div>
        <div><dt>Konfiguration</dt><dd>includes/config.php</dd></div>
    </dl>

    <div class="setup-actions">
        <a class="btn btn-primary" href="<?= e($adminUrl) ?>">Zur Administration</a>
        <a class="btn btn-secondary" href="<?= e($siteUrl) ?>">Zur Website</a>
    </div>

    <div class="alert alert-warning setup-note">
        <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
        <div class="alert-body">
            <p class="alert-title">Sicherheitshinweise</p>
            <ul class="setup-list">
                <li>Löschen oder benennen Sie <code>install.php</code> um. Der Installer ist bereits durch <code>includes/config.php</code> gesperrt, ein Entfernen der Datei erhöht die Sicherheit zusätzlich.</li>
                <li>Die Zugangsdaten liegen in <code>includes/config.php</code>. Das Verzeichnis <code>includes/</code> ist per <code>.htaccess</code> vor direktem Zugriff geschützt.</li>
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

$draft = isset($_SESSION['install_draft']) && is_array($_SESSION['install_draft']) ? $_SESSION['install_draft'] : [];
$requirements = install_requirements();
$requirementsOk = !in_array(false, array_column($requirements, 'ok'), true);

$step = is_string($_GET['step'] ?? null) ? $_GET['step'] : '1';
if (!isset(INSTALL_STEPS[$step])) {
    $step = '1';
}

$errors = [];
$fieldErrors = [];
$form = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $step = post_string('step', '1');
    if (!isset(INSTALL_STEPS[$step])) {
        $step = '1';
    }

    if (!csrf_valid()) {
        $errors[] = 'Das Sicherheitstoken ist ungültig oder abgelaufen. Bitte senden Sie das Formular erneut ab.';
    } elseif ($step === '1') {
        if (!$requirementsOk) {
            $errors[] = 'Bitte beheben Sie zuerst die aufgeführten Punkte.';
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
            $fieldErrors['host'] = 'Bitte geben Sie einen gültigen Hostnamen oder eine IP-Adresse an (ohne Port), z. B. localhost oder 127.0.0.1.';
        }
        if (!ctype_digit($form['port']) || (int) $form['port'] < 1 || (int) $form['port'] > 65535) {
            $fieldErrors['port'] = 'Der Port muss eine Zahl zwischen 1 und 65535 sein (Standard: 3306).';
        }
        if ($form['name'] === '' || preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $form['name']) !== 1) {
            $fieldErrors['name'] = 'Bitte geben Sie einen gültigen Datenbanknamen an (Buchstaben, Zahlen, Bindestrich, Unterstrich).';
        }
        if ($form['user'] === '' || preg_match('/^[A-Za-z0-9_.\-]{1,80}$/', $form['user']) !== 1) {
            $fieldErrors['user'] = 'Bitte geben Sie einen gültigen Datenbank-Benutzernamen an.';
        }

        if ($fieldErrors !== []) {
            $errors[] = 'Die Datenbankverbindung konnte nicht geprüft werden, da einige Angaben fehlen oder ungültig sind.';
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
            $fieldErrors['username'] = 'Der Benutzername muss 3 bis 50 Zeichen lang sein. Erlaubt sind Buchstaben, Zahlen, Punkt, Bindestrich und Unterstrich.';
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            $fieldErrors['password'] = 'Das Passwort muss mindestens 8 Zeichen lang sein.';
        } elseif (strlen($password) > 72) {
            $fieldErrors['password'] = 'Das Passwort darf höchstens 72 Zeichen lang sein.';
        }
        if ($passwordConfirm === '') {
            $fieldErrors['password_confirm'] = 'Bitte wiederholen Sie das Passwort.';
        } elseif ($passwordConfirm !== $password) {
            $fieldErrors['password_confirm'] = 'Die Passwortwiederholung stimmt nicht mit dem Passwort überein.';
        }
        if ($form['site_title'] === '') {
            $fieldErrors['site_title'] = 'Bitte geben Sie einen Website-Titel ein.';
        } elseif (mb_strlen($form['site_title'], 'UTF-8') > 120) {
            $fieldErrors['site_title'] = 'Der Website-Titel darf höchstens 120 Zeichen lang sein.';
        }
        if (mb_strlen($form['site_tagline'], 'UTF-8') > 250) {
            $fieldErrors['site_tagline'] = 'Die Kurzbeschreibung darf höchstens 250 Zeichen lang sein.';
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
        $errors[] = 'Bitte prüfen Sie die markierten Felder.';
    } elseif ($step === '4') {
        if (empty($draft['db']) || empty($draft['admin']) || empty($draft['site'])) {
            redirect('install.php?step=1');
        }

        if (!$requirementsOk) {
            $errors[] = 'Die Systemvoraussetzungen sind nicht erfüllt. Bitte beheben Sie zuerst die Punkte aus Schritt 1.';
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
                        throw new RuntimeException('In der Datenbank sind bereits Benutzerkonten vorhanden. Die Installation wurde nicht verändert. Bitte verwenden Sie eine leere Datenbank.');
                    }
                }

                $saveSetting = $pdo->prepare(
                    'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?'
                );
                foreach (['site_title' => $draft['site']['site_title'], 'site_tagline' => $draft['site']['site_tagline']] as $key => $value) {
                    $saveSetting->execute([$key, (string) $value, (string) $value]);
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
        <p class="setup-lead">Prüfen Sie, ob Ihr Server alle Voraussetzungen für Structura erfüllt.</p>
        <?php install_error_box($errors); ?>
        <ul class="check-list">
            <?php foreach ($requirements as $requirement): ?>
                <li class="check-item <?= $requirement['ok'] ? 'is-ok' : 'is-fail' ?>">
                    <span class="check-icon"><?= svg_icon($requirement['ok'] ? 'check-circle' : 'alert', 19) ?></span>
                    <span class="check-body">
                        <span class="check-label"><?= e($requirement['label']) ?></span>
                        <span class="check-detail"><?= e($requirement['detail']) ?></span>
                    </span>
                    <span class="badge <?= $requirement['ok'] ? 'badge-published' : 'badge-failed' ?>"><?= e($requirement['ok'] ? 'Erfüllt' : 'Fehlt') ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (!$requirementsOk): ?>
            <div class="alert alert-warning">
                <span class="alert-icon"><?= svg_icon('alert', 18) ?></span>
                <p class="alert-text">Ohne die erfüllten Voraussetzungen kann die Installation nicht fortgesetzt werden. Korrigieren Sie die Punkte oben und laden Sie diese Seite danach neu.</p>
            </div>
        <?php endif; ?>
        <form class="setup-actions" method="post" action="<?= e(install_link('install.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="1">
            <button type="submit" class="btn btn-primary"<?= $requirementsOk ? '' : ' disabled' ?>>Weiter zur Datenbank</button>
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
        <p class="setup-lead">Geben Sie die Zugangsdaten Ihrer MySQL- oder MariaDB-Datenbank an. Die Verbindung wird vor dem nächsten Schritt getestet.</p>
        <?php install_error_box($errors); ?>
        <form class="setup-form" method="post" action="<?= e(install_link('install.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="2">
            <div class="form-row">
                <div class="form-group form-group--grow">
                    <label for="db-host">Host <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['host']) ? ' is-invalid' : '' ?>" type="text" id="db-host" name="host"
                           value="<?= e($form['host']) ?>" maxlength="253" required autocomplete="off" spellcheck="false"
                           <?= isset($fieldErrors['host']) ? 'aria-invalid="true" aria-describedby="db-host-error"' : 'aria-describedby="db-host-hint"' ?>>
                    <?php if (isset($fieldErrors['host'])): ?>
                        <p class="form-error" id="db-host-error"><?= e($fieldErrors['host']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="db-host-hint">Meist <code>localhost</code> oder eine IP-Adresse wie <code>127.0.0.1</code>.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group form-group--port">
                    <label for="db-port">Port <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['port']) ? ' is-invalid' : '' ?>" type="text" id="db-port" name="port"
                           value="<?= e($form['port']) ?>" maxlength="5" inputmode="numeric" required autocomplete="off"
                           <?= isset($fieldErrors['port']) ? 'aria-invalid="true" aria-describedby="db-port-error"' : '' ?>>
                    <?php if (isset($fieldErrors['port'])): ?>
                        <p class="form-error" id="db-port-error"><?= e($fieldErrors['port']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label for="db-name">Datenbankname <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control<?= isset($fieldErrors['name']) ? ' is-invalid' : '' ?>" type="text" id="db-name" name="name"
                       value="<?= e($form['name']) ?>" maxlength="64" required autocomplete="off" spellcheck="false"
                       <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="db-name-error"' : 'aria-describedby="db-name-hint"' ?>>
                <?php if (isset($fieldErrors['name'])): ?>
                    <p class="form-error" id="db-name-error"><?= e($fieldErrors['name']) ?></p>
                <?php else: ?>
                    <p class="form-hint" id="db-name-hint">Die Datenbank muss bereits existieren und leer sein.</p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="db-user">Benutzername <span class="req" aria-hidden="true">*</span></label>
                <input class="form-control<?= isset($fieldErrors['user']) ? ' is-invalid' : '' ?>" type="text" id="db-user" name="user"
                       value="<?= e($form['user']) ?>" maxlength="80" required autocomplete="off" spellcheck="false" autocapitalize="none"
                       <?= isset($fieldErrors['user']) ? 'aria-invalid="true" aria-describedby="db-user-error"' : '' ?>>
                <?php if (isset($fieldErrors['user'])): ?>
                    <p class="form-error" id="db-user-error"><?= e($fieldErrors['user']) ?></p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="db-password">Passwort</label>
                <input class="form-control" type="password" id="db-password" name="password" autocomplete="off">
                <p class="form-hint">Das Passwort wird nicht erneut angezeigt.</p>
            </div>
            <div class="setup-actions">
                <button type="submit" class="btn btn-primary">Verbindung testen und weiter</button>
                <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=1')) ?>">Zurück</a>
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
        <p class="setup-lead">Legen Sie das Administratorkonto an und geben Sie die Grundeinstellungen Ihrer Website ein.</p>
        <?php install_error_box($errors); ?>
        <form class="setup-form" method="post" action="<?= e(install_link('install.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="3">
            <fieldset class="setup-fieldset">
                <legend>Administratorkonto</legend>
                <div class="form-group">
                    <label for="admin-username">Benutzername <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['username']) ? ' is-invalid' : '' ?>" type="text" id="admin-username" name="username"
                           value="<?= e($form['username']) ?>" maxlength="50" required autocomplete="username" autocapitalize="none" spellcheck="false"
                           <?= isset($fieldErrors['username']) ? 'aria-invalid="true" aria-describedby="admin-username-error"' : 'aria-describedby="admin-username-hint"' ?>>
                    <?php if (isset($fieldErrors['username'])): ?>
                        <p class="form-error" id="admin-username-error"><?= e($fieldErrors['username']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="admin-username-hint">3 bis 50 Zeichen: Buchstaben, Zahlen, Punkt, Bindestrich, Unterstrich.</p>
                    <?php endif; ?>
                </div>
                <div class="form-row">
                    <div class="form-group form-group--grow">
                        <label for="admin-password">Passwort <span class="req" aria-hidden="true">*</span></label>
                        <input class="form-control<?= isset($fieldErrors['password']) ? ' is-invalid' : '' ?>" type="password" id="admin-password" name="password"
                               autocomplete="new-password" required
                               <?= isset($fieldErrors['password']) ? 'aria-invalid="true" aria-describedby="admin-password-error"' : 'aria-describedby="admin-password-hint"' ?>>
                        <?php if (isset($fieldErrors['password'])): ?>
                            <p class="form-error" id="admin-password-error"><?= e($fieldErrors['password']) ?></p>
                        <?php else: ?>
                            <p class="form-hint" id="admin-password-hint">Mindestens 8 Zeichen.</p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group form-group--grow">
                        <label for="admin-password-confirm">Passwort wiederholen <span class="req" aria-hidden="true">*</span></label>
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
                <legend>Website</legend>
                <div class="form-group">
                    <label for="site-title">Website-Titel <span class="req" aria-hidden="true">*</span></label>
                    <input class="form-control<?= isset($fieldErrors['site_title']) ? ' is-invalid' : '' ?>" type="text" id="site-title" name="site_title"
                           value="<?= e($form['site_title']) ?>" maxlength="120" required
                           <?= isset($fieldErrors['site_title']) ? 'aria-invalid="true" aria-describedby="site-title-error"' : 'aria-describedby="site-title-hint"' ?>>
                    <?php if (isset($fieldErrors['site_title'])): ?>
                        <p class="form-error" id="site-title-error"><?= e($fieldErrors['site_title']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="site-title-hint">Erscheint im Kopfbereich der Website und im Browser-Titel.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="site-tagline">Kurzbeschreibung</label>
                    <textarea class="form-control<?= isset($fieldErrors['site_tagline']) ? ' is-invalid' : '' ?>" id="site-tagline" name="site_tagline"
                              rows="2" maxlength="250"
                              <?= isset($fieldErrors['site_tagline']) ? 'aria-invalid="true" aria-describedby="site-tagline-error"' : 'aria-describedby="site-tagline-hint"' ?>><?= e($form['site_tagline']) ?></textarea>
                    <?php if (isset($fieldErrors['site_tagline'])): ?>
                        <p class="form-error" id="site-tagline-error"><?= e($fieldErrors['site_tagline']) ?></p>
                    <?php else: ?>
                        <p class="form-hint" id="site-tagline-hint">Optional. Erscheint unter dem Website-Titel.</p>
                    <?php endif; ?>
                </div>
            </fieldset>

            <div class="setup-actions">
                <button type="submit" class="btn btn-primary">Weiter zur Zusammenfassung</button>
                <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=2')) ?>">Zurück</a>
            </div>
        </form>
        <?php
        break;

    case '4':
        ?>
        <p class="setup-lead">Prüfen Sie die Angaben und schließen Sie die Installation ab.</p>
        <?php install_error_box($errors); ?>
        <dl class="detail-list setup-summary">
            <div><dt>Datenbank</dt><dd><?= e((string) $draft['db']['name']) ?> auf <?= e((string) $draft['db']['host']) ?>:<?= (int) $draft['db']['port'] ?></dd></div>
            <div><dt>Datenbank-Benutzer</dt><dd><?= e((string) $draft['db']['user']) ?></dd></div>
            <div><dt>Administrator</dt><dd><?= e((string) $draft['admin']['username']) ?></dd></div>
            <div><dt>Website-Titel</dt><dd><?= e((string) $draft['site']['site_title']) ?></dd></div>
            <div><dt>Kurzbeschreibung</dt><dd><?= $draft['site']['site_tagline'] !== '' ? e((string) $draft['site']['site_tagline']) : '–' ?></dd></div>
        </dl>
        <div class="alert alert-info">
            <span class="alert-icon"><?= svg_icon('info', 18) ?></span>
            <p class="alert-text">Beim Abschluss werden die Tabellen <code>users</code>, <code>posts</code> und <code>settings</code> angelegt, das Administratorkonto gespeichert und die Konfigurationsdatei <code>includes/config.php</code> geschrieben. Danach ist der Installer gesperrt.</p>
        </div>
        <form class="setup-actions" method="post" action="<?= e(install_link('install.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="4">
            <button type="submit" class="btn btn-primary">Installation abschließen</button>
            <a class="btn btn-secondary" href="<?= e(install_link('install.php?step=3')) ?>">Angaben ändern</a>
        </form>
        <?php
        break;
}
$content = (string) ob_get_clean();

install_page_start((string) INSTALL_STEPS[$step], $step);
echo $content;
install_page_end();
