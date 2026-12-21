<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // State / province / county, shown next to the country on the class board.
            $t->string('region', 80)->nullable()->after('country');
            // Set when the admin issues (or resets) a password: the person is asked to choose their own at first sign-in.
            $t->boolean('must_change_password')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['region', 'must_change_password']);
        });
    }
};
