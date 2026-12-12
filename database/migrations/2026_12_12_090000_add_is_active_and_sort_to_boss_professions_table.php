<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Qo'l qo'yuvchilar soni ko'payishi/kamayishi mumkin:
     *  - is_active = false  -> yangi oylarda chiqmaydi, lekin eski imzolari saqlanadi
     *  - sort               -> kartochkada chiqish tartibi
     */
    public function up(): void
    {
        Schema::table('boss_professions', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('boss_professions', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'sort']);
        });
    }
};
