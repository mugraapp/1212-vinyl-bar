<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { djs } = $props();

    function remove(dj) {
        const note = dj.events_count ? ` Ќе се отстрани од ${dj.events_count} настан(и).` : '';
        if (confirm(`Да се избрише ${dj.name}?${note}`)) router.delete(`/admin/djs/${dj.id}`);
    }
    const ig = (h) => (h?.startsWith('http') ? h : `https://instagram.com/${h?.replace(/^@/, '')}`);
</script>

<Admin title="DJ-и">
    {#snippet actions()}
        <Link href="/admin/djs/create" class="btn-primary">+ Нов DJ</Link>
    {/snippet}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="px-4 py-3 font-medium">DJ</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">Жанр</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">Контакт</th>
                    <th class="px-4 py-3 font-medium">Настани</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each djs as dj (dj.id)}
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                {#if dj.photo_items.length}<img src={dj.photo_items[0].url} alt="" class="size-10 shrink-0 rounded-full object-cover" />{/if}
                                <div>
                                    <Link href={`/admin/djs/${dj.id}/edit`} class="font-medium hover:text-glow">{dj.name}</Link>
                                    {#if dj.is_resident}<span class="ml-2 rounded-full bg-amber/15 px-2 py-0.5 text-xs text-glow">резидент</span>{/if}
                                    {#if dj.real_name}<br /><span class="text-muted">{dj.real_name}</span>{/if}
                                </div>
                            </div>
                        </td>
                        <td class="hidden px-4 py-3 text-muted sm:table-cell">{dj.genres ?? ''}</td>
                        <td class="hidden px-4 py-3 text-muted md:table-cell">
                            {#if dj.phone}<a href={`tel:${dj.phone}`} class="hover:text-cream">{dj.phone}</a><br />{/if}
                            {#if dj.instagram}<a href={ig(dj.instagram)} target="_blank" rel="noopener" class="hover:text-cream">Instagram ↗</a>{/if}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{dj.upcoming_count} претстојни<br /><span class="text-muted">{dj.events_count} вкупно</span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <Link href={`/admin/djs/${dj.id}/edit`} class="mr-3 text-amber hover:text-glow">Уреди</Link>
                            <button class="text-muted hover:text-red-400" onclick={() => remove(dj)}>Избриши</button>
                        </td>
                    </tr>
                {:else}
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">Сè уште нема DJ-и. Додај го првиот.</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
