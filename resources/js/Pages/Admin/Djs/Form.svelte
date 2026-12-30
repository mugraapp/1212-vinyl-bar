<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { shrinkImage } from '../../../lib/image.js';

    let { dj, maxPhotos, maxPhotoKb } = $props();

    const form = useForm({
        name: dj?.name ?? '',
        real_name: dj?.real_name ?? '',
        phone: dj?.phone ?? '',
        instagram: dj?.instagram ?? '',
        soundcloud: dj?.soundcloud ?? '',
        genres: dj?.genres ?? '',
        is_resident: dj?.is_resident ?? false,
        notes: dj?.notes ?? '',
        new_photos: [],
        remove_photos: [],
    });

    const current = $derived((dj?.photo_items ?? []).filter((p) => !form.remove_photos.includes(p.path)));
    const free = $derived(maxPhotos - current.length - form.new_photos.length);
    const photoErrors = $derived([...new Set(Object.entries(form.errors).filter(([k]) => k.startsWith('new_photos')).map(([, v]) => v))]);
    let shrinking = $state(false);

    async function addPhotos(e) {
        const input = e.currentTarget;
        const files = [...input.files].slice(0, free);
        shrinking = true;
        const ready = await Promise.all(files.map((f) => shrinkImage(f, maxPhotoKb * 1024)));
        form.new_photos = [...form.new_photos, ...ready];
        shrinking = false;
        input.value = '';
    }

    // Object URLs for the previews of photos that are not saved yet.
    let previews = $state([]);
    $effect(() => {
        const urls = form.new_photos.map((f) => URL.createObjectURL(f));
        previews = urls;
        return () => urls.forEach((u) => URL.revokeObjectURL(u));
    });

    function submit(e) {
        e.preventDefault();
        if (dj) {
            // File uploads need POST with a spoofed PUT.
            form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/djs/${dj.id}`, { forceFormData: true });
        } else {
            form.post('/admin/djs', { forceFormData: true });
        }
    }
</script>

<Admin title={dj ? `Уреди ${dj.name}` : 'Нов DJ'}>
    <form onsubmit={submit} class="card max-w-3xl space-y-5 p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="name">DJ име</label>
                <input id="name" class="field" bind:value={form.name} />
                {#if form.errors.name}<p class="error">{form.errors.name}</p>{/if}
            </div>
            <div>
                <label class="label" for="real_name">Вистинско име <span class="text-muted/60">(интерно)</span></label>
                <input id="real_name" class="field" bind:value={form.real_name} />
            </div>
            <div>
                <label class="label" for="phone">Телефон <span class="text-muted/60">(интерно)</span></label>
                <input id="phone" type="tel" class="field" bind:value={form.phone} />
            </div>
            <div>
                <label class="label" for="genres">Жанрови</label>
                <input id="genres" class="field" placeholder="пр. disco, house, jazz" bind:value={form.genres} />
            </div>
            <div>
                <label class="label" for="instagram">Instagram</label>
                <input id="instagram" class="field" placeholder="@korisnik" bind:value={form.instagram} />
            </div>
            <div>
                <label class="label" for="soundcloud">SoundCloud / Mixcloud</label>
                <input id="soundcloud" class="field" bind:value={form.soundcloud} />
            </div>
        </div>
        <div>
            <label class="label" for="notes">Белешки <span class="text-muted/60">(хонорар, опрема, договор…)</span></label>
            <textarea id="notes" rows="3" class="field" bind:value={form.notes}></textarea>
        </div>
        <div class="space-y-3">
            <label class="label" for="photos">Слики <span class="text-muted/60">(до {maxPhotos}, поголемите се намалуваат на {maxPhotoKb} KB)</span></label>
            {#if current.length || previews.length}
                <div class="flex flex-wrap gap-4">
                    {#each current as photo (photo.path)}
                        <div class="space-y-1">
                            <a href={photo.url} target="_blank" rel="noopener"><img src={photo.url} alt={dj.name} class="size-32 rounded-xl border border-line object-cover" /></a>
                            <button type="button" class="text-sm text-muted hover:text-red-400" onclick={() => (form.remove_photos = [...form.remove_photos, photo.path])}>Отстрани</button>
                        </div>
                    {/each}
                    {#each previews as url, i (url)}
                        <div class="space-y-1">
                            <img src={url} alt="Нова слика" class="size-32 rounded-xl border border-amber object-cover" />
                            <button type="button" class="text-sm text-muted hover:text-red-400" onclick={() => (form.new_photos = form.new_photos.filter((_, j) => j !== i))}>Отстрани</button>
                        </div>
                    {/each}
                </div>
            {/if}
            {#if free > 0}
                <input id="photos" type="file" accept="image/*" multiple disabled={shrinking} class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-smoke file:px-4 file:py-2 file:text-cream" onchange={addPhotos} />
            {/if}
            {#each photoErrors as error (error)}<p class="error">{error}</p>{/each}
        </div>
        <label class="flex items-center gap-3">
            <input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_resident} />
            <span>Резидент DJ</span>
        </label>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary" disabled={form.processing || shrinking}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
            <Link href="/admin/djs" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
