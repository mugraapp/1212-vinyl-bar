<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { dj } = $props();

    const form = useForm({
        name: dj?.name ?? '',
        real_name: dj?.real_name ?? '',
        phone: dj?.phone ?? '',
        instagram: dj?.instagram ?? '',
        soundcloud: dj?.soundcloud ?? '',
        genres: dj?.genres ?? '',
        is_resident: dj?.is_resident ?? false,
        notes: dj?.notes ?? '',
    });

    function submit(e) {
        e.preventDefault();
        dj ? form.put(`/admin/djs/${dj.id}`) : form.post('/admin/djs');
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
        <label class="flex items-center gap-3">
            <input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_resident} />
            <span>Резидент DJ</span>
        </label>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
            <Link href="/admin/djs" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
