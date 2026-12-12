<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BossProfession;
use App\Models\BossSuccess;
use App\Models\Success;
use Carbon\Carbon;
use App\Services\Helpers;
use DB;
class BossProfessionController extends Controller
{
    //
    public function index(Request $request)
    {

        return BossProfession::all();
    }


    /**
     * Qo'l qo'yuvchilar ro'yxati (kartochkadagi qatorlar).
     * Faol qo'l qo'yuvchilar + shu davrda imzosi bor (keyin o'chirilgan) qo'l qo'yuvchilar.
     */
    public function aviableBossProfessions(Request $request)
    {
        $user = $request->user();
        $date = Carbon::parse($request->date)->timezone('Asia/Tashkent');

        [$from, $to] = Helpers::resolveSuccessRange($date);

        return BossProfession::query()
            ->where(function ($q) use ($from, $to) {
                $q->where('boss_professions.is_active', true)
                    ->orWhereHas('success', fn($s) => $s->whereBetween('month', [$from, $to]));
            })
            ->leftJoin('user_success_roles as uor', function ($join) use ($user) {
                $join->on('uor.boss_profession_id', '=', 'boss_professions.id')
                    ->where('uor.user_id', $user->id);
            })
            ->select([
                'boss_professions.*',
                DB::raw('CASE WHEN uor.boss_profession_id IS NOT NULL THEN CAST(1 AS bit) ELSE CAST(0 AS bit) END as can_success'),
            ])
            ->orderBy('boss_professions.sort')
            ->orderBy('boss_professions.id')
            ->get();
    }

    /**
     * Qo'l qo'yuvchi bitta kareerni (organization) shu davr uchun tasdiqlaydi / bekor qiladi.
     * Kareer masuli tasdiqlamaguncha tasdiqlab bo'lmaydi.
     */
    public function successCurrentMonth(Request $request)
    {
        $data = $request->validate([
            'boss_profession_id' => ['required', 'integer', 'exists:boss_professions,id'],
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'date' => ['required'],
        ]);

        $hasRole = $request->user()->success_roles()
            ->where('boss_profession_id', $data['boss_profession_id'])
            ->exists();

        if (!$hasRole) {
            abort(403, 'Sizda bu amalni bajarish uchun ruxsat yo\'q');
        }

        $date = Carbon::parse($data['date'])->timezone('Asia/Tashkent');
        [$from, $to] = Helpers::resolveSuccessRange($date);

        $current = BossSuccess::where('boss_profession_id', $data['boss_profession_id'])
            ->where('organization_id', $data['organization_id'])
            ->whereBetween('month', [$from, $to])
            ->first();

        if ($current) {
            return $current->delete();
        }

        $profession = BossProfession::find($data['boss_profession_id']);
        if (!$profession->is_active) {
            abort(422, 'Bu qo\'l qo\'yuvchi faol emas');
        }

        $organizationClosed = Success::where('organization_id', $data['organization_id'])
            ->whereBetween('month', [$from, $to])
            ->exists();

        if (!$organizationClosed) {
            abort(422, 'Avval kareer masuli tasdiqlashi kerak');
        }

        return BossSuccess::create([
            'boss_profession_id' => $data['boss_profession_id'],
            'organization_id' => $data['organization_id'],
            'month' => $date,
            'user_id' => $request->user()->id,
            'state' => 1
        ]);
    }
}
