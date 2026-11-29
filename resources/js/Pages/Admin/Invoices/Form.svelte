<script>
    import { useForm, Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd } from '../../../lib/format.js';
    import { lineAmounts } from '../../../lib/invoice.js';

    let { invoice, defaults, clients, types, vatRates, units } = $props();

    const isEdit = !!invoice;
    const blank = () => ({ description: '', quantity: 1, unit: 'ком', unit_price: '', vat_rate: 18, discount: '' });
    const form = useForm({
        client_id: invoice?.client_id ?? '',
        type: invoice?.type ?? defaults.type,
        number: invoice?.number ?? defaults.number,
        date: invoice?.date ?? defaults.date,
        due_date: invoice?.due_date ?? defaults.due_date,
        notes: invoice?.notes ?? '',
        items: invoice?.items?.map((i) => ({ description: i.description, quantity: i.quantity, unit: i.unit, unit_price: i.unit_price, vat_rate: i.vat_rate, discount: +i.discount ? i.discount : '' })) ?? [blank()],
    });

    const lines = $derived(form.items.map(lineAmounts));
    const sum = (k) => Math.round(lines.reduce((s, l) => s + l[k], 0) * 100) / 100;
    const byRate = $derived(vatRates.map((r) => ({ r, vat: form.items.reduce((s, it, i) => s + (+it.vat_rate === r ? lines[i].vat : 0), 0) })).filter((x) => x.vat));

    // Price helper: type the price with VAT and get the price without it.
    function fromGross(i) {
        const g = prompt('Цена со ДДВ:');
        if (g === null || g === '') return;
        const r = +form.items[i].vat_rate || 0;
        form.items[i].unit_price = (Math.round((+g / (1 + r / 100)) * 100) / 100).toFixed(2);
    }
    const addItem = () => (form.items = [...form.items, blank()]);
    const removeItem = (i) => (form.items = form.items.filter((_, j) => j !== i));

    function submit(e) {
        e.preventDefault();
        isEdit ? form.put(`/admin/invoices/${invoice.id}`) : form.post('/admin/invoices');
    }

    let newClient = $state('');
    function quickAdd() {
        const name = newClient.trim();
        if (!name) return;
        router.post('/admin/clients', { name, quick: true }, {
            preserveState: true, preserveScroll: true, only: ['clients', 'flash', 'errors'],
            onSuccess: () => { const c = clients.find((x) => x.name === name); if (c) form.client_id = c.id; newClient = ''; },
        });
    }
</script>

<Admin title={isEdit ? `Уреди ${types[invoice.type].toLowerCase()} ${invoice.number}` : 'Нова фактура'}>
    <form onsubmit={submit} class="space-y-6">
        <div class="card grid gap-5 p-6 md:grid-cols-4">
            <div>
                <label class="label" for="type">Тип</label>
                <select id="type" class="field" bind:value={form.type} disabled={isEdit}>
                    {#each Object.entries(types) as [v, l]}<option value={v}>{l}</option>{/each}
                </select>
            </div>
            <div>
                <label class="label" for="number">Број</label>
                <input id="number" class="field" bind:value={form.number} />
                {#if form.errors.number}<p class="error">{form.errors.number}</p>{/if}
            </div>
            <div>
                <label class="label" for="date">Датум</label>
                <DatePicker id="date" bind:value={form.date} />
            </div>
            <div>
                <label class="label" for="due_date">Рок за плаќање</label>
                <DatePicker id="due_date" clearable bind:value={form.due_date} />
                {#if form.errors.due_date}<p class="error">Рокот е пред датумот.</p>{/if}
            </div>
            <div class="md:col-span-4">
                <label class="label" for="client_id">Клиент (купувач)</label>
                <div class="flex flex-wrap gap-2">
                    <select id="client_id" class="field flex-1" bind:value={form.client_id}>
                        <option value="">Избери…</option>
                        {#each clients as c (c.id)}<option value={c.id}>{c.name}{c.tax_number ? ` · ЕДБ ${c.tax_number}` : ''}</option>{/each}
                    </select>
                    <input class="field w-52! flex-none" placeholder="или нов клиент" bind:value={newClient} onkeydown={(e) => { if (e.key === 'Enter') { e.preventDefault(); quickAdd(); } }} />
                    <button type="button" class="btn-ghost" onclick={quickAdd} disabled={!newClient.trim()}>Додај</button>
                </div>
                {#if form.errors.client_id}<p class="error">Избери клиент.</p>{/if}
                {#if form.client_id}<p class="mt-1 text-xs text-muted">Адресата и ЕДБ се уредуваат кај <a class="text-amber" href={`/admin/clients/${form.client_id}/edit`} target="_blank">клиентот</a>.</p>{/if}
            </div>
        </div>

        <div class="card overflow-x-auto p-2">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="text-muted">
                    <tr>
                        <th class="px-2 py-2 font-medium">Опис</th>
                        <th class="w-20 px-2 py-2 font-medium">Кол.</th>
                        <th class="w-24 px-2 py-2 font-medium">Ед.</th>
                        <th class="w-32 px-2 py-2 font-medium">Цена без ДДВ</th>
                        <th class="w-20 px-2 py-2 font-medium">ДДВ</th>
                        <th class="w-20 px-2 py-2 font-medium">Попуст %</th>
                        <th class="w-32 px-2 py-2 text-right font-medium">Вкупно</th>
                        <th class="w-8"></th>
                    </tr>
                </thead>
                <tbody>
                    {#each form.items as item, i}
                        <tr class="align-top">
                            <td class="px-1 py-1"><input class="field" bind:value={item.description} placeholder="пр. DJ сет / закуп на простор" aria-label="Опис" />{#if form.errors[`items.${i}.description`]}<p class="error">Внеси опис.</p>{/if}</td>
                            <td class="px-1 py-1"><input type="number" step="0.01" min="0" class="field" bind:value={item.quantity} aria-label="Количина" /></td>
                            <td class="px-1 py-1"><select class="field" bind:value={item.unit} aria-label="Единица">{#each units as u}<option>{u}</option>{/each}</select></td>
                            <td class="px-1 py-1">
                                <input type="number" step="0.01" min="0" class="field" bind:value={item.unit_price} aria-label="Цена без ДДВ" />
                                <button type="button" class="mt-0.5 text-xs text-muted hover:text-amber" onclick={() => fromGross(i)}>од цена со ДДВ</button>
                                {#if form.errors[`items.${i}.unit_price`]}<p class="error">Внеси цена.</p>{/if}
                            </td>
                            <td class="px-1 py-1"><select class="field" bind:value={item.vat_rate} aria-label="ДДВ">{#each vatRates as r}<option value={r}>{r}%</option>{/each}</select></td>
                            <td class="px-1 py-1"><input type="number" step="0.01" min="0" max="100" class="field" bind:value={item.discount} aria-label="Попуст" /></td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">{mkd(lines[i].total)}</td>
                            <td class="py-2">{#if form.items.length > 1}<button type="button" class="px-1 text-muted hover:text-red-400" onclick={() => removeItem(i)} aria-label="Отстрани">✕</button>{/if}</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
            {#if form.errors.items}<p class="error px-2">{form.errors.items}</p>{/if}
            <button type="button" class="btn-ghost m-2" onclick={addItem}>+ Ставка</button>
        </div>

        <div class="grid gap-6 md:grid-cols-[1fr_20rem]">
            <div class="card p-6">
                <label class="label" for="notes">Забелешка на фактурата</label>
                <textarea id="notes" rows="3" class="field" bind:value={form.notes} placeholder="пр. Ве молиме уплатата да ја направите со повик на бројот на фактурата."></textarea>
            </div>
            <div class="card space-y-2 p-6 text-sm">
                <p class="flex justify-between"><span class="text-muted">Без ДДВ</span><span>{mkd(sum('net'))}</span></p>
                {#each byRate as x}<p class="flex justify-between"><span class="text-muted">ДДВ {x.r}%</span><span>{mkd(x.vat)}</span></p>{/each}
                <p class="flex justify-between border-t border-line pt-2 font-display text-xl"><span>Вкупно</span><span class="text-glow">{mkd(sum('total'))}</span></p>
                <button type="submit" class="btn-primary mt-2 w-full" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
                <Link href={isEdit ? `/admin/invoices/${invoice.id}` : '/admin/invoices'} class="btn-ghost w-full">Откажи</Link>
            </div>
        </div>
    </form>
</Admin>
