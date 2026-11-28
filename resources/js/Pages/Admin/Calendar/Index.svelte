<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { time } from '../../../lib/format.js';

    let { month, from, to, prev, next, today, events } = $props();

    const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
    const WEEK = ['пон', 'вто', 'сре', 'чет', 'пет', 'саб', 'нед'];

    const title = $derived(`${MONTHS[+month.slice(5, 7) - 1]} ${month.slice(0, 4)}`);

    // Every day in the grid, Monday-first, as YYYY-MM-DD (dates are built in UTC so DST never shifts a day).
    const days = $derived.by(() => {
        const out = [];
        const end = new Date(`${to}T00:00:00Z`);
        for (let d = new Date(`${from}T00:00:00Z`); d <= end; d.setUTCDate(d.getUTCDate() + 1)) {
            out.push(d.toISOString().slice(0, 10));
        }
        return out;
    });
    const byDay = $derived(Object.groupBy ? Object.groupBy(events, (e) => e.date) : events.reduce((acc, e) => ((acc[e.date] ??= []).push(e), acc), {}));

    const typeColor = {
        dj_set: 'border-amber/60 bg-amber/15',
        guest: 'border-brick/70 bg-brick/25',
        school: 'border-sky-500/50 bg-sky-500/15',
        listening: 'border-emerald-500/50 bg-emerald-500/15',
        market: 'border-fuchsia-500/50 bg-fuchsia-500/15',
        other: 'border-line bg-smoke',
    };

    const go = (mm) => router.get('/admin/calendar', { month: mm }, { preserveScroll: true });
    const create = (date) => router.visit(`/admin/events/create?date=${date}&from=calendar`);
    const edit = (e) => router.visit(`/admin/events/${e.slug}/edit?from=calendar`);
    const inMonth = (d) => d.slice(0, 7) === month;
</script>

<Admin title="Календар">
    {#snippet actions()}
        <Link href={`/admin/events/create?date=${today}&from=calendar`} class="btn-primary">+ Нов настан</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <button class="btn-ghost px-3!" onclick={() => go(prev)} aria-label="Претходен месец">←</button>
        <h2 class="min-w-44 text-center font-display text-xl capitalize">{title}</h2>
        <button class="btn-ghost px-3!" onclick={() => go(next)} aria-label="Следен месец">→</button>
        <button class="text-sm text-muted hover:text-cream" onclick={() => go(today.slice(0, 7))}>Денес</button>
        <span class="ml-auto hidden text-xs text-muted sm:inline">Клик на ден = нов настан · ● во живо стрим · ▶ снимка</span>
    </div>

    <div class="card overflow-hidden">
        <div class="hidden grid-cols-7 border-b border-line text-xs text-muted sm:grid">
            {#each WEEK as w}<div class="px-2 py-2 text-center uppercase">{w}</div>{/each}
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-7">
            {#each days as d (d)}
                {@const list = byDay[d] ?? []}
                <div
                    class="group relative min-h-16 border-b border-line p-1.5 sm:min-h-28 sm:border-r sm:[&:nth-child(7n)]:border-r-0 {inMonth(d) ? '' : 'hidden bg-ink/40 opacity-50 sm:block'}"
                    role="button"
                    tabindex="0"
                    onclick={() => create(d)}
                    onkeydown={(e) => e.key === 'Enter' && e.target === e.currentTarget && create(d)}
                    aria-label={`Нов настан на ${d}`}
                >
                    <div class="mb-1 flex items-center justify-between text-xs">
                        <span class="rounded-full px-1.5 py-0.5 {d === today ? 'bg-amber font-bold text-ink' : 'text-muted'}">
                            {+d.slice(8)}<span class="sm:hidden"> {MONTHS[+d.slice(5, 7) - 1].slice(0, 3)} · {WEEK[(new Date(`${d}T00:00:00Z`).getUTCDay() + 6) % 7]}</span>
                        </span>
                        <span class="text-amber opacity-0 group-hover:opacity-100">+</span>
                    </div>
                    <div class="space-y-1">
                        {#each list as e (e.id)}
                            <button
                                type="button"
                                class="block w-full rounded-md border px-1.5 py-1 text-left text-xs leading-tight hover:brightness-125 {typeColor[e.type] ?? typeColor.other} {e.is_published ? '' : 'border-dashed opacity-70'}"
                                onclick={(ev) => { ev.stopPropagation(); edit(e); }}
                                title={`${e.type_label}${e.is_published ? '' : ' · нацрт'}`}
                            >
                                <span class="text-muted">{time(e.starts_at)}</span>
                                {#if e.has_stream}<span class="text-red-400" title="Стрим во живо">●</span>{/if}
                                {#if e.has_video}<span class="text-glow" title="Има снимка">▶</span>{/if}
                                <span class="font-medium text-cream">{e.title}</span>
                                {#if e.djs.length}<span class="block truncate text-muted">{e.djs.join(' · ')}</span>{/if}
                            </button>
                        {/each}
                    </div>
                </div>
            {/each}
        </div>
    </div>
</Admin>
