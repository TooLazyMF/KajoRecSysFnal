<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_account_requests', function (Blueprint $table): void {
            $table->longText('id_photo_contents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_account_requests', function (Blueprint $table): void {
            $table->dropColumn('id_photo_contents');
        });
    }
};
