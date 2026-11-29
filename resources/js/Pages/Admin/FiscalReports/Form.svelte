<script>
    import { useForm, Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd, fullDate } from '../../../lib/format.js';

    let { report, date, rates } = $props();

    const init = { date: report?.date ?? date, z_number: report?.z_number ?? '', cash: report?.cash ?? '', card: report?.card ?? '', deposited_at: report?.deposited_at ?? '', notes: report?.notes ?? '' };
    for (const r of rates) {
        init[`turnover_${r}`] = report?.[`turnover_${r}`] ?? '';
        init[`vat_${r}`] = report?.[`vat_${r}`] ?? '';
    }
    const form = useForm(init);

    const vatFromGross = (g, r) => Math.round(((+g || 0) * r) / (100 + r) * 100) / 100;
    const total = $derived(rates.reduce((s, r) => s + (+form[`turnover_${r}`] || 0), 0));
    const totalVat = $derived(rates.reduce((s, r) => s + (form[`vat_${r}`] === '' ? vatFromGross(form[`turnover_${r}`], r) : +form[`vat_${r}`] || 0), 0));
    const split = $derived((+form.cash || 0) + (+form.card || 0));
    const splitOff = $derived(form.cash !== '' && form.card !== '' && Math.abs(split - total) > 0.5);

    // Typing the card total fills cash as the remainder (and the other way round).
    function fillRest(field) {
        const other = field === 'cash' ? 'card' : 'cash';
        if (form[field] === '' && form[other] !== '' && total) form[field] = Math.max(0, Math.round((total - +form[other]) * 100) / 100);
    }

    function submit(e) {
        e.preventDefault();
        report ? form.put(`/admin/fiscal/${report.id}`) : form.post('/admin/fiscal');
    }
    function remove() {
        if (confirm('Да се избрише дневниот промет?')) router.delete(`/admin/fiscal/${report.id}`);
    }
</script>

<Admin title={report ? 'Уреди дневен промет' : 'Дневен промет (Z извештај)'}>
    <form onsubmit={submit} class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <div class="card space-y-6 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="date">Датум</label>
                    <DatePicker id="date" bind:value={form.date} />
                    {#if form.date}<p class="mt-1 text-xs text-muted capitalize">{fullDate(form.date + 'T12:00:00')}</p>{/if}
                    {#if form.errors.date}<p class="error">{form.errors.date}</p>{/if}
                </div>
                <div>
                    <label class="label" for="z_number">Број на Z извештај <span class="text-muted/60">(по избор)</span></label>
                    <input id="z_number" class="field" bind:value={form.z_number} />
                </div>
            </div>

            <div>
                <p class="label">Промет по даночна стапка (со ДДВ, како на Z извештајот)</p>
                <div class="overflow-hidden rounded-xl border border-line">
                    <div class="grid grid-cols-[4rem_1fr_1fr] gap-3 border-b border-line bg-smoke/50 px-4 py-2 text-xs text-muted">
                        <span>Стапка</span><span>Промет</span><span>ДДВ <span class="text-muted/60">(празно = пресметај)</span></span>
                    </div>
                    {#each rates as r}
                        <div class="grid grid-cols-[4rem_1fr_1fr] items-center gap-3 border-b border-line px-4 py-2 last:border-b-0">
                            <span class="font-display text-lg">{r}%</span>
                            <input type="number" step="0.01" min="0" inputmode="decimal" class="field" aria-label={`Промет ${r}%`} bind:value={form[`turnover_${r}`]} />
                            <input type="number" step="0.01" min="0" inputmode="decimal" class="field" aria-label={`ДДВ ${r}%`} placeholder={r && form[`turnover_${r}`] ? String(vatFromGross(form[`turnover_${r}`], r)) : '0'} bind:value={form[`vat_${r}`]} disabled={r === 0} />
                        </div>
                        {#if form.errors[`turnover_${r}`]}<p class="error px-4">{form.errors[`turnover_${r}`]}</p>{/if}
                        {#if form.errors[`vat_${r}`]}<p class="error px-4">ДДВ не може да е поголем од прометот.</p>{/if}
                    {/each}
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="cash">Готовина (кеш)</label>
                    <input id="cash" type="number" step="0.01" min="0" inputmode="decimal" class="field" bind:value={form.cash} onfocus={() => fillRest('cash')} />
                </div>
                <div>
                    <label class="label" for="card">Картички</label>
                    <input id="card" type="number" step="0.01" min="0" inputmode="decimal" class="field" bind:value={form.card} onfocus={() => fillRest('card')} />
                </div>
            </div>
            {#if splitOff}<p class="text-sm text-glow">Кеш + картички = {mkd(split)}, а прометот е {mkd(total)}. Провери ги бројките.</p>{/if}

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="deposited_at">Кешот уплатен во банка на</label>
                    <DatePicker id="deposited_at" clearable bind:value={form.deposited_at} />
                </div>
                <div>
                    <label class="label" for="notes">Белешка</label>
                    <input id="notes" class="field" bind:value={form.notes} />
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card space-y-3 p-6">
                <p class="text-xs text-muted">Вкупен промет</p>
                <p class="font-display text-3xl text-glow">{mkd(total)}</p>
                <p class="text-sm text-muted">ДДВ {mkd(totalVat)}</p>
                <button type="submit" class="btn-primary w-full" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
                <Link href={`/admin/fiscal?month=${(form.date || '').slice(0, 7)}`} class="btn-ghost w-full">Откажи</Link>
                {#if report}<button type="button" class="block w-full text-center text-sm text-muted hover:text-red-400" onclick={remove}>Избриши</button>{/if}
            </div>
        </div>
    </form>
</Admin>
