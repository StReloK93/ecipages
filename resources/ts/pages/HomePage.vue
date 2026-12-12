<template>
   <!-- absolute: kartochkalar ko'p bo'lsa ham sahifa ekran balandligidan oshmaydi -->
   <div class="h-full relative">
      <section class="absolute inset-0 p-3 flex flex-col gap-3">
         <!-- Sarlavha + filtr -->
         <header class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <div class="flex items-baseline gap-2.5">
               <h1 class="text-xl font-bold text-gray-800">Bo'linmalar</h1>
               <span class="text-xs text-gray-500">
                  <span class="font-semibold text-gray-700"
                     >{{ monthNames[selected.month - 1] }} {{ selected.year }}</span
                  >
                  · {{ periodLabel }}
               </span>
               <i
                  class="pi pi-info-circle text-xs! text-gray-400 cursor-help"
                  v-tooltip.bottom="
                     'Har bir oy oldingi oyning 25-sanasidan shu oyning 24-sanasigacha hisoblanadi.\n\n1) Kareer masuli tasdiqlaydi\n2) Rahbarlar har bir kareerni alohida tasdiqlaydi\nHammasi tasdiqlasa — kareer yopiladi'
                  "
               ></i>
            </div>

            <nav class="flex flex-wrap gap-1.5 ml-auto">
               <button
                  v-for="tab in tabs"
                  :key="tab.key"
                  v-show="tab.key !== 'mine' || counts.mine > 0"
                  @click="filter = tab.key"
                  class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-full border transition-colors cursor-pointer"
                  :class="
                     filter === tab.key
                        ? 'bg-gray-900 border-gray-900 text-white'
                        : tab.key === 'mine'
                          ? 'bg-amber-50 border-amber-200 text-amber-800 hover:border-amber-400'
                          : 'bg-white border-gray-200 text-gray-600 hover:border-gray-400'
                  "
               >
                  <i v-if="tab.key === 'mine'" class="pi pi-bell text-[10px]!"></i>
                  {{ tab.label }}
                  <span class="tabular-nums opacity-70">{{ counts[tab.key] }}</span>
               </button>
            </nav>
         </header>

         <!-- Yil + 12 oy -->
         <div class="flex items-stretch gap-2">
            <div
               class="flex flex-col items-center justify-center rounded-xl bg-white border border-gray-200 px-1 shrink-0"
            >
               <button
                  class="year-btn"
                  :disabled="viewYear >= maxYear"
                  @click="changeYear(viewYear + 1)"
                  aria-label="Keyingi yil"
               >
                  <i class="pi pi-chevron-up text-[10px]!"></i>
               </button>
               <span class="text-sm font-bold text-gray-800 tabular-nums leading-5">{{ viewYear }}</span>
               <button
                  class="year-btn relative"
                  @click="changeYear(viewYear - 1)"
                  aria-label="Oldingi yil"
                  v-tooltip.bottom="
                     summary?.prev_year_mine
                        ? `${viewYear - 1}-yilda sizdan ${summary.prev_year_mine} ta tasdiq qolgan`
                        : ''
                  "
               >
                  <i class="pi pi-chevron-down text-[10px]!"></i>
                  <span
                     v-if="summary?.prev_year_mine"
                     class="absolute -right-0.5 top-0 w-1.5 h-1.5 rounded-full bg-red-500"
                  ></span>
               </button>
            </div>

            <div class="flex-1 grid grid-cols-6 xl:grid-cols-12 gap-1.5">
               <button
                  v-for="m in monthChips"
                  :key="m.month"
                  :disabled="m.state === 'future'"
                  @click="selectMonth(viewYear, m.month)"
                  class="month-chip"
                  :class="[
                     m.isSelected
                        ? 'bg-gray-900 border-gray-900 text-white'
                        : m.state === 'future'
                          ? 'bg-white/50 border-gray-100 text-gray-300 cursor-default'
                          : 'bg-white border-gray-200 text-gray-700 hover:border-gray-400 cursor-pointer',
                     { 'ring-2 ring-amber-300 ring-offset-1': m.state === 'current' && !m.isSelected },
                  ]"
                  v-tooltip.bottom="m.tip"
               >
                  <span class="flex items-center justify-between gap-1">
                     <span class="text-xs font-semibold truncate">{{ monthNames[m.month - 1] }}</span>
                     <span
                        v-if="m.mine"
                        class="text-[10px] font-bold leading-4 min-w-4 px-1 rounded-full text-white"
                        :class="m.state === 'current' ? 'bg-amber-500' : 'bg-red-500'"
                        >{{ m.mine }}</span
                     >
                     <span v-else-if="m.state === 'current'" class="text-[9px] uppercase tracking-wide opacity-70"
                        >hozir</span
                     >
                  </span>
                  <span class="text-[10px] tabular-nums opacity-60 truncate">{{ m.range }}</span>
                  <span class="flex items-center gap-1.5">
                     <span
                        class="flex-1 h-1 rounded-full overflow-hidden"
                        :class="m.isSelected ? 'bg-white/20' : 'bg-gray-100'"
                     >
                        <span
                           class="block h-full rounded-full"
                           :class="m.closed === m.total && m.total ? 'bg-green-500' : 'bg-amber-400'"
                           :style="{ width: m.total ? `${(m.closed / m.total) * 100}%` : '0%' }"
                        ></span>
                     </span>
                     <span class="text-[10px] tabular-nums opacity-70">
                        {{ m.state === "future" || m.state === "nodata" ? "—" : `${m.closed}/${m.total}` }}
                     </span>
                  </span>
               </button>
            </div>
         </div>

         <!-- Qolib ketgan tasdiqlar -->
         <div
            v-if="leftovers.length"
            class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-red-700 bg-red-50 border border-red-100 rounded-lg px-3 py-1.5"
         >
            <i class="pi pi-exclamation-circle text-xs!"></i>
            <span>Oldingi oylarda sizdan tasdiq qolib ketgan:</span>
            <button
               v-for="l in leftovers"
               :key="l.key"
               @click="l.action()"
               class="font-semibold underline underline-offset-2 hover:text-red-900 cursor-pointer"
            >
               {{ l.label }} ({{ l.count }})
            </button>
         </div>

         <!-- Kartochkalar -->
         <div class="flex-1 min-h-0 overflow-auto -mx-1 px-1">
            <div v-if="isFirstLoading" class="cards">
               <div
                  v-for="i in 12"
                  :key="i"
                  class="h-44 rounded-xl bg-white border border-gray-200 animate-pulse"
               ></div>
            </div>

            <div
               v-else-if="filtered.length === 0"
               class="h-full flex flex-col items-center justify-center text-sm text-gray-500 gap-2"
            >
               <i class="pi pi-inbox text-2xl! text-gray-300"></i>
               Bu bo'limda kareer yo'q
            </div>

            <div v-else class="cards">
               <article
                  v-for="item in filtered"
                  :key="item.org.id"
                  class="rounded-xl bg-white border p-2.5 flex flex-col gap-1.5"
                  :class="item.status === 'closed' ? 'border-green-300' : 'border-gray-200'"
               >
                  <!-- Bosh qism -->
                  <div class="flex items-center gap-1.5 min-w-0">
                     <h3 class="font-bold text-gray-800 shrink-0">{{ item.org.short_name }}</h3>
                     <span class="text-[11px] text-gray-400 truncate flex-1" :title="item.org.name">
                        {{ item.org.name }}
                     </span>
                     <RouterLink
                        :to="{ name: 'organization', params: { id: item.org.id } }"
                        class="icon-btn"
                        v-tooltip.top="'Ko\'rish'"
                        aria-label="Ko'rish"
                     >
                        <i class="pi pi-eye text-xs!"></i>
                     </RouterLink>
                     <RouterLink
                        v-if="item.org.can_change"
                        :to="{ name: 'guide', params: { organization_id: item.org.id } }"
                        class="icon-btn"
                        v-tooltip.top="'Ma\'lumotnoma'"
                        aria-label="Ma'lumotnoma"
                     >
                        <i class="pi pi-book text-xs!"></i>
                     </RouterLink>
                  </div>

                  <!-- Holat + progress -->
                  <div class="flex items-center gap-2">
                     <span class="status-pill" :class="statusMeta[item.status].class">
                        {{ statusMeta[item.status].label }}
                     </span>
                     <div class="flex-1 h-1 rounded-full bg-gray-100 overflow-hidden">
                        <div
                           class="h-full rounded-full transition-all duration-500"
                           :class="item.status === 'closed' ? 'bg-green-500' : 'bg-amber-400'"
                           :style="{ width: `${(item.done / item.total) * 100}%` }"
                        ></div>
                     </div>
                     <span class="text-[11px] text-gray-500 tabular-nums">{{ item.done }}/{{ item.total }}</span>
                  </div>

                  <!-- 1) Kareer masuli -->
                  <div
                     class="row"
                     :class="{ 'row-mine': item.careerCanAct && !item.careerSuccess }"
                     v-tooltip.top="item.careerSuccess ? signedTip('Kareer masuli', item.careerSuccess) : ''"
                  >
                     <StateIcon :state="item.careerSuccess ? 'done' : 'pending'" />
                     <span class="row-label font-semibold">Kareer masuli</span>
                     <span v-if="item.careerSuccess" class="row-signer">{{ item.careerSuccess.user.name }}</span>
                     <template v-if="item.careerCanAct">
                        <button
                           v-if="!item.careerSuccess"
                           class="btn-approve"
                           :disabled="!!loadingKey"
                           @click="toggleCareer(item)"
                        >
                           <i v-if="loadingKey === careerKey(item.org)" class="pi pi-spin pi-spinner text-[10px]!"></i>
                           <template v-else>Tasdiqlash</template>
                        </button>
                        <span
                           v-else
                           v-tooltip.top="item.bossDone > 0 ? 'Avval rahbarlar bekor qilishi kerak' : 'Bekor qilish'"
                        >
                           <button
                              class="btn-cancel"
                              :disabled="!!loadingKey || item.bossDone > 0"
                              @click="toggleCareer(item)"
                              aria-label="Bekor qilish"
                           >
                              <i
                                 class="text-[10px]!"
                                 :class="loadingKey === careerKey(item.org) ? 'pi pi-spin pi-spinner' : 'pi pi-times'"
                              ></i>
                           </button>
                        </span>
                     </template>
                  </div>

                  <!-- 2) Rahbarlar -->
                  <div
                     v-if="item.bosses.length"
                     class="flex flex-col gap-0.5 border-t border-dashed border-gray-200 pt-1.5"
                  >
                     <div
                        v-for="boss in item.bosses"
                        :key="boss.profession.id"
                        class="row"
                        :class="{
                           'opacity-45': boss.state === 'locked',
                           'row-mine': boss.canAct && !boss.success,
                        }"
                        v-tooltip.top="bossTip(boss)"
                     >
                        <StateIcon :state="boss.state" />
                        <span class="row-label">{{ boss.profession.name }}</span>
                        <span v-if="boss.success" class="row-signer">{{ boss.success.user.name }}</span>
                        <template v-if="boss.canAct">
                           <button
                              v-if="!boss.success"
                              class="btn-approve"
                              :disabled="!!loadingKey"
                              @click="toggleBoss(item, boss)"
                           >
                              <i
                                 v-if="loadingKey === bossKey(item.org, boss.profession)"
                                 class="pi pi-spin pi-spinner text-[10px]!"
                              ></i>
                              <template v-else>Tasdiqlash</template>
                           </button>
                           <button
                              v-else
                              class="btn-cancel"
                              :disabled="!!loadingKey"
                              @click="toggleBoss(item, boss)"
                              aria-label="Bekor qilish"
                           >
                              <i
                                 class="text-[10px]!"
                                 :class="
                                    loadingKey === bossKey(item.org, boss.profession)
                                       ? 'pi pi-spin pi-spinner'
                                       : 'pi pi-times'
                                 "
                              ></i>
                           </button>
                        </template>
                     </div>
                  </div>
               </article>
            </div>
         </div>
      </section>
   </div>
</template>

<script setup lang="ts">
import moment from "moment";
import { computed, defineComponent, h, onMounted, ref } from "vue";
import { useToast } from "primevue/usetoast";
import { useConfirm } from "primevue/useconfirm";
import OrganizationRepo from "../repositories/OrganizationRepo";
import { useFetchDecorator } from "@/modules/useFetch";
import { IBossProfession, IBossSuccess, IOrganization, IYearSummary } from "@/Interfaces";
import BossProfession from "@/repositories/BossProfessionRepo";

type StepState = "done" | "pending" | "locked";
type Status = "open" | "waiting" | "closed";
type FilterKey = "all" | "mine" | "open" | "closed";

interface BossRow {
   profession: IBossProfession;
   success?: IBossSuccess;
   state: StepState;
   canAct: boolean;
}

interface OrgView {
   org: IOrganization;
   careerSuccess: any;
   careerCanAct: boolean;
   bosses: BossRow[];
   bossDone: number;
   bossTotal: number;
   done: number;
   total: number;
   status: Status;
   mine: boolean;
}

// Holat belgisi: bajarilgan / kutilmoqda / qulflangan
const StateIcon = defineComponent({
   props: { state: { type: String as () => StepState, required: true } },
   setup(props) {
      return () => {
         if (props.state === "done")
            return h("span", { class: "state-icon bg-green-500 text-white" }, [
               h("i", { class: "pi pi-check text-[8px]!" }),
            ]);
         if (props.state === "locked")
            return h("span", { class: "state-icon bg-gray-100 text-gray-400" }, [
               h("i", { class: "pi pi-lock text-[8px]!" }),
            ]);
         return h("span", { class: "state-icon border-[1.5px] border-dashed border-gray-300" });
      };
   },
});

const toast = useToast();
const confirm = useConfirm();
const filter = ref<FilterKey>("all");
const loadingKey = ref("");

const monthNames = [
   "Yanvar",
   "Fevral",
   "Mart",
   "Aprel",
   "May",
   "Iyun",
   "Iyul",
   "Avgust",
   "Sentabr",
   "Oktabr",
   "Noyabr",
   "Dekabr",
];

// Bugun qaysi hisobot oyiga tegishli: 25-sanadan boshlab keyingi oy
function currentPeriod() {
   const today = moment();
   const p = today.date() >= 25 ? today.clone().add(1, "month") : today;
   return { year: p.year(), month: p.month() + 1 };
}

const maxYear = currentPeriod().year;
const selected = ref(currentPeriod());
const viewYear = ref(selected.value.year);

// Backendga yuboriladigan sana: tanlangan oyning 10-sanasi (25 dan kichik => shu oyning davri)
const month = computed(() => new Date(selected.value.year, selected.value.month - 1, 10));

const {
   data: organizations,
   execute: executeOrganization,
   isFirstLoading,
} = useFetchDecorator<IOrganization[]>(OrganizationRepo.aviable);
const { data: bossProfession, execute: executeBossProfession } = useFetchDecorator<IBossProfession[]>(
   BossProfession.aviableBossProfessions,
);
const { data: summary, execute: executeSummary } = useFetchDecorator<IYearSummary>(OrganizationRepo.yearSummary);

function rangeOf(year: number, m: number) {
   const to = moment({ year, month: m - 1, date: 24 });
   const from = to.clone().subtract(1, "month").date(25);
   return { from, to };
}

const monthChips = computed(() =>
   monthNames.map((_, i) => {
      const m = i + 1;
      const info = summary.value?.year === viewYear.value ? summary.value.months[i] : undefined;
      const { from, to } = rangeOf(viewYear.value, m);
      const state = info?.state ?? (viewYear.value > maxYear ? "future" : "nodata");
      const mine = info?.mine ?? 0;
      let tip = `${monthNames[i]} ${viewYear.value}: ${from.format("DD.MM.YYYY")} — ${to.format("DD.MM.YYYY")}`;
      if (info && (state === "past" || state === "current")) tip += `\nYopilgan: ${info.closed}/${info.total}`;
      if (mine) tip += `\nSizdan kutilmoqda: ${mine}`;
      return {
         month: m,
         state,
         mine,
         closed: info?.closed ?? 0,
         total: info?.total ?? 0,
         range: `${from.format("DD.MM")}–${to.format("DD.MM")}`,
         tip,
         isSelected: selected.value.year === viewYear.value && selected.value.month === m,
      };
   }),
);

// Tanlangan oydan tashqari, o'tgan oylarda qolib ketgan tasdiqlar
const leftovers = computed(() => {
   const list: { key: string; label: string; count: number; action: () => void }[] = [];
   const s = summary.value;
   if (!s || s.year !== viewYear.value) return list;
   if (s.prev_year_mine) {
      list.push({
         key: "prev",
         label: `${s.year - 1}-yil`,
         count: s.prev_year_mine,
         action: () => changeYear(s.year - 1, true),
      });
   }
   s.months.forEach((m) => {
      const isSelected = selected.value.year === s.year && selected.value.month === m.month;
      if (m.state === "past" && m.mine && !isSelected) {
         list.push({
            key: `${s.year}-${m.month}`,
            label: monthNames[m.month - 1],
            count: m.mine,
            action: () => selectMonth(s.year, m.month),
         });
      }
   });
   return list;
});

async function changeYear(year: number, pickLeftover = false) {
   if (year > maxYear) return;
   viewYear.value = year;
   const res = await executeSummary(year);
   if (pickLeftover) {
      const last = [...(res?.data?.months ?? [])].reverse().find((m: any) => m.state === "past" && m.mine);
      if (last) selectMonth(year, last.month);
   }
}

function selectMonth(year: number, m: number) {
   selected.value = { year, month: m };
   viewYear.value = year;
   if (summary.value?.year !== year) executeSummary(year);
   executeOrganization(month.value);
   executeBossProfession(month.value);
}

const statusMeta: Record<Status, { label: string; class: string }> = {
   open: { label: "Yopilmagan", class: "bg-gray-100 text-gray-600" },
   waiting: { label: "Jarayonda", class: "bg-amber-50 text-amber-700" },
   closed: { label: "Yopilgan", class: "bg-green-50 text-green-700" },
};

const tabs: { key: FilterKey; label: string }[] = [
   { key: "all", label: "Hammasi" },
   { key: "mine", label: "Mendan kutilmoqda" },
   { key: "open", label: "Yopilmagan" },
   { key: "closed", label: "Yopilgan" },
];

const periodLabel = computed(() => {
   const { from, to } = rangeOf(selected.value.year, selected.value.month);
   return `${from.format("DD.MM.YYYY")} — ${to.format("DD.MM.YYYY")}`;
});

const views = computed<OrgView[]>(() => {
   const professions = bossProfession.value ?? [];

   return (organizations.value ?? []).map((org) => {
      const careerSuccess = org.success[0];

      const bosses: BossRow[] = professions
         .map((profession) => {
            const success = org.boss_success?.find((s) => s.boss_profession_id === profession.id);
            const state: StepState = success ? "done" : careerSuccess ? "pending" : "locked";
            const canAct = !!profession.can_success && (!!success || (!!careerSuccess && profession.is_active));
            return { profession, success, state, canAct };
         })
         // o'chirilgan (faol emas) qo'l qo'yuvchi faqat shu kareerga imzosi bo'lsa ko'rinadi
         .filter((b) => b.profession.is_active || b.success);

      const bossDone = bosses.filter((b) => b.success).length;
      const bossTotal = bosses.length;
      const done = (careerSuccess ? 1 : 0) + bossDone;
      const total = 1 + bossTotal;

      const status: Status = !careerSuccess ? "open" : bossDone >= bossTotal ? "closed" : "waiting";
      const careerCanAct = !!org.can_success;
      const mine = (careerCanAct && !careerSuccess) || bosses.some((b) => b.canAct && !b.success);

      return { org, careerSuccess, careerCanAct, bosses, bossDone, bossTotal, done, total, status, mine };
   });
});

const counts = computed<Record<FilterKey, number>>(() => ({
   all: views.value.length,
   mine: views.value.filter((v) => v.mine).length,
   open: views.value.filter((v) => v.status !== "closed").length,
   closed: views.value.filter((v) => v.status === "closed").length,
}));

const filtered = computed(() => {
   switch (filter.value) {
      case "mine":
         return views.value.filter((v) => v.mine);
      case "open":
         return views.value.filter((v) => v.status !== "closed");
      case "closed":
         return views.value.filter((v) => v.status === "closed");
      default:
         return views.value;
   }
});

function signedTip(label: string, success: { user: { name: string }; created_at: string }) {
   return `${label}\n${success.user.name}\n${moment(success.created_at).format("DD.MM.YYYY HH:mm")}`;
}

function bossTip(boss: BossRow) {
   if (boss.success) return signedTip(boss.profession.name, boss.success);
   if (boss.state === "locked") return `${boss.profession.name}\nAvval kareer masuli tasdiqlashi kerak`;
   if (boss.canAct) return `${boss.profession.name}\nSizning tasdig'ingiz kutilmoqda`;
   return `${boss.profession.name}\nKutilmoqda`;
}

function careerKey(org: IOrganization) {
   return `c-${org.id}`;
}

function bossKey(org: IOrganization, profession: IBossProfession) {
   return `b-${org.id}-${profession.id}`;
}

function showError(err: any) {
   toast.add({
      severity: "warn",
      summary: "Bajarilmadi",
      detail: err?.response?.data?.message || "Xatolik yuz berdi",
      life: 5000,
   });
}

function askCancel(message: string, accept: () => void) {
   confirm.require({
      header: "Tasdiqni bekor qilish",
      message,
      rejectProps: { label: "Yo'q", severity: "secondary", outlined: true },
      acceptProps: { label: "Ha, bekor qilish", severity: "danger" },
      accept,
   });
}

async function run(key: string, request: () => Promise<any>, successText: string) {
   if (loadingKey.value) return;
   loadingKey.value = key;
   try {
      await request();
      await executeOrganization(month.value);
      executeSummary(viewYear.value);
      toast.add({ severity: "success", summary: successText, life: 2500 });
   } catch (err) {
      showError(err);
   } finally {
      loadingKey.value = "";
   }
}

function toggleCareer(item: OrgView) {
   const send = () =>
      run(
         careerKey(item.org),
         () => OrganizationRepo.successCurrentMonth({ organization_id: item.org.id, date: month.value }),
         item.careerSuccess ? "Tasdiq bekor qilindi" : `${item.org.short_name} tasdiqlandi`,
      );

   if (item.careerSuccess) askCancel(`${item.org.short_name} — kareer masuli tasdig'ini bekor qilasizmi?`, send);
   else send();
}

function toggleBoss(item: OrgView, boss: BossRow) {
   const send = () =>
      run(
         bossKey(item.org, boss.profession),
         () =>
            BossProfession.successCurrentMonth({
               boss_profession_id: boss.profession.id,
               organization_id: item.org.id,
               date: month.value,
            }),
         boss.success ? "Tasdiq bekor qilindi" : `${item.org.short_name} tasdiqlandi`,
      );

   if (boss.success) askCancel(`${item.org.short_name} — "${boss.profession.name}" tasdig'ini bekor qilasizmi?`, send);
   else send();
}

onMounted(() => {
   selectMonth(selected.value.year, selected.value.month);
});
</script>

<style scoped>
@reference "tailwindcss";

/* Ekran kengligiga qarab ustunlar soni o'zi tanlanadi */
.cards {
   @apply grid gap-2.5 items-start;
   grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
}
.month-chip {
   @apply flex flex-col gap-0.5 rounded-xl border px-2 py-1.5 text-left transition-colors min-w-0;
}
.year-btn {
   @apply inline-flex items-center justify-center w-7 h-5 rounded text-gray-400 hover:bg-gray-100 hover:text-gray-700 cursor-pointer disabled:opacity-30 disabled:cursor-default disabled:hover:bg-transparent;
}
.status-pill {
   @apply text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded whitespace-nowrap;
}
.icon-btn {
   @apply inline-flex items-center justify-center w-6 h-6 rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-700 shrink-0;
}
.row {
   @apply flex items-center gap-2 h-7 -mx-1 px-1 rounded-md text-xs;
}
.row-mine {
   @apply bg-amber-50 ring-1 ring-amber-200;
}
.row-label {
   @apply flex-1 min-w-0 truncate text-gray-700;
}
.row-signer {
   @apply max-w-[45%] truncate text-[11px] text-gray-400;
}
.btn-approve {
   @apply inline-flex items-center justify-center h-5.5 min-w-17 px-2 rounded-md bg-gray-900 text-white text-[11px] font-medium shrink-0 cursor-pointer hover:bg-gray-700 disabled:opacity-60 disabled:cursor-default;
}
.btn-cancel {
   @apply inline-flex items-center justify-center w-5.5 h-5.5 rounded-md text-gray-400 shrink-0 cursor-pointer hover:bg-red-50 hover:text-red-600 disabled:opacity-40 disabled:cursor-default disabled:hover:bg-transparent disabled:hover:text-gray-400;
}
:deep(.state-icon) {
   @apply inline-flex items-center justify-center w-4 h-4 rounded-full shrink-0;
}
</style>
