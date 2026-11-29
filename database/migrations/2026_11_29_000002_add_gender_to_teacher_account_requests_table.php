<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_account_requests', function (Blueprint $table): void {
            $table->text('gender')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_account_requests', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });
    }
};
