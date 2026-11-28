<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { dayMonth, timeRange } from '../../../lib/format.js';

    let { upcoming, past } = $props();

    function remove(e) {
        if (confirm(`Да се избрише „${e.title}“?`)) router.delete(`/admin/events/${e.slug}`);
    }
</script>

{#snippet table(rows, empty)}
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">Датум</th>
                    <th class="px-4 py-3 font-medium">Настан</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">Тип</th>
                    <th class="px-4 py-3 font-medium">Статус</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each rows as e (e.id)}
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{dayMonth(e.starts_at)}<br /><span class="text-muted">{timeRange(e.starts_at, e.ends_at)}</span></td>
                        <td class="px-4 py-3"><Link href={`/admin/events/${e.slug}/edit`} class="hover:text-glow">{e.title}</Link>{#if e.artist}<br /><span class="text-muted">{e.artist}</span>{/if}</td>
                        <td class="hidden px-4 py-3 text-muted sm:table-cell">{e.type_label}</td>
                        <td class="px-4 py-3">
                            {#if e.is_published}<span class="rounded-full bg-amber/15 px-2 py-0.5 text-xs text-glow">објавен</span>{:else}<span class="rounded-full bg-smoke px-2 py-0.5 text-xs text-muted">нацрт</span>{/if}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            {#if e.is_published}<a href={`/nastani/${e.slug}`} target="_blank" class="mr-3 text-muted hover:text-cream">Види</a>{/if}
                            <Link href={`/admin/events/${e.slug}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            <button class="text-muted hover:text-red-400" onclick={() => remove(e)}>Избриши</button>
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="5" class="px-4 py-6 text-muted">{empty}</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
{/snippet}

<Admin title="Настани">
    {#snippet actions()}
        <Link href="/admin/events/create" class="btn-primary">+ Нов настан</Link>
    {/snippet}

    {@render table(upcoming, 'Нема претстојни настани.')}
    {#if past.length}
        <h2 class="mt-10 mb-4 text-lg font-bold">Минати</h2>
        {@render table(past, '')}
    {/if}
</Admin>
