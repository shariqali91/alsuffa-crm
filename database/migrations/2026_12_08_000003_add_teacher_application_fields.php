<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the academy needs to shortlist a teacher: education, teaching experience,
 * English level and a recorded Qirat sample the office can listen to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $t) {
            $t->string('education_level', 30)->nullable()->after('qualifications');   // see TeacherProfile::EDUCATION
            $t->text('education')->nullable()->after('education_level');               // degrees, institutions, years
            $t->unsignedTinyInteger('experience_years')->nullable()->after('education');
            $t->text('experience')->nullable()->after('experience_years');             // where and what they taught, online or in person
            $t->string('english_level', 20)->nullable()->after('experience');          // see TeacherProfile::ENGLISH
            $t->foreignUlid('qirat_upload_id')->nullable()->after('cv_upload_id')->constrained('uploads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $t) {
            $t->dropConstrainedForeignId('qirat_upload_id');
            $t->dropColumn(['education_level', 'education', 'experience_years', 'experience', 'english_level']);
        });
    }
};
