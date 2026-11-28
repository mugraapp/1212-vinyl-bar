<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { mkd, dmy } from '../../../lib/format.js';

    let { purchases, totals, filters, suppliers, paymentTypes, categories } = $props();

    const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
    const monthLabel = (ym) => (ym && ym !== 'all' ? `${MONTHS[+ym.slice(5, 7) - 1]} ${ym.slice(0, 4)}` : 'Сите месеци');
    function shift(ym, d) {
        const [y, m] = ym.split('-').map(Number);
        const t = new Date(Date.UTC(y, m - 1 + d, 1));
        return t.toISOString().slice(0, 7);
    }

    function filter(key, value) {
        router.get('/admin/purchases', { ...filters, [key]: value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
    }

    let selected = $state([]);
    const unpaidOnPage = $derived(purchases.data.filter((p) => !p.is_paid));
    const selectedSum = $derived(purchases.data.filter((p) => selected.includes(p.id)).reduce((s, p) => s + +p.amount, 0));

    function markPaid() {
        if (!selected.length) return;
        router.post('/admin/purchases/mark-paid', { ids: selected }, { preserveScroll: true, onSuccess: () => (selected = []) });
    }
    function remove(p) {
        if (confirm(`Да се избрише набавката од ${p.supplier?.name} (${mkd(p.amount)})?`)) router.delete(`/admin/purchases/${p.id}`, { preserveScroll: true });
    }

    const payBadge = { cash: 'bg-emerald-500/15 text-emerald-300', receipt: 'bg-emerald-500/10 text-emerald-200', invoice: 'bg-sky-500/15 text-sky-300', bank: 'bg-fuchsia-500/15 text-fuchsia-300' };
</script>

<Admin title="Набавки">
    {#snippet actions()}
        <Link href="/admin/suppliers" class="btn-ghost">Добавувачи</Link>
        <Link href="/admin/purchases/create" class="btn-primary">+ Нова набавка</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap items-center gap-3">
        {#if filters.month !== 'all'}
            <button class="btn-ghost px-3!" onclick={() => filter('month', shift(filters.month, -1))} aria-label="Претходен месец">←</button>
        {/if}
        <h2 class="min-w-40 text-center font-display text-lg capitalize">{monthLabel(filters.month)}</h2>
        {#if filters.month !== 'all'}
            <button class="btn-ghost px-3!" onclick={() => filter('month', shift(filters.month, 1))} aria-label="Следен месец">→</button>
        {/if}
        <select class="field w-auto py-2" value={filters.payment_type ?? ''} onchange={(e) => filter('payment_type', e.currentTarget.value)} aria-label="Начин на плаќање">
            <option value="">Сите плаќања</option>
            {#each Object.entries(paymentTypes) as [v, l]}<option value={v}>{l}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.category ?? ''} onchange={(e) => filter('category', e.currentTarget.value)} aria-label="Категорија">
            <option value="">Сите категории</option>
            {#each Object.entries(categories) as [v, l]}<option value={v}>{l}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.supplier ?? ''} onchange={(e) => filter('supplier', e.currentTarget.value)} aria-label="Добавувач">
            <option value="">Сите добавувачи</option>
            {#each suppliers as s}<option value={String(s.id)}>{s.name}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.status ?? ''} onchange={(e) => filter('status', e.currentTarget.value)} aria-label="Статус">
            <option value="">Платени и неплатени</option>
            <option value="unpaid">Неплатени</option>
            <option value="paid">Платени</option>
        </select>
        {#if filters.month === 'all'}
            <button class="text-sm text-amber hover:text-glow" onclick={() => filter('month', new Date().toISOString().slice(0, 7))}>по месец</button>
        {:else}
            <button class="text-sm text-amber hover:text-glow" onclick={() => filter('month', 'all')}>сите месеци</button>
        {/if}
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs text-muted">Вкупно (со ДДВ)</p>
            <p class="mt-1 font-display text-2xl text-glow">{mkd(totals.amount)}</p>
            <p class="text-xs text-muted">од тоа ДДВ {mkd(totals.tax)}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs text-muted">По плаќање</p>
            {#each Object.entries(totals.byPayment) as [k, v]}
                <p class="flex justify-between text-sm"><span>{paymentTypes[k] ?? k}</span><span>{mkd(v)}</span></p>
            {:else}<p class="text-sm text-muted">—</p>{/each}
        </div>
        <div class="card p-4">
            <p class="text-xs text-muted">По категорија</p>
            {#each Object.entries(totals.byCategory).slice(0, 4) as [k, v]}
                <p class="flex justify-between text-sm"><span>{categories[k] ?? k}</span><span>{mkd(v)}</span></p>
            {:else}<p class="text-sm text-muted">—</p>{/each}
        </div>
        <button class="card p-4 text-left hover:border-amber" onclick={() => router.get('/admin/purchases', { status: 'unpaid' })}>
            <p class="text-xs text-muted">Неплатени фактури (сите)</p>
            <p class="mt-1 font-display text-2xl {totals.unpaidCount ? 'text-red-300' : ''}">{mkd(totals.unpaidAll)}</p>
            <p class="text-xs text-muted">{totals.unpaidCount} документи</p>
        </button>
    </div>

    {#if selected.length}
        <div class="mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-amber/40 bg-amber/10 px-4 py-2 text-sm">
            <span>Избрани {selected.length} · {mkd(selectedSum)}</span>
            <button class="btn-primary py-1.5!" onclick={markPaid}>Означи како платени денес</button>
            <button class="text-muted hover:text-cream" onclick={() => (selected = [])}>Откажи</button>
        </div>
    {/if}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="w-8 px-3 py-3">
                        {#if unpaidOnPage.length}
                            <input type="checkbox" class="size-4 accent-amber" aria-label="Избери ги сите неплатени"
                                checked={selected.length > 0 && selected.length === unpaidOnPage.length}
                                onchange={(e) => (selected = e.currentTarget.checked ? unpaidOnPage.map((p) => p.id) : [])} />
                        {/if}
                    </th>
                    <th class="px-3 py-3 font-medium">Датум</th>
                    <th class="px-3 py-3 font-medium">Добавувач</th>
                    <th class="hidden px-3 py-3 font-medium md:table-cell">Категорија</th>
                    <th class="px-3 py-3 font-medium">Плаќање</th>
                    <th class="px-3 py-3 text-right font-medium">Износ</th>
                    <th class="px-3 py-3 font-medium">Статус</th>
                    <th class="px-3 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each purchases.data as p (p.id)}
                    <tr class={selected.includes(p.id) ? 'bg-amber/5' : ''}>
                        <td class="px-3 py-3">
                            {#if !p.is_paid}<input type="checkbox" class="size-4 accent-amber" value={p.id} bind:group={selected} aria-label="Избери" />{/if}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">{dmy(p.date)}</td>
                        <td class="px-3 py-3">
                            <Link href={`/admin/purchases/${p.id}/edit`} class="hover:text-glow">{p.supplier?.name}</Link>
                            {#if p.document_number}<br /><span class="text-xs text-muted">бр. {p.document_number}</span>{/if}
                            {#if p.has_attachment}<a href={`/admin/purchases/${p.id}/attachment`} target="_blank" class="ml-1 text-xs text-amber" title="Документ">📎</a>{/if}
                        </td>
                        <td class="hidden px-3 py-3 text-muted md:table-cell">{categories[p.category] ?? p.category}</td>
                        <td class="px-3 py-3"><span class="rounded-full px-2 py-0.5 text-xs whitespace-nowrap {payBadge[p.payment_type]}">{paymentTypes[p.payment_type]}</span></td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">{mkd(p.amount)}{#if +p.tax}<br /><span class="text-xs text-muted">ДДВ {mkd(p.tax)}</span>{/if}</td>
                        <td class="px-3 py-3 text-xs whitespace-nowrap">
                            {#if p.is_paid}<span class="text-emerald-300">платено {p.payment_type === 'invoice' || p.payment_type === 'bank' ? dmy(p.paid_at) : ''}</span>
                            {:else if p.is_overdue}<span class="text-red-300">доцни · {dmy(p.due_date)}</span>
                            {:else}<span class="text-glow">неплатено{p.due_date ? ` · до ${dmy(p.due_date)}` : ''}</span>{/if}
                        </td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/purchases/${p.id}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            <button class="text-muted hover:text-red-400" onclick={() => remove(p)}>Избриши</button>
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="8" class="px-4 py-10 text-center text-muted">Нема набавки за овој избор.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>

    {#if purchases.last_page > 1}
        <div class="mt-4 flex flex-wrap gap-2">
            {#each purchases.links as l}
                {#if l.url}<Link href={l.url} preserveScroll class="rounded-lg px-3 py-1 text-sm {l.active ? 'bg-smoke text-glow' : 'text-muted hover:text-cream'}">{@html l.label}</Link>{/if}
            {/each}
        </div>
    {/if}
</Admin>
