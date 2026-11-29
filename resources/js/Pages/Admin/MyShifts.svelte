<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../Layouts/Admin.svelte';

    let { employee, week, prev, next, today, days, shifts, events, positions } = $props();

    const WD = ['Понеделник', 'Вторник', 'Среда', 'Четврток', 'Петок', 'Сабота', 'Недела'];
    const MS = ['јан', 'фев', 'мар', 'апр', 'мај', 'јун', 'јул', 'авг', 'сеп', 'окт', 'ное', 'дек'];
    const dayLabel = (d) => `${+d.slice(8)} ${MS[+d.slice(5, 7) - 1]}`;
    const go = (w) => router.get('/admin/my-shifts', { week: w }, { preserveScroll: true });
    const hours = (s) => {
        const [a, b] = [s.start, s.end].map((t) => +t.slice(0, 2) * 60 + +t.slice(3));
        return ((b - a + 1440) % 1440) / 60;
    };
    const total = $derived(shifts.reduce((t, s) => t + hours(s), 0));
</script>

<Admin title="Мои смени">
    {#snippet actions()}
        <Link href="/admin/notifications" class="btn-ghost">Известувања</Link>
    {/snippet}

    {#if !employee}
        <div class="card p-6 text-muted">Оваа најава не е поврзана со вработен, па нема смени за прикажување.</div>
    {:else}
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <button class="btn-ghost px-3!" onclick={() => go(prev)} aria-label="Претходна недела">←</button>
            <h2 class="min-w-44 text-center font-display text-lg">{dayLabel(days[0])} – {dayLabel(days[6])}</h2>
            <button class="btn-ghost px-3!" onclick={() => go(next)} aria-label="Следна недела">→</button>
            <button class="text-sm text-muted hover:text-cream" onclick={() => go(today)}>Оваа недела</button>
            <span class="ml-auto text-sm text-muted">{shifts.length} смени · {total.toLocaleString('mk-MK')} ч</span>
        </div>

        <div class="space-y-2">
            {#each days as d, i}
                {@const mine = shifts.filter((s) => s.date === d)}
                {@const evs = events.filter((e) => e.date === d)}
                <div class="card flex flex-wrap items-center gap-x-6 gap-y-2 p-4 {d === today ? 'ring-1 ring-amber' : ''} {mine.length ? '' : 'opacity-60'}">
                    <div class="w-32">
                        <p class="font-semibold">{WD[i]}</p>
                        <p class="text-sm text-muted">{dayLabel(d)}</p>
                    </div>
                    <div class="flex-1">
                        {#each mine as s}
                            <p class="font-display text-lg text-glow">{s.start} – {s.end}
                                {#if s.position}<span class="ml-2 font-sans text-sm text-muted">{positions[s.position]}</span>{/if}
                            </p>
                            {#if s.notes}<p class="text-sm text-muted">{s.notes}</p>{/if}
                        {:else}
                            <p class="text-muted">Слободен ден</p>
                        {/each}
                    </div>
                    {#each evs as e}
                        <span class="rounded-full bg-smoke px-3 py-1 text-xs text-cream">{e.time} · {e.title}</span>
                    {/each}
                </div>
            {/each}
        </div>
    {/if}
</Admin>
