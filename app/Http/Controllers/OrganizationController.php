<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Success;
use App\Models\BossSuccess;
use App\Models\BossProfession;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Services\Helpers;

class OrganizationController extends BaseCrudController
{
    protected string $model = Organization::class;
    public function index(Request $request)
    {

        $date = Carbon::parse($request->date)->timezone('Asia/Tashkent');
        $month = $date->month;
        $year = $date->year;


        return Organization::with([
            'success' => function ($query) use ($month, $year) {
                $query->whereMonth('month', $month)
                    ->whereYear('month', $year);
            }
        ])->get();
    }

    public function transports(Request $request)
    {
        $organization = Organization::with('transport_types')->find($request->id);

        return $organization;
    }





    public function aviableOrganizations(Request $request)
    {
        $user = $request->user();
        $date = Carbon::parse($request->date)->timezone('Asia/Tashkent');

        // 1-25 kun oralig‘ida oldingi oyning success'i ishlaydi
        // 26-kundan boshlab shu oyniki ishlaydi
        [$from, $to] = Helpers::resolveSuccessRange($date);

        return Organization::query()
            ->whereIn('organizations.id', $this->visibleOrganizationIds($user))
            ->leftJoin('user_organization_roles as uor', function ($join) use ($user) {
                $join->on('uor.organization_id', '=', 'organizations.id')
                    ->where('uor.user_id', $user->id);
            })
            ->select([
                'organizations.*',
                DB::raw('COALESCE(uor.can_success, 0) as can_success'),
                DB::raw('COALESCE(uor.can_change, 0) as can_change'),
            ])
            ->with([
                'success' => fn($q) => $q->whereBetween('month', [$from, $to]),
                'boss_success' => fn($q) => $q->whereBetween('month', [$from, $to]),
            ])
            ->orderBy('organizations.id')
            ->get();
    }

    /**
     * Qo'l qo'yuvchilar (boss) har bir kareerni alohida tasdiqlaydi, shuning uchun ular barcha kareerlarni ko'radi.
     * Qolganlar faqat o'zlariga biriktirilgan kareerlarni ko'radi.
     */
    private function visibleOrganizationIds($user)
    {
        if ($user->success_roles()->exists()) {
            return Organization::pluck('id');
        }

        return $user->organization_roles()->pluck('organization_id');
    }

    /**
     * Sana qaysi hisobot oyiga tegishli: 25-sanadan boshlab keyingi oy hisoblanadi.
     * Masalan 25.11 – 24.12 oralig'i = "Dekabr". Qaytaradi: "Y-m".
     */
    private static function periodKey($date): string
    {
        $date = Carbon::parse($date);
        if ($date->day >= 25) {
            $date = $date->copy()->day(1)->addMonth();
        }
        return $date->format('Y-m');
    }

    /**
     * Yil bo'yicha 12 oylik qisqa hisobot (oy tugmachalari uchun):
     * nechta kareer to'liq yopilgan va joriy foydalanuvchidan nechta tasdiq kutilmoqda.
     */
    public function yearSummary(Request $request)
    {
        $data = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100']]);
        $year = (int) $data['year'];
        $user = $request->user();

        $orgIds = $this->visibleOrganizationIds($user)->map(fn($id) => (int) $id)->values();
        $careerOrgIds = $user->organization_roles()->where('can_success', true)->pluck('organization_id')
            ->map(fn($id) => (int) $id)->all();
        $activeProfIds = BossProfession::where('is_active', true)->pluck('id')->map(fn($id) => (int) $id)->all();
        $myProfIds = array_values(array_intersect(
            $user->success_roles()->pluck('boss_profession_id')->map(fn($id) => (int) $id)->all(),
            $activeProfIds
        ));

        // Tizimda birinchi tasdiq qachon bo'lgan — undan oldingi oylar "ma'lumot yo'q"
        $firstDates = array_filter([Success::min('month'), BossSuccess::min('month')]);
        $firstKey = $firstDates ? self::periodKey(min($firstDates)) : null;
        $currentKey = self::periodKey(Carbon::now('Asia/Tashkent'));

        $summarize = function (int $year) use ($orgIds, $careerOrgIds, $activeProfIds, $myProfIds, $firstKey, $currentKey) {
            $from = Carbon::create($year - 1, 12, 25)->startOfDay();
            $to = Carbon::create($year, 12, 24)->endOfDay();

            $career = [];
            Success::query()->without('user')->whereIn('organization_id', $orgIds)
                ->whereBetween('month', [$from, $to])->get(['organization_id', 'month'])
                ->each(function ($s) use (&$career) {
                    $career[self::periodKey($s->month)][(int) $s->organization_id] = true;
                });

            $boss = [];
            BossSuccess::query()->without('user')->whereIn('organization_id', $orgIds)
                ->whereBetween('month', [$from, $to])->get(['organization_id', 'boss_profession_id', 'month'])
                ->each(function ($s) use (&$boss) {
                    $boss[self::periodKey($s->month)][(int) $s->organization_id][(int) $s->boss_profession_id] = true;
                });

            $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', $year, $m);
                $state = $key > $currentKey ? 'future'
                    : ($key === $currentKey ? 'current'
                        : ($firstKey === null || $key < $firstKey ? 'nodata' : 'past'));

                $closed = 0;
                $mine = 0;
                foreach ($orgIds as $orgId) {
                    $careerDone = isset($career[$key][$orgId]);
                    $signed = $boss[$key][$orgId] ?? [];
                    $allBoss = count(array_diff($activeProfIds, array_keys($signed))) === 0;

                    if ($careerDone && $allBoss) {
                        $closed++;
                    }

                    $waitsMe = (!$careerDone && in_array($orgId, $careerOrgIds, true))
                        || ($careerDone && count(array_diff($myProfIds, array_keys($signed))) > 0);
                    if ($waitsMe) {
                        $mine++;
                    }
                }

                $months[] = [
                    'month' => $m,
                    'state' => $state,
                    'total' => $orgIds->count(),
                    'closed' => in_array($state, ['past', 'current']) ? $closed : 0,
                    'mine' => in_array($state, ['past', 'current']) ? $mine : 0,
                ];
            }

            return $months;
        };

        $months = $summarize($year);
        $prevYearMine = array_sum(array_column($summarize($year - 1), 'mine'));

        return [
            'year' => $year,
            'current' => $currentKey,
            'months' => $months,
            'prev_year_mine' => $prevYearMine,
        ];
    }

    public function successCurrentMonth(Request $request)
    {

        $role = $request->user()->organization_roles()
            ->where('organization_id', $request->organization_id)
            ->where('can_success', true)
            ->first();

        if (!$role) {
            abort(403, 'Sizda bu amalni bajarish uchun ruxsat yo\'q');
        }
        $date = Carbon::parse($request->date)->timezone('Asia/Tashkent');
        [$from, $to] = Helpers::resolveSuccessRange($date);

        $current = Success::where('organization_id', $request->organization_id)
            ->whereBetween('month', [$from, $to])
            ->first();

        if ($current) {
            $bossSigned = BossSuccess::where('organization_id', $request->organization_id)
                ->whereBetween('month', [$from, $to])
                ->exists();

            if ($bossSigned) {
                abort(422, 'Rahbarlar tasdiqlagan. Bekor qilish uchun avval ular tasdiqni bekor qilishi kerak');
            }

            return $current->delete();
        }

        return Success::create([
            'organization_id' => $request->organization_id,
            'month' => $date,
            'user_id' => $request->user()->id,
            'state' => 1
        ]);
    }
}
// 597 23 06