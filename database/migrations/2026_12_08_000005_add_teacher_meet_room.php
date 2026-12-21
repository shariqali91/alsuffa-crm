<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A teacher's standing Google Meet room: used for any class that has no link of its own. */
    public function up(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $t) {
            $t->string('meet_room')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_profiles', fn (Blueprint $t) => $t->dropColumn('meet_room'));
    }
};
