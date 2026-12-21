<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /*
         * $r->text('field'): a form value as plain text. A tampered request can send a list where text is expected
         * (field[]=…); that must read as "empty" and fail validation, never crash the page.
         */
        Request::macro('text', function (string $key, string $default = ''): string {
            $v = $this->input($key, $default);
            return is_scalar($v) ? (string) $v : $default;
        });
    }
}
