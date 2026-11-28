<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { toLocalInput } from '../../../lib/format.js';

    let { event, types } = $props();

    const isEdit = !!event;
    const form = useForm({
        title: event?.title ?? '',
        type: event?.type ?? 'dj_set',
        artist: event?.artist ?? '',
        starts_at: toLocalInput(event?.starts_at) || '',
        ends_at: toLocalInput(event?.ends_at) || '',
        description: event?.description ?? '',
        video_url: event?.video_url ?? '',
        is_published: event?.is_published ?? false,
        image: null,
        remove_image: false,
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
                    <label class="label" for="artist">DJ / изведувач</label>
                    <input id="artist" class="field" bind:value={form.artist} />
                    {#if form.errors.artist}<p class="error">{form.errors.artist}</p>{/if}
                </div>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="starts_at">Почеток</label>
                    <input id="starts_at" type="datetime-local" class="field" bind:value={form.starts_at} />
                    {#if form.errors.starts_at}<p class="error">{form.errors.starts_at}</p>{/if}
                </div>
                <div>
                    <label class="label" for="ends_at">Крај <span class="text-muted/60">(по избор)</span></label>
                    <input id="ends_at" type="datetime-local" class="field" bind:value={form.ends_at} />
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
                <label class="label" for="video_url">YouTube линк од сетот <span class="text-muted/60">(по избор)</span></label>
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
                <Link href="/admin/events" class="btn-ghost w-full">Откажи</Link>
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
