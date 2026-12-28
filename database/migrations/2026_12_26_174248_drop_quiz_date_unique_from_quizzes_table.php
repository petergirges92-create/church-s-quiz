<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropUnique('quizzes_quiz_date_unique');
            $table->index('quiz_date'); // لسه نحتاج index عادي للأداء، بس من غير تفرّد
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['quiz_date']);
            $table->unique('quiz_date');
        });
    }
};
