<script>
    import { useForm, Link, router, page } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DateTimePicker from '../../../Components/DateTimePicker.svelte';
    import { toLocalInput } from '../../../lib/format.js';

    let { event, types, djs, date } = $props();

    const isEdit = !!event;
    const query = new URLSearchParams(page.url.split('?')[1] ?? '');
    const fromCalendar = query.get('from') === 'calendar';
    // DJs picked in the DJ list start in the line-up of a new event.
    const pickedIds = (query.get('djs') ?? '').split(',').map(Number);
    const startingDjs = event ? event.djs : djs.filter((d) => pickedIds.includes(d.id));
    const form = useForm({
        title: event?.title ?? '',
        type: event?.type ?? 'dj_set',
        artist: event?.artist ?? '',
        starts_at: toLocalInput(event?.starts_at) || (date ? `${date}T17:00` : ''),
        ends_at: toLocalInput(event?.ends_at) || (date ? `${date}T20:00` : ''),
        description: event?.description ?? '',
        video_url: event?.video_url ?? '',
        stream_url: event?.stream_url ?? '',
        lineup: startingDjs.map((d) => ({ dj_id: d.id, set_start: d.pivot?.set_start ?? '', set_end: d.pivot?.set_end ?? '' })),
        return_to: fromCalendar ? 'calendar' : 'list',
        is_published: event?.is_published ?? false,
        image: null,
        remove_image: false,
    });

    // Moving the start to another day takes a same-day end along with it.
    let prevStartDay = form.starts_at.slice(0, 10);
    $effect(() => {
        const day = (form.starts_at || '').slice(0, 10);
        if (day && prevStartDay && day !== prevStartDay && (form.ends_at || '').slice(0, 10) === prevStartDay) {
            form.ends_at = day + form.ends_at.slice(10);
        }
        prevStartDay = day;
    });

    // Quick presets for the daily rhythm (12-15, 15-17, 17-20)
    function preset(start, end) {
        const day = (form.starts_at || new Date().toISOString()).slice(0, 10);
        form.starts_at = `${day}T${start}`;
        form.ends_at = `${day}T${end}`;
    }

    function submit(e) {
        e.preventDefault();
        if (isEdit) {
            // File uploads need POST with a spoofed PUT.
            form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/events/${event.slug}`, { forceFormData: true });
        } else {
            form.post('/admin/events', { forceFormData: true });
        }
    }

    // Line-up: several DJs per event, each with an optional set time.
    let pick = $state('');
    const djName = (id) => djs.find((d) => d.id === +id)?.name ?? '?';
    const available = $derived(djs.filter((d) => !form.lineup.some((r) => +r.dj_id === d.id)));

    function addDj(id) {
        if (!id) return;
        const last = form.lineup.at(-1);
        form.lineup = [...form.lineup, { dj_id: +id, set_start: last ? last.set_end : (form.starts_at || '').slice(11, 16), set_end: '' }];
        pick = '';
    }
    function removeDj(i) {
        form.lineup = form.lineup.filter((_, j) => j !== i);
    }
    function move(i, dir) {
        const rows = [...form.lineup];
        const j = i + dir;
        if (j < 0 || j >= rows.length) return;
        [rows[i], rows[j]] = [rows[j], rows[i]];
        form.lineup = rows;
    }

    let newDj = $state('');
    function quickAdd() {
        const name = newDj.trim();
        if (!name) return;
        router.post('/admin/djs', { name, quick: true }, {
            preserveState: true,
            preserveScroll: true,
            only: ['djs', 'flash', 'errors'],
            onSuccess: () => {
                const created = djs.find((d) => d.name === name);
                if (created) addDj(created.id);
                newDj = '';
            },
        });
    }
</script>

<Admin title={isEdit ? 'Уреди настан' : 'Нов настан'}>
    <form onsubmit={submit} class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <div class="card space-y-5 p-6">
            <div>
                <label class="label" for="title">Наслов</label>
                <input id="title" class="field" bind:value={form.title} placeholder="пр. Sunday Soul Session" />
                {#if form.errors.title}<p class="error">{form.errors.title}</p>{/if}
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="type">Тип</label>
                    <select id="type" class="field" bind:value={form.type}>
                        {#each Object.entries(types) as [v, l]}<option value={v}>{l}</option>{/each}
                    </select>
                </div>
                <div>
                    <label class="label" for="artist">Име на сајтот <span class="text-muted/60">(празно = имиња на DJ-ите)</span></label>
                    <input id="artist" class="field" bind:value={form.artist} />
                    {#if form.errors.artist}<p class="error">{form.errors.artist}</p>{/if}
                </div>
            </div>
            <div class="space-y-3 rounded-xl border border-line p-4">
                <p class="label">DJ line-up</p>
                {#each form.lineup as row, i (row.dj_id)}
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="min-w-32 flex-1 font-medium">{djName(row.dj_id)}</span>
                        <input type="time" class="field w-28! py-1.5!" aria-label="Почеток на сет" bind:value={row.set_start} />
                        <span class="text-muted">–</span>
                        <input type="time" class="field w-28! py-1.5!" aria-label="Крај на сет" bind:value={row.set_end} />
                        <button type="button" class="px-1 text-muted hover:text-cream" title="Нагоре" onclick={() => move(i, -1)}>↑</button>
                        <button type="button" class="px-1 text-muted hover:text-cream" title="Надолу" onclick={() => move(i, 1)}>↓</button>
                        <button type="button" class="px-1 text-muted hover:text-red-400" title="Отстрани" onclick={() => removeDj(i)}>✕</button>
                    </div>
                    {#if form.errors[`lineup.${i}.set_start`] || form.errors[`lineup.${i}.set_end`]}<p class="error">Внеси време како 17:00</p>{/if}
                {:else}
                    <p class="text-sm text-muted">Нема додадено DJ.</p>
                {/each}
                <div class="flex flex-wrap gap-2 pt-1">
                    <select class="field flex-1" bind:value={pick} onchange={() => addDj(pick)} aria-label="Додај DJ">
                        <option value="">+ Додај DJ од листата…</option>
                        {#each available as d (d.id)}<option value={d.id}>{d.name}{d.is_resident ? ' (резидент)' : ''}</option>{/each}
                    </select>
                    <input class="field w-44! flex-none" placeholder="или нов DJ" bind:value={newDj} onkeydown={(e) => { if (e.key === 'Enter') { e.preventDefault(); quickAdd(); } }} />
                    <button type="button" class="btn-ghost" onclick={quickAdd} disabled={!newDj.trim()}>Додај</button>
                </div>
                {#if form.errors.lineup}<p class="error">{form.errors.lineup}</p>{/if}
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="starts_at">Почеток</label>
                    <DateTimePicker id="starts_at" label="Почеток" defaultTime="17:00" bind:value={form.starts_at} />
                    {#if form.errors.starts_at}<p class="error">{form.errors.starts_at}</p>{/if}
                </div>
                <div>
                    <label class="label" for="ends_at">Крај <span class="text-muted/60">(по избор)</span></label>
                    <DateTimePicker id="ends_at" label="Крај" defaultTime="20:00" clearable bind:value={form.ends_at} />
                    {#if form.errors.ends_at}<p class="error">{form.errors.ends_at}</p>{/if}
                </div>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="py-1 text-muted">Брзо:</span>
                <button type="button" class="rounded-full border border-line px-3 py-1 hover:border-amber" onclick={() => preset('12:00', '15:00')}>12–15</button>
                <button type="button" class="rounded-full border border-line px-3 py-1 hover:border-amber" onclick={() => preset('15:00', '17:00')}>15–17</button>
                <button type="button" class="rounded-full border border-line px-3 py-1 hover:border-amber" onclick={() => preset('17:00', '20:00')}>17–20</button>
            </div>
            <div>
                <label class="label" for="description">Опис</label>
                <textarea id="description" rows="6" class="field" bind:value={form.description}></textarea>
                {#if form.errors.description}<p class="error">{form.errors.description}</p>{/if}
            </div>
            <div>
                <label class="label" for="stream_url">Линк за видео стрим во живо <span class="text-muted/60">(YouTube Live, Instagram, TikTok…)</span></label>
                <input id="stream_url" type="url" class="field" placeholder="https://youtube.com/live/..." bind:value={form.stream_url} />
                {#if form.errors.stream_url}<p class="error">{form.errors.stream_url}</p>{/if}
            </div>
            <div>
                <label class="label" for="video_url">Снимка од сетот (YouTube) <span class="text-muted/60">(по избор, после настанот)</span></label>
                <input id="video_url" type="url" class="field" placeholder="https://youtube.com/watch?v=..." bind:value={form.video_url} />
                {#if form.errors.video_url}<p class="error">{form.errors.video_url}</p>{/if}
            </div>
        </div>

        <div class="space-y-6">
            <div class="card space-y-4 p-6">
                <label class="flex items-center gap-3">
                    <input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_published} />
                    <span>Објавен на сајтот</span>
                </label>
                <button type="submit" class="btn-primary w-full" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
                <Link href={fromCalendar ? `/admin/calendar?month=${(form.starts_at || '').slice(0, 7)}` : '/admin/events'} class="btn-ghost w-full">Откажи</Link>
            </div>
            <div class="card space-y-3 p-6">
                <p class="label">Слика / постер</p>
                {#if event?.image_url && !form.remove_image}
                    <img src={event.image_url} alt="" class="rounded-xl border border-line" />
                    <button type="button" class="text-sm text-muted hover:text-red-400" onclick={() => (form.remove_image = true)}>Отстрани слика</button>
                {/if}
                <input type="file" accept="image/*" class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-smoke file:px-4 file:py-2 file:text-cream" onchange={(e) => (form.image = e.currentTarget.files[0] ?? null)} />
                {#if form.errors.image}<p class="error">{form.errors.image}</p>{/if}
            </div>
        </div>
    </form>
</Admin>
