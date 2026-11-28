<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { mkd } from '../../../lib/format.js';
    import { staffDot } from '../../../lib/colors.js';

    let { employees, positions, payTypes } = $props();

    const pay = (e) => (e.pay_type === 'monthly' ? `${mkd(e.monthly_salary)} / месец` : e.pay_type === 'daily' ? `${mkd(e.daily_rate)} / смена` : `${mkd(e.hourly_rate)} / час`);
    function remove(e) {
        if (confirm(`Да се избрише ${e.name}? Ако има смени, само ќе се деактивира.`)) router.delete(`/admin/employees/${e.id}`);
    }
</script>

<Admin title="Вработени">
    {#snippet actions()}
        <Link href="/admin/schedule" class="btn-ghost">Распоред</Link>
        <Link href="/admin/employees/create" class="btn-primary">+ Нов вработен</Link>
    {/snippet}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">Име</th>
                    <th class="px-4 py-3 font-medium">Позиција</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">Плата</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">Телефон</th>
                    <th class="px-4 py-3 font-medium">Смени овој месец</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each employees as e (e.id)}
                    <tr class={e.is_active ? '' : 'opacity-50'}>
                        <td class="px-4 py-3">
                            <span class="mr-2 inline-block size-2.5 rounded-full {staffDot[e.color] ?? staffDot.amber}"></span>
                            <Link href={`/admin/employees/${e.id}/edit`} class="font-medium hover:text-glow">{e.name}</Link>
                            {#if e.nickname}<span class="text-muted"> ({e.nickname})</span>{/if}
                            {#if !e.is_active}<span class="ml-2 text-xs text-muted">неактивен</span>{/if}
                        </td>
                        <td class="px-4 py-3 text-muted">{positions[e.position]}</td>
                        <td class="hidden px-4 py-3 whitespace-nowrap sm:table-cell">{pay(e)}</td>
                        <td class="hidden px-4 py-3 md:table-cell">{#if e.phone}<a href={`tel:${e.phone}`} class="text-muted hover:text-cream">{e.phone}</a>{/if}</td>
                        <td class="px-4 py-3">{e.month_shifts}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/employees/${e.id}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            {#if e.is_active}<button class="text-muted hover:text-red-400" onclick={() => remove(e)}>Избриши</button>{/if}
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">Сè уште нема вработени.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
