<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { mkd } from '../../../lib/format.js';

    let { clients } = $props();

    function remove(c) {
        if (confirm(`Да се избрише ${c.name}?`)) router.delete(`/admin/clients/${c.id}`);
    }
</script>

<Admin title="Клиенти">
    {#snippet actions()}
        <Link href="/admin/invoices" class="btn-ghost">← Фактури</Link>
        <Link href="/admin/clients/create" class="btn-primary">+ Нов клиент</Link>
    {/snippet}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">Клиент</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">ЕДБ</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">Контакт</th>
                    <th class="px-4 py-3 text-right font-medium">Фактури</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each clients as c (c.id)}
                    <tr>
                        <td class="px-4 py-3"><Link href={`/admin/clients/${c.id}/edit`} class="font-medium hover:text-glow">{c.name}</Link>{#if c.city}<br /><span class="text-muted">{c.city}</span>{/if}</td>
                        <td class="hidden px-4 py-3 text-muted sm:table-cell">{c.tax_number ?? ''}</td>
                        <td class="hidden px-4 py-3 text-muted md:table-cell">{c.email ?? ''}{#if c.phone}<br />{c.phone}{/if}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap"><Link href={`/admin/invoices?client=${c.id}`} class="hover:text-glow">{c.invoices_count}</Link><br /><span class="text-xs text-muted">{mkd(c.invoices_sum_total)}</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/clients/${c.id}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            {#if !c.invoices_count}<button class="text-muted hover:text-red-400" onclick={() => remove(c)}>Избриши</button>{/if}
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">Сè уште нема клиенти.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
