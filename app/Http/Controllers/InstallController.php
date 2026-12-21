<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\CourseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * One-time setup and later updates without a terminal: /install?key=INSTALL_KEY
 * First run: creates the tables, the courses with fee plans, and the super admin account.
 * Later runs: applies database updates and refreshes the speed caches.
 */
class InstallController extends Controller
{
    /** What the hosting must provide. Shown on the installer so problems are clear before anything is created. */
    public static function checks(): array
    {
        $ext = fn ($e) => extension_loaded($e);
        return [
            ['PHP 8.2 or newer (cPanel → MultiPHP Manager)', version_compare(PHP_VERSION, '8.2.0', '>='), 'PHP ' . PHP_VERSION],
            ['MySQL connection (pdo_mysql)', $ext('pdo_mysql'), ''],
            ['mbstring, openssl, fileinfo', $ext('mbstring') && $ext('openssl') && $ext('fileinfo'), ''],
            ['gd and dom (PDF invoices and reports)', $ext('gd') && $ext('dom'), ''],
            ['curl (Google, JazzCash, WhatsApp)', $ext('curl'), ''],
            ['Upload size at least 4 MB (MultiPHP INI Editor: upload_max_filesize)', self::bytes(ini_get('upload_max_filesize')) >= 4 * 1024 * 1024, ini_get('upload_max_filesize')],
            ['storage and bootstrap/cache folders writable', is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), ''],
        ];
    }

    private static function bytes(string $v): int
    {
        $n = (int) $v;
        return match (strtolower(substr(trim($v), -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    }

    public function run(Request $r)
    {
        $key = (string) env('INSTALL_KEY');
        if ($key === '' || !hash_equals($key, $r->text('key'))) abort(404);
        $installed = Schema::hasTable('users') && User::where('role', 'SUPER_ADMIN')->exists();
        $log = [];
        if ($r->isMethod('post')) {
            try {
                Artisan::call('migrate', ['--force' => true]);
                $log[] = trim(Artisan::output()) ?: 'Database is up to date.';
                if (!$installed) {
                    $d = $r->validate(['name' => 'required|string|min:2|max:100', 'email' => 'required|email', 'password' => 'required|string|min:10']);
                    DB::transaction(function () use ($d) {
                        if (DB::table('courses')->count() === 0) CourseSeeder::seedCourses();
                        User::forceCreate(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => Hash::make($d['password']),
                            'role' => 'SUPER_ADMIN', 'status' => 'ACTIVE', 'approved_at' => now('UTC'), 'timezone' => 'Asia/Karachi', 'country' => 'Pakistan']);
                    });
                    $log[] = 'Courses, fee plans and your super admin account were created.';
                    $installed = true;
                }
                foreach (['config:cache', 'route:cache', 'view:cache'] as $c) { Artisan::call($c); }
                $log[] = 'Speed caches refreshed.';
            } catch (\Illuminate\Validation\ValidationException $e) {
                $log[] = 'Error: ' . implode(' ', $e->validator->errors()->all());
            } catch (\Throwable $e) {
                $log[] = 'Error: ' . $e->getMessage();
            }
        }
        return view('install', ['installed' => $installed, 'log' => $log, 'key' => $key, 'checks' => self::checks()]);
    }
}
