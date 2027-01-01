<?php

// Create an isolated development database in a fresh checkout. No existing site is reset.
if (PHP_SAPI !== 'cli') {
    exit;
}
chdir(dirname(__DIR__));

function stopDemo(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

if (!is_file('vendor/autoload.php') || !is_file('public/build/manifest.json')) {
    stopDemo('Run composer install, npm ci and npm run build first.');
}
if (!extension_loaded('pdo_sqlite')) {
    stopDemo('Enable the PHP pdo_sqlite extension first.');
}
if (file_exists('.env') || file_exists('database/database.sqlite') || file_exists('bootstrap/cache/config.php')) {
    stopDemo('Use a fresh clone. Existing environment, database or config cache detected.');
}
foreach (['APP_ENV','DB_CONNECTION','DB_DATABASE','DATABASE_URL','APP_CONFIG_CACHE','AWS_BUCKET','DEMO_ADMIN_EMAIL'] as $name) {
    if (getenv($name) !== false) stopDemo("Unset $name before starting the local demo.");
}

$env = file_get_contents('.env.example');
$env = preg_replace('/^(APP_URL|APP_ENV|APP_DEBUG|DB_CONNECTION|DB_DATABASE|SESSION_DRIVER|CACHE_STORE|QUEUE_CONNECTION|MAIL_MAILER|DEMO_MODE)=.*$/m', '', $env);
$env .= "\n".<<<'ENV'
APP_URL=http://127.0.0.1:8000
APP_ENV=local
APP_DEBUG=false
DB_CONNECTION=sqlite
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
DEMO_MODE=false

ENV;
if (!($handle = fopen('.env', 'x')) || fwrite($handle, $env) !== strlen($env)) {
    stopDemo('Cannot create .env.');
}
fclose($handle);
if (!($db = fopen('database/database.sqlite', 'x'))) stopDemo('Cannot create the SQLite file.');
fclose($db);

foreach ([
    'key:generate',
    'migrate --seed',
    'db:seed --class=DemoSeeder',
    'db:seed --class=DemoDiscussionSeeder',
    'db:seed --class=DemoBlogSeeder',
    'db:seed --class=DemoForumSeeder',
    'storage:link',
] as $task) {
    passthru(escapeshellarg(PHP_BINARY).' artisan '.$task.' --no-interaction', $status);
    if ($status !== 0) stopDemo("Failed at artisan $task. Check the output above.");
}
echo "Demo ready. Test accounts have public passwords. Only serve on loopback.\n";
echo "php artisan serve --host=127.0.0.1 --port=8000\n";
