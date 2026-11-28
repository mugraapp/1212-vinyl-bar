<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { mkd, dmy } from '../../../lib/format.js';
    import { statusBadge } from '../../../lib/invoice.js';

    let { invoices, totals, filters, years, types, statuses, clients } = $props();

    function filter(key, value) {
        router.get('/admin/invoices', { ...filters, [key]: value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
    }
</script>

<Admin title="Излезни фактури">
    {#snippet actions()}
        <Link href="/admin/clients" class="btn-ghost">Клиенти</Link>
        <Link href="/admin/invoices/create" class="btn-primary">+ Нова фактура</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap gap-3">
        <select class="field w-auto py-2" value={String(filters.year)} onchange={(e) => filter('year', e.currentTarget.value)} aria-label="Година">
            {#each years as y}<option value={String(y)}>{y}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.type ?? ''} onchange={(e) => filter('type', e.currentTarget.value)} aria-label="Тип">
            <option value="">Сите типови</option>
            {#each Object.entries(types) as [v, l]}<option value={v}>{l}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.status ?? ''} onchange={(e) => filter('status', e.currentTarget.value)} aria-label="Статус">
            <option value="">Сите статуси</option>
            {#each Object.entries(statuses) as [v, l]}<option value={v}>{l}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.client ?? ''} onchange={(e) => filter('client', e.currentTarget.value)} aria-label="Клиент">
            <option value="">Сите клиенти</option>
            {#each clients as c}<option value={String(c.id)}>{c.name}</option>{/each}
        </select>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4"><p class="text-xs text-muted">Фактурирано {filters.year} (без профактури)</p><p class="mt-1 font-display text-2xl text-glow">{mkd(totals.total)}</p><p class="text-xs text-muted">ДДВ {mkd(totals.vat)}</p></div>
        <div class="card p-4"><p class="text-xs text-muted">Наплатено</p><p class="mt-1 font-display text-2xl">{mkd(totals.paid)}</p></div>
        <div class="card p-4"><p class="text-xs text-muted">За наплата</p><p class="mt-1 font-display text-2xl">{mkd(totals.open)}</p></div>
        <div class="card p-4"><p class="text-xs text-muted">Доцни со плаќање</p><p class="mt-1 font-display text-2xl {totals.overdue ? 'text-red-300' : ''}">{mkd(totals.overdue)}</p></div>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">Број</th>
                    <th class="px-4 py-3 font-medium">Датум</th>
                    <th class="px-4 py-3 font-medium">Клиент</th>
                    <th class="px-4 py-3 text-right font-medium">Вкупно</th>
                    <th class="hidden px-4 py-3 text-right font-medium sm:table-cell">Останува</th>
                    <th class="px-4 py-3 font-medium">Статус</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each invoices as inv (inv.id)}
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <Link href={`/admin/invoices/${inv.id}`} class="font-medium hover:text-glow">{inv.number}</Link>
                            {#if inv.type !== 'invoice'}<br /><span class="text-xs text-muted">{types[inv.type]}</span>{/if}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{dmy(inv.date)}{#if inv.due_date}<br /><span class="text-xs {inv.is_overdue ? 'text-red-300' : 'text-muted'}">рок {dmy(inv.due_date)}</span>{/if}</td>
                        <td class="px-4 py-3">{inv.client_name}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{mkd(inv.total)}</td>
                        <td class="hidden px-4 py-3 text-right whitespace-nowrap sm:table-cell {inv.balance > 0 ? '' : 'text-muted'}">{inv.balance > 0 ? mkd(inv.balance) : '—'}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs whitespace-nowrap {statusBadge[inv.status]}">{inv.type === 'proforma' ? 'профактура' : statuses[inv.status]}</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href={`/admin/invoices/${inv.id}/print`} target="_blank" class="mr-3 text-muted hover:text-cream">Печати</a>
                            <Link href={`/admin/invoices/${inv.id}`} class="text-amber hover:text-glow">Отвори</Link>
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="7" class="px-4 py-10 text-center text-muted">Нема фактури за овој избор.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
