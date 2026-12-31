<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { djs } = $props();

    function remove(dj) {
        const note = dj.events_count ? ` Ќе се отстрани од ${dj.events_count} настан(и).` : '';
        if (confirm(`Да се избрише ${dj.name}?${note}`)) router.delete(`/admin/djs/${dj.id}`);
    }

    const MAX_LINEUP = 12;
    const FILTERS = {
        resident: { label: 'Резиденти', test: (dj) => dj.is_resident },
        guest: { label: 'Не се резиденти', test: (dj) => !dj.is_resident },
        no_genre: { label: 'Без жанр', test: (dj) => !dj.genres },
        no_photo: { label: 'Без слика', test: (dj) => !dj.photo_items.length },
    };
    // The server sends residents first, then by name.
    const SORTS = {
        name: { label: 'По име', compare: (a, b) => a.name.localeCompare(b.name) },
        newest: { label: 'Најнови прво', compare: (a, b) => b.id - a.id },
        events: { label: 'Најмногу настани', compare: (a, b) => b.events_count - a.events_count },
    };

    let search = $state('');
    let filter = $state('');
    let sort = $state('');
    const shown = $derived.by(() => {
        const term = search.trim().toLowerCase();
        const rows = djs.filter((dj) => (!filter || FILTERS[filter].test(dj)) && `${dj.name} ${dj.genres ?? ''}`.toLowerCase().includes(term));
        return sort ? rows.sort(SORTS[sort].compare) : rows;
    });
    const isFiltered = $derived(!!(search.trim() || filter));

    // A selection survives searching, so DJs can be collected over several searches.
    let selected = $state([]);
    const selectedDjs = $derived(djs.filter((dj) => selected.includes(dj.id)));
    const shownSelected = $derived(shown.filter((dj) => selected.includes(dj.id)).length);

    function toggleShown(checked) {
        const ids = shown.map((dj) => dj.id);
        const others = selected.filter((id) => !ids.includes(id));
        selected = checked ? [...others, ...ids] : others;
    }
    // Not a <Link>: Inertia's Svelte Link keeps its first href when the selection changes.
    function newEvent() {
        router.get('/admin/events/create', { djs: selectedDjs.map((dj) => dj.id).join(',') });
    }
    function setResident(isResident) {
        router.post('/admin/djs/residents', { ids: selectedDjs.map((dj) => dj.id), is_resident: isResident }, { preserveState: true, preserveScroll: true, onSuccess: () => (selected = []) });
    }
    let copied = $state(false);
    async function copyNames() {
        await navigator.clipboard.writeText(selectedDjs.map((dj) => dj.name).join('\n'));
        copied = true;
        setTimeout(() => (copied = false), 2000);
    }
    const ig = (h) => (h?.startsWith('http') ? h : `https://instagram.com/${h?.replace(/^@/, '')}`);
</script>

<Admin title="DJ-и">
    {#snippet actions()}
        <Link href="/admin/djs/create" class="btn-primary">+ Нов DJ</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input type="search" class="field w-full! py-2! sm:w-64!" placeholder="Барај име или жанр" aria-label="Барај DJ" bind:value={search} />
        <select class="field w-auto! py-2!" bind:value={filter} aria-label="Филтер">
            <option value="">Сите DJ-и</option>
            {#each Object.entries(FILTERS) as [value, { label, test }] (value)}<option {value}>{label} ({djs.filter(test).length})</option>{/each}
        </select>
        <select class="field w-auto! py-2!" bind:value={sort} aria-label="Подредување">
            <option value="">Резиденти прво</option>
            {#each Object.entries(SORTS) as [value, { label }] (value)}<option {value}>{label}</option>{/each}
        </select>
        <p class="text-sm text-muted sm:ml-auto" aria-live="polite">
            Вкупно <span class="font-semibold text-cream">{djs.length}</span>
            {#if isFiltered} · Прикажани <span class="font-semibold text-cream">{shown.length}</span>{/if}
            · Избрани <span class="font-semibold {selectedDjs.length ? 'text-glow' : 'text-cream'}">{selectedDjs.length}</span>
        </p>
    </div>

    {#if selectedDjs.length}
        <div class="sticky top-2 z-10 mb-3 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-amber/40 bg-smoke px-4 py-2 text-sm">
            <span>Избрани {selectedDjs.length} од {djs.length}</span>
            {#if selectedDjs.length <= MAX_LINEUP}
                <button class="btn-primary py-1.5!" onclick={newEvent}>Нов настан со избраните</button>
            {:else}
                <span class="text-muted">За настан избери најмногу {MAX_LINEUP}</span>
            {/if}
            <button class="text-amber hover:text-glow" onclick={() => setResident(true)}>Означи како резиденти</button>
            <button class="text-amber hover:text-glow" onclick={() => setResident(false)}>Тргни од резиденти</button>
            <button class="text-amber hover:text-glow" onclick={copyNames}>{copied ? 'Копирано ✓' : 'Копирај имиња'}</button>
            <button class="text-muted hover:text-cream" onclick={() => (selected = [])}>Откажи</button>
        </div>
    {/if}

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-muted">
                <tr class="border-b border-line">
                    <th class="w-8 py-3 pl-4">
                        <input type="checkbox" class="size-4 accent-amber" aria-label="Избери ги сите прикажани" disabled={!shown.length}
                            checked={shownSelected > 0 && shownSelected === shown.length}
                            indeterminate={shownSelected > 0 && shownSelected < shown.length}
                            onchange={(e) => toggleShown(e.currentTarget.checked)} />
                    </th>
                    <th class="px-4 py-3 font-medium">DJ</th>
                    <th class="hidden px-4 py-3 font-medium sm:table-cell">Жанр</th>
                    <th class="hidden px-4 py-3 font-medium md:table-cell">Контакт</th>
                    <th class="px-4 py-3 font-medium">Настани</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each shown as dj (dj.id)}
                    <tr class={selected.includes(dj.id) ? 'bg-amber/5' : ''}>
                        <td class="py-3 pl-4"><input type="checkbox" class="size-4 accent-amber" value={dj.id} bind:group={selected} aria-label={`Избери ${dj.name}`} /></td>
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
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">{djs.length ? 'Нема DJ за овој избор.' : 'Сè уште нема DJ-и. Додај го првиот.'}</td></tr>
                {/each}
            </tbody>
        </table>
    </div>
</Admin>
