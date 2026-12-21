<?php
// TEMPORARY diagnostic. Upload to public/, open /diag.php, then DELETE it.
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

$root = dirname(__DIR__);
echo "PHP ".PHP_VERSION."\n\n== Folders (writable?) ==\n";
foreach (['storage','storage/logs','storage/framework','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','bootstrap/cache'] as $d) {
    printf("%-35s exists=%s writable=%s\n", $d, is_dir("$root/$d")?'yes':'NO', is_writable("$root/$d")?'yes':'NO');
}
echo "\n== Cache files that must NOT exist ==\n";
foreach (['bootstrap/cache/config.php','bootstrap/cache/routes-v7.php'] as $f) {
    echo $f.': '.(file_exists("$root/$f")?'EXISTS (delete it)':'ok, not present')."\n";
}
echo ".env: ".(file_exists("$root/.env")?'present':'MISSING')."\n";

echo "\n== Full request test ==\n";
try {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $request = Illuminate\Http\Request::create('/login', 'GET');
    $response = $kernel->handle($request);
    echo "GET /login -> HTTP ".$response->getStatusCode()."\n";
    if ($response->getStatusCode() >= 500) {
        echo substr(strip_tags($response->getContent()), 0, 3000)."\n";
    }
    echo "\n== Database ==\n";
    try { Illuminate\Support\Facades\DB::connection()->getPdo(); echo "DB connection ok\n"; }
    catch (Throwable $e) { echo "DB ERROR: ".$e->getMessage()."\n"; }
} catch (Throwable $e) {
    echo get_class($e).": ".$e->getMessage()."\n".$e->getFile().':'.$e->getLine()."\n\n".$e->getTraceAsString();
}
