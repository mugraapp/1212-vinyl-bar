<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { mkd } from '../../../lib/format.js';

    let { suppliers } = $props();

    function remove(s) {
        if (confirm(`Да се избрише ${s.name}?`)) router.delete(`/admin/suppliers/${s.id}`);
    }
</script>

<Admin title="Добавувачи">
    {#snippet actions()}
        <Link href="/admin/purchases" class="btn-ghost">← Набавки</Link>
        <Link href="/admin/suppliers/create" class="btn-primary">+ Нов добавувач</Link>
    {/snippet}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">Добавувач</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">ЕДБ / жиро</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">Контакт</th>
                    <th class="px-4 py-3 text-right font-medium">Набавки</th>
                    <th class="px-4 py-3 text-right font-medium">Неплатено</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each suppliers as s (s.id)}
                    <tr>
                        <td class="px-4 py-3">
                            <Link href={`/admin/suppliers/${s.id}/edit`} class="font-medium hover:text-glow">{s.name}</Link>
                            {#if s.company_name}<br /><span class="text-muted">{s.company_name}</span>{/if}
                        </td>
                        <td class="hidden px-4 py-3 text-muted md:table-cell">{s.tax_number ?? ''}{#if s.bank_account}<br />{s.bank_account}{s.bank ? ` · ${s.bank}` : ''}{/if}</td>
                        <td class="hidden px-4 py-3 text-muted sm:table-cell">
                            {#if s.phone}<a href={`tel:${s.phone}`} class="hover:text-cream">{s.phone}</a><br />{/if}
                            {#if s.email}<a href={`mailto:${s.email}`} class="hover:text-cream">{s.email}</a>{/if}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/purchases?supplier=${s.id}&month=all`} class="hover:text-glow">{s.purchases_count}</Link>
                            <br /><span class="text-xs text-muted">{mkd(s.purchases_sum_amount)}</span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {+s.unpaid_sum ? 'text-red-300' : 'text-muted'}">{+s.unpaid_sum ? mkd(s.unpaid_sum) : '—'}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/suppliers/${s.id}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            {#if !s.purchases_count}<button class="text-muted hover:text-red-400" onclick={() => remove(s)}>Избриши</button>{/if}
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">Сè уште нема добавувачи.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
