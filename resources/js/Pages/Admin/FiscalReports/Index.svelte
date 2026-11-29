<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd, dmy } from '../../../lib/format.js';

    let { month, prev, next, today, days, rates, totals, openingDate } = $props();

    const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
    const WD = ['', 'пон', 'вто', 'сре', 'чет', 'пет', 'саб', 'нед'];
    const title = $derived(`${MONTHS[+month.slice(5, 7) - 1]} ${month.slice(0, 4)}`);
    const max = $derived(Math.max(1, ...days.map((d) => +(d.report?.total ?? 0))));
    const go = (m) => router.get('/admin/fiscal', { month: m }, { preserveScroll: true });

    let selected = $state([]);
    let depositDate = $state(new Date().toISOString().slice(0, 10));
    const selectable = $derived(days.filter((d) => d.report && !d.report.deposited_at && +d.report.cash > 0));
    const selectedCash = $derived(days.filter((d) => d.report && selected.includes(d.report.id)).reduce((s, d) => s + +d.report.cash, 0));
    function deposit() {
        router.post('/admin/fiscal/deposit', { ids: selected, deposited_at: depositDate }, { preserveScroll: true, onSuccess: () => (selected = []) });
    }
</script>

<Admin title="Фискална каса">
    {#snippet actions()}
        <Link href={`/admin/fiscal/create?date=${today}`} class="btn-primary">+ Промет за денес</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <button class="btn-ghost px-3!" onclick={() => go(prev)} aria-label="Претходен месец">←</button>
        <h2 class="min-w-40 text-center font-display text-lg capitalize">{title}</h2>
        <button class="btn-ghost px-3!" onclick={() => go(next)} aria-label="Следен месец">→</button>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs text-muted">Промет во месецот</p>
            <p class="mt-1 font-display text-2xl text-glow">{mkd(totals.total)}</p>
            <p class="text-xs text-muted">ДДВ {mkd(totals.total_vat)} · {totals.days} дена</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-muted">Просек по ден</p>
            <p class="mt-1 font-display text-2xl">{mkd(totals.average)}</p>
            {#if totals.best}<p class="text-xs text-muted">најдобар {dmy(totals.best.date)} · {mkd(totals.best.total)}</p>{/if}
        </div>
        <div class="card p-4">
            <p class="text-xs text-muted">Кеш / картичка</p>
            <p class="flex justify-between text-sm"><span>Кеш</span><span>{mkd(totals.cash)}</span></p>
            <p class="flex justify-between text-sm"><span>Картичка</span><span>{mkd(totals.card)}</span></p>
            <p class="mt-1 flex justify-between text-xs {totals.notDeposited ? 'text-glow' : 'text-muted'}"><span>Неуплатен кеш (вкупно)</span><span class="whitespace-nowrap">{mkd(totals.notDeposited)}</span></p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-muted">Промет − набавки во месецот</p>
            <p class="mt-1 font-display text-2xl {totals.total - totals.purchases < 0 ? 'text-red-300' : ''}">{mkd(totals.total - totals.purchases)}</p>
            <p class="text-xs text-muted">набавки {mkd(totals.purchases)}</p>
        </div>
    </div>

    {#if totals.missing}
        <p class="mb-3 rounded-xl border border-red-400/40 bg-red-500/10 px-4 py-2 text-sm text-red-200">Недостасува дневен промет за {totals.missing} {totals.missing === 1 ? 'ден' : 'дена'} (означени подолу).</p>
    {/if}

    {#if selected.length}
        <div class="mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-amber/40 bg-amber/10 px-4 py-2 text-sm">
            <span>Кеш за уплата: {mkd(selectedCash)} ({selected.length} дена)</span>
            <div class="w-44"><DatePicker class="py-1.5!" bind:value={depositDate} aria-label="Датум на уплата" /></div>
            <button class="btn-primary py-1.5!" onclick={deposit}>Запиши уплата во банка</button>
            <button class="text-muted hover:text-cream" onclick={() => (selected = [])}>Откажи</button>
        </div>
    {/if}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="w-8 px-3 py-3"></th>
                    <th class="px-3 py-3 font-medium">Ден</th>
                    <th class="px-3 py-3 text-right font-medium">Промет</th>
                    <th class="hidden w-1/4 px-3 py-3 lg:table-cell"></th>
                    {#each rates as r}<th class="hidden px-3 py-3 text-right font-medium md:table-cell">{r}%</th>{/each}
                    <th class="hidden px-3 py-3 text-right font-medium sm:table-cell">ДДВ</th>
                    <th class="hidden px-3 py-3 text-right font-medium sm:table-cell">Кеш / картичка</th>
                    <th class="px-3 py-3 font-medium">Банка</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each days as d (d.date)}
                    {@const r = d.report}
                    {@const isMissing = !r && d.date <= today && d.date >= openingDate}
                    <tr class="{d.date === today ? 'bg-amber/5' : ''} {d.date > today ? 'opacity-50' : ''}">
                        <td class="px-3 py-2">
                            {#if r && selectable.includes(d)}<input type="checkbox" class="size-4 accent-amber" value={r.id} bind:group={selected} aria-label="Избери за уплата" />{/if}
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <Link href={`/admin/fiscal/${r ? r.id + '/edit' : 'create?date=' + d.date}`} class="hover:text-glow">
                                <span class="inline-block w-8 text-muted">{WD[d.weekday]}</span>{dmy(d.date).slice(0, 5)}
                            </Link>
                            {#if r?.z_number}<span class="ml-1 text-xs text-muted">Z {r.z_number}</span>{/if}
                        </td>
                        {#if r}
                            <td class="px-3 py-2 text-right font-medium whitespace-nowrap">{mkd(r.total)}</td>
                            <td class="hidden px-3 py-2 lg:table-cell"><div class="h-2 rounded-full bg-amber/70" style={`width:${(+r.total / max) * 100}%`}></div></td>
                            {#each rates as rate}<td class="hidden px-3 py-2 text-right text-muted md:table-cell">{+r[`turnover_${rate}`] ? mkd(r[`turnover_${rate}`]) : '—'}</td>{/each}
                            <td class="hidden px-3 py-2 text-right text-muted sm:table-cell">{mkd(r.total_vat)}</td>
                            <td class="hidden px-3 py-2 text-right text-xs whitespace-nowrap text-muted sm:table-cell">{r.cash != null ? mkd(r.cash) : '—'}<br />{r.card != null ? mkd(r.card) : '—'}</td>
                            <td class="px-3 py-2 text-xs whitespace-nowrap">{#if r.deposited_at}<span class="text-emerald-300">уплатено {dmy(r.deposited_at).slice(0, 5)}</span>{:else if +r.cash}<span class="text-glow">не</span>{/if}</td>
                        {:else}
                            <td colspan={5 + rates.length} class="px-3 py-2 text-xs">
                                {#if isMissing}<Link href={`/admin/fiscal/create?date=${d.date}`} class="text-red-300 hover:text-red-200">недостасува · внеси</Link>{:else}<span class="text-muted">—</span>{/if}
                            </td>
                        {/if}
                    </tr>
                {/each}
            </tbody>
            <tfoot class="border-t border-line font-medium">
                <tr>
                    <td></td>
                    <td class="px-3 py-3">Вкупно</td>
                    <td class="px-3 py-3 text-right whitespace-nowrap text-glow">{mkd(totals.total)}</td>
                    <td class="hidden lg:table-cell"></td>
                    {#each rates as rate}<td class="hidden px-3 py-3 text-right whitespace-nowrap md:table-cell">{mkd(totals.byRate[rate].turnover)}</td>{/each}
                    <td class="hidden px-3 py-3 text-right whitespace-nowrap sm:table-cell">{mkd(totals.total_vat)}</td>
                    <td class="hidden sm:table-cell"></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</Admin>
