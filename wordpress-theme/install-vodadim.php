<?php
/**
 * Інсталятор сайту «ВодаДім» для XAMPP (ЛР5).
 * Відкрити: http://localhost/vodadim/install-vodadim.php
 * 1) завантажує WordPress українською (uk.wordpress.org) і розпаковує поруч, не чіпаючи тему;
 * 2) створює базу даних MySQL «vodadim» і файл wp-config.php;
 * 3) встановлює WordPress, активує тему VodaDim і додає демонстраційний вміст;
 * 4) видаляє себе і файл з паролями та відкриває адмін-панель.
 */
@set_time_limit(900);
@ini_set('memory_limit', '512M');
$CLI = PHP_SAPI === 'cli';
$DIR = __DIR__;
$cfgFile = $DIR . '/vd-install-config.php';
$CFG = is_file($cfgFile) ? include $cfgFile : null;

function out($msg, $ok = true) {
    global $CLI;
    if ($CLI) { echo ($ok ? '[OK] ' : '[!!] ') . strip_tags($msg) . PHP_EOL; return; }
    echo '<li class="' . ($ok ? 'ok' : 'err') . '">' . $msg . '</li>';
    @ob_flush(); @flush();
}
function fail($msg) { out($msg, false); global $CLI; if (!$CLI) echo '</ol></div></body></html>'; exit(1); }

if (!$CLI) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="uk"><head><meta charset="utf-8"><title>Встановлення ВодаДім</title><style>body{font:16px/1.5 system-ui,sans-serif;background:linear-gradient(135deg,#EAF4FF,#F7FBFF);color:#0B1F3A;margin:0;padding:48px 16px}.box{max-width:720px;margin:0 auto;background:#fff;border:1px solid #E3EAF3;border-radius:20px;padding:36px;box-shadow:0 20px 40px rgba(11,31,58,.08)}h1{margin:0 0 6px;font-size:28px}ol{padding-left:22px}li{margin:8px 0}li.ok::marker{color:#12B76A}li.err{color:#B42318;font-weight:600}.btn{display:inline-block;background:#0A6CFF;color:#fff;padding:12px 22px;border-radius:12px;text-decoration:none;font-weight:600;margin:8px 8px 0 0}.btn.g{background:#EAF4FF;color:#0652CC}</style></head><body><div class="box"><h1>💧 ВодаДім — встановлення WordPress</h1><p style="color:#5B6B82">Лабораторна робота №5 · XAMPP · ' . htmlspecialchars($_SERVER['HTTP_HOST'] ?? '') . '</p><ol>';
    while (ob_get_level()) ob_end_flush();
    @ob_implicit_flush(true);
}
if (!$CFG) fail('Не знайдено файл vd-install-config.php з налаштуваннями встановлення.');

/* 1. Перевірка PHP */
if (!class_exists('mysqli')) fail('У PHP немає розширення mysqli — увімкніть його в C:\\xampp\\php\\php.ini');
if (!class_exists('ZipArchive') && !class_exists('PharData')) fail('У PHP немає ні розширення zip, ні phar — увімкніть extension=zip у C:\\xampp\\php\\php.ini');
out('PHP ' . PHP_VERSION . ': mysqli доступне, архів розпаковується через ' . (class_exists('ZipArchive') ? 'ZipArchive' : 'PharData (вбудований phar)'));

/* 2. WordPress */
if (!is_file($DIR . '/wp-includes/version.php')) {
    $zip = $DIR . '/wordpress-uk.zip';
    if (!is_file($zip)) {
        $src = 'https://uk.wordpress.org/latest-uk.zip';
        $ok = false;
        if (function_exists('curl_init')) {
            $fh = fopen($zip, 'wb');
            $ch = curl_init($src);
            $ca = realpath($DIR . '/../../apache/bin/curl-ca-bundle.crt');
            curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 600, CURLOPT_USERAGENT => 'VodaDim-installer']);
            if ($ca) curl_setopt($ch, CURLOPT_CAINFO, $ca);
            $ok = curl_exec($ch) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
            $err = curl_error($ch);
            curl_close($ch); fclose($fh);
        }
        if (!$ok || filesize($zip) < 1000000) {
            @unlink($zip);
            // запасний варіант: архів, завантажений вручну в «Завантаження»
            $dl = rtrim((string) getenv('USERPROFILE'), '\\/') . '/Downloads';
            $cand = glob($dl . '/wordpress*.zip') ?: [];
            if ($cand) { copy($cand[0], $zip); $ok = true; out('Використано архів ' . htmlspecialchars(basename($cand[0])) . ' з папки «Завантаження»'); }
            else fail('Не вдалося завантажити WordPress (' . htmlspecialchars($err ?? 'немає cURL') . '). Завантажте архів з https://uk.wordpress.org/download/ у папку «Завантаження» і оновіть сторінку.');
        } else out('Завантажено WordPress українською: ' . round(filesize($zip) / 1048576, 1) . ' МБ');
    }
    $tmp = $DIR . '/_wp_tmp';
    if (class_exists('ZipArchive')) {
        $za = new ZipArchive();
        if ($za->open($zip) !== true) fail('Архів WordPress пошкоджений — видаліть wordpress-uk.zip і оновіть сторінку.');
        $za->extractTo($tmp); $za->close();
    } else {
        try { (new PharData($zip))->extractTo($tmp, null, true); }
        catch (Exception $e) { fail('Не вдалося розпакувати архів: ' . htmlspecialchars($e->getMessage())); }
    }
    // переносимо wordpress/* у папку сайту, наявні файли (тема VodaDim) не перезаписуємо
    $n = 0;
    $src = $tmp . '/wordpress';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $dst = $DIR . '/' . substr($f->getPathname(), strlen($src) + 1);
        if ($f->isDir()) { if (!is_dir($dst)) mkdir($dst, 0777, true); continue; }
        if (is_file($dst)) continue;
        rename($f->getPathname(), $dst); $n++;
    }
    $rm = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($rm as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($tmp);
    @unlink($zip);
    out("Розпаковано файли WordPress: $n");
} else out('WordPress уже розпаковано');
include $DIR . '/wp-includes/version.php';
out('Версія WordPress: ' . $wp_version);

/* 3. База даних і wp-config.php */
if (!is_file($DIR . '/wp-config.php')) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli($CFG['db_host'], $CFG['db_user'], $CFG['db_pass']);
    if ($db->connect_errno) fail('Немає з\'єднання з MySQL (' . htmlspecialchars($db->connect_error) . '). Запустіть MySQL у XAMPP Control Panel і оновіть сторінку.');
    if (!$db->query('CREATE DATABASE IF NOT EXISTS `' . $CFG['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) fail('Не вдалося створити базу даних: ' . htmlspecialchars($db->error));
    out('Створено базу даних MySQL «' . $CFG['db_name'] . '» (utf8mb4)');
    $s = file_get_contents($DIR . '/wp-config-sample.php');
    $s = str_replace(["'database_name_here'", "'username_here'", "'password_here'", "'localhost'"], ["'" . $CFG['db_name'] . "'", "'" . $CFG['db_user'] . "'", "'" . $CFG['db_pass'] . "'", "'" . $CFG['db_host'] . "'"], $s);
    $s = preg_replace_callback("/'put your unique phrase here'/", function () { return "'" . bin2hex(random_bytes(32)) . "'"; }, $s);
    $s = str_replace("/* That's all, stop editing!", "define('FS_METHOD', 'direct');\ndefine('WP_POST_REVISIONS', 5);\n\n/* That's all, stop editing!", $s);
    file_put_contents($DIR . '/wp-config.php', $s);
    out('Створено wp-config.php (підключення до бази, ключі безпеки)');
} else out('wp-config.php уже існує');

/* 4. Встановлення WordPress */
define('WP_INSTALLING', true);
require_once $DIR . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/translation-install.php';
if (!is_blog_installed()) {
    $r = wp_install('ВодаДім', $CFG['admin_login'], $CFG['admin_email'], true, '', $CFG['admin_pass'], 'uk');
    if (is_wp_error($r)) fail('Помилка встановлення: ' . $r->get_error_message());
    out('WordPress встановлено, створено обліковий запис адміністратора «' . htmlspecialchars($CFG['admin_login']) . '»');
} else out('WordPress уже встановлено');
update_option('WPLANG', is_file(WP_LANG_DIR . '/uk.mo') ? 'uk' : '');
$admin = get_user_by('login', $CFG['admin_login']);
if ($admin) wp_update_user(['ID' => $admin->ID, 'display_name' => $CFG['admin_name'], 'first_name' => $CFG['admin_name'], 'locale' => 'uk']);

/* 5. Тема VodaDim і вміст */
if (get_stylesheet() !== 'vodadim') {
    if (!wp_get_theme('vodadim')->exists()) fail('Тему не знайдено в wp-content/themes/vodadim');
    switch_theme('vodadim');
}
require_once get_template_directory() . '/functions.php';
vd_register_types();
vd_setup_roles();
if (!get_option('vd_seeded')) { vd_seed(); out('Тему VodaDim активовано, створено товари, тарифи, зони доставки, сторінки, новини і приклади замовлень'); }
else out('Тема VodaDim активна, демо-вміст уже є');
update_option('theme_switched', false);
vd_rewrite_rules();
// .htaccess для гарних адрес (/catalog/, /en/zones/ ...)
$base = rtrim(parse_url(home_url('/'), PHP_URL_PATH), '/') . '/';
$ht = "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase $base\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . {$base}index.php [L]\n</IfModule>\n# END WordPress\n";
if (!$CLI) file_put_contents($DIR . '/.htaccess', $ht);
flush_rewrite_rules(false);
out('Налаштовано постійні посилання (.htaccess) і адреси англійської версії /en/');

/* 6. Завершення */
@unlink($cfgFile);
if ($CLI) { out('Готово'); exit(0); }
if ($admin) { wp_set_current_user($admin->ID); wp_set_auth_cookie($admin->ID, true); }
@unlink(__FILE__);
out('Інсталятор і файл з паролем видалено з папки сайту');
echo '</ol><p><b>Готово!</b> Сайт працює на WordPress ' . htmlspecialchars($wp_version) . ' з темою VodaDim.</p><a class="btn" href="' . esc_url(admin_url()) . '">Адмін-панель</a><a class="btn g" href="' . esc_url(home_url('/')) . '">Відкрити сайт</a><a class="btn g" href="' . esc_url(home_url('/en/')) . '">English</a></div></body></html>';
