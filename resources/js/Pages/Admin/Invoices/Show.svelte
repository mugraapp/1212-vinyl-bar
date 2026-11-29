<script>
    import { Link, router, useForm } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd, dmy } from '../../../lib/format.js';
    import { statusBadge } from '../../../lib/invoice.js';

    let { invoice, types, statuses, methods, today } = $props();

    const pay = useForm({ date: today, method: 'bank', amount: '', notes: '' });
    $effect(() => { pay.amount = invoice.balance > 0 ? invoice.balance : ''; });

    function addPayment(e) {
        e.preventDefault();
        pay.post(`/admin/invoices/${invoice.id}/payments`, { preserveScroll: true, onSuccess: () => pay.reset('notes') });
    }
    function removePayment(p) {
        if (confirm(`Да се избрише уплатата од ${mkd(p.amount)}?`)) router.delete(`/admin/invoices/${invoice.id}/payments/${p.id}`, { preserveScroll: true });
    }
    function remove() {
        if (confirm(`Да се избрише фактурата ${invoice.number}?`)) router.delete(`/admin/invoices/${invoice.id}`);
    }
</script>

<Admin title={`${types[invoice.type]} ${invoice.number}`}>
    {#snippet actions()}
        <a href={`/admin/invoices/${invoice.id}/print`} target="_blank" class="btn-primary">Печати / PDF</a>
        <Link href={`/admin/invoices/${invoice.id}/edit`} class="btn-ghost">Уреди</Link>
    {/snippet}

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <div class="card grid gap-4 p-6 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-muted">Клиент</p>
                    <p class="font-medium">{invoice.client_name}</p>
                    <p class="text-sm text-muted">{[invoice.client_address, invoice.client_city].filter(Boolean).join(', ')}</p>
                    {#if invoice.client_tax_number}<p class="text-sm text-muted">ЕДБ {invoice.client_tax_number}</p>{/if}
                </div>
                <div>
                    <p class="text-xs text-muted">Датум / рок</p>
                    <p>{dmy(invoice.date)}</p>
                    {#if invoice.due_date}<p class="text-sm {invoice.is_overdue ? 'text-red-300' : 'text-muted'}">рок {dmy(invoice.due_date)}{invoice.is_overdue ? ' · доцни' : ''}</p>{/if}
                </div>
                <div>
                    <p class="text-xs text-muted">Статус</p>
                    <span class="rounded-full px-2 py-0.5 text-xs {statusBadge[invoice.status]}">{statuses[invoice.status]}</span>
                </div>
            </div>

            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-muted">
                        <tr class="border-b border-line">
                            <th class="px-4 py-3 font-medium">Опис</th>
                            <th class="px-4 py-3 text-right font-medium">Кол.</th>
                            <th class="px-4 py-3 text-right font-medium">Цена</th>
                            <th class="px-4 py-3 text-right font-medium">ДДВ</th>
                            <th class="px-4 py-3 text-right font-medium">Вкупно</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        {#each invoice.items as it (it.id)}
                            <tr>
                                <td class="px-4 py-3">{it.description}{#if +it.discount}<span class="text-xs text-muted"> · попуст {+it.discount}%</span>{/if}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{+it.quantity} {it.unit}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{mkd(it.unit_price)}</td>
                                <td class="px-4 py-3 text-right text-muted">{it.vat_rate}%</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{mkd(it.total)}</td>
                            </tr>
                        {/each}
                    </tbody>
                    <tfoot class="border-t border-line">
                        <tr><td colspan="4" class="px-4 pt-3 text-right text-muted">Без ДДВ</td><td class="px-4 pt-3 text-right">{mkd(invoice.subtotal)}</td></tr>
                        <tr><td colspan="4" class="px-4 text-right text-muted">ДДВ</td><td class="px-4 text-right">{mkd(invoice.vat)}</td></tr>
                        <tr><td colspan="4" class="px-4 pb-3 text-right font-medium">Вкупно</td><td class="px-4 pb-3 text-right font-display text-lg text-glow">{mkd(invoice.total)}</td></tr>
                    </tfoot>
                </table>
            </div>
            {#if invoice.notes}<p class="card p-4 text-sm whitespace-pre-line text-muted">{invoice.notes}</p>{/if}
            <button class="text-sm text-muted hover:text-red-400" onclick={remove}>Избриши фактура</button>
        </div>

        <div class="card h-fit space-y-4 p-6">
            <div class="flex justify-between text-sm"><span class="text-muted">Платено</span><span>{mkd(invoice.paid)}</span></div>
            <div class="flex justify-between"><span class="text-muted">Останува</span><span class="font-display text-xl {invoice.balance > 0 ? 'text-glow' : 'text-emerald-300'}">{mkd(Math.max(0, invoice.balance))}</span></div>

            <ul class="divide-y divide-line text-sm">
                {#each invoice.payments as p (p.id)}
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span>{dmy(p.date)} · {methods[p.method]}{#if p.notes}<br /><span class="text-xs text-muted">{p.notes}</span>{/if}</span>
                        <span class="whitespace-nowrap">{mkd(p.amount)} <button class="ml-1 text-muted hover:text-red-400" onclick={() => removePayment(p)} aria-label="Избриши уплата">✕</button></span>
                    </li>
                {/each}
            </ul>

            {#if invoice.type !== 'proforma'}
                <form onsubmit={addPayment} class="space-y-3 border-t border-line pt-4">
                    <p class="label">Нова уплата</p>
                    <div class="grid grid-cols-2 gap-2">
                        <DatePicker bind:value={pay.date} aria-label="Датум" />
                        <select class="field" bind:value={pay.method} aria-label="Начин">{#each Object.entries(methods) as [v, l]}<option value={v}>{l}</option>{/each}</select>
                    </div>
                    <input type="number" step="0.01" min="0" class="field" bind:value={pay.amount} aria-label="Износ" placeholder="Износ" />
                    {#if pay.errors.amount}<p class="error">Внеси износ.</p>{/if}
                    <input class="field" bind:value={pay.notes} placeholder="Белешка (пр. капар, извод бр.)" aria-label="Белешка" />
                    <button type="submit" class="btn-primary w-full" disabled={pay.processing}>Запиши уплата</button>
                </form>
            {/if}
        </div>
    </div>
</Admin>
