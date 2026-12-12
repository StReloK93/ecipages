<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Endi har bir qo'l qo'yuvchi (boss_profession) har bir kareerni (organization) alohida tasdiqlaydi.
     *
     * Eski yozuvlar kareerga bog'lanmagan (umumiy) edi. Ular har bir kareer uchun
     * nusxalanadi, ya'ni hozirgacha bo'lgan oylar barcha kareerlarda yopilgan hisoblanadi.
     */
    public function up(): void
    {
        Schema::table('boss_successes', function (Blueprint $table) {
            $table->integer('organization_id')->nullable();
            $table->index(['organization_id', 'boss_profession_id', 'month'], 'boss_successes_org_prof_month_idx');
        });

        DB::transaction(function () {
            $organizationIds = DB::table('organizations')->pluck('id');

            DB::table('boss_successes')
                ->whereNull('organization_id')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($organizationIds) {
                    $insert = [];
                    foreach ($rows as $row) {
                        foreach ($organizationIds as $organizationId) {
                            $insert[] = [
                                'user_id' => $row->user_id,
                                'boss_profession_id' => $row->boss_profession_id,
                                'organization_id' => $organizationId,
                                'month' => $row->month,
                                'state' => $row->state,
                                'created_at' => $row->created_at,
                                'updated_at' => $row->updated_at,
                            ];
                        }
                    }

                    // SQL Server bitta so'rovda 2100 tadan ortiq parametr qabul qilmaydi (7 ustun * 250 = 1750)
                    foreach (array_chunk($insert, 250) as $part) {
                        DB::table('boss_successes')->insert($part);
                    }

                    DB::table('boss_successes')->whereIn('id', $rows->pluck('id'))->delete();
                });
        });
    }

    public function down(): void
    {
        // Har bir (qo'l qo'yuvchi, oy) uchun bitta yozuvni qoldirib, umumiy holatga qaytariladi
        DB::transaction(function () {
            $keepIds = DB::table('boss_successes')
                ->selectRaw('MIN(id)')
                ->groupBy('boss_profession_id', 'month', 'user_id');

            DB::table('boss_successes')->whereNotIn('id', $keepIds)->delete();
            DB::table('boss_successes')->update(['organization_id' => null]);
        });

        Schema::table('boss_successes', function (Blueprint $table) {
            $table->dropIndex('boss_successes_org_prof_month_idx');
            $table->dropColumn('organization_id');
        });
    }
};
