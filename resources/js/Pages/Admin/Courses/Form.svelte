<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { course, formats } = $props();

    const form = useForm({
        name: course?.name ?? '',
        format: course?.format ?? 'course',
        summary: course?.summary ?? '',
        description: course?.description ?? '',
        duration: course?.duration ?? '',
        max_students: course?.max_students ?? '',
        price_eur: course?.price_eur ?? '',
        price_unit: course?.price_unit ?? '',
        is_active: course?.is_active ?? true,
        sort: course?.sort ?? 0,
    });

    function submit(e) {
        e.preventDefault();
        course ? form.put(`/admin/courses/${course.id}`) : form.post('/admin/courses');
    }
</script>

<Admin title={course ? 'Уреди програма' : 'Нова програма'}>
    <form onsubmit={submit} class="card max-w-3xl space-y-5 p-6">
        <div class="grid gap-5 sm:grid-cols-[2fr_1fr]">
            <div>
                <label class="label" for="name">Име</label>
                <input id="name" class="field" bind:value={form.name} />
                {#if form.errors.name}<p class="error">{form.errors.name}</p>{/if}
            </div>
            <div>
                <label class="label" for="format">Формат</label>
                <select id="format" class="field" bind:value={form.format}>
                    {#each Object.entries(formats) as [v, l]}<option value={v}>{l}</option>{/each}
                </select>
            </div>
        </div>
        <div>
            <label class="label" for="summary">Краток опис (една реченица)</label>
            <input id="summary" class="field" bind:value={form.summary} />
            {#if form.errors.summary}<p class="error">{form.errors.summary}</p>{/if}
        </div>
        <div>
            <label class="label" for="description">Детален опис</label>
            <textarea id="description" rows="4" class="field" bind:value={form.description}></textarea>
        </div>
        <div class="grid gap-5 sm:grid-cols-4">
            <div>
                <label class="label" for="duration">Траење</label>
                <input id="duration" class="field" placeholder="пр. 4 недели" bind:value={form.duration} />
            </div>
            <div>
                <label class="label" for="max_students">Макс. ученици</label>
                <input id="max_students" type="number" min="1" class="field" bind:value={form.max_students} />
                {#if form.errors.max_students}<p class="error">{form.errors.max_students}</p>{/if}
            </div>
            <div>
                <label class="label" for="price_eur">Цена (€)</label>
                <input id="price_eur" type="number" min="0" class="field" placeholder="празно = наскоро" bind:value={form.price_eur} />
                {#if form.errors.price_eur}<p class="error">{form.errors.price_eur}</p>{/if}
            </div>
            <div>
                <label class="label" for="price_unit">По</label>
                <input id="price_unit" class="field" placeholder="час, курс…" bind:value={form.price_unit} />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-6">
            <label class="flex items-center gap-3"><input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_active} /> Активна (се прикажува на сајтот)</label>
            <label class="flex items-center gap-2 text-sm text-muted">Редослед <input type="number" min="0" class="field w-20 py-1.5" bind:value={form.sort} /></label>
        </div>
        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-primary" disabled={form.processing}>Зачувај</button>
            <Link href="/admin/courses" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
