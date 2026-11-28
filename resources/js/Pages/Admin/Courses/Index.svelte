<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { price } from '../../../lib/format.js';

    let { courses } = $props();

    function remove(c) {
        if (confirm(`Да се избрише „${c.name}“?`)) router.delete(`/admin/courses/${c.id}`);
    }
</script>

<Admin title="DJ школа: програми">
    {#snippet actions()}
        <Link href="/admin/courses/create" class="btn-primary">+ Нова програма</Link>
    {/snippet}

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        {#each courses as c (c.id)}
            <div class="card flex flex-col p-5 {c.is_active ? '' : 'opacity-60'}">
                <div class="flex items-start justify-between gap-3">
                    <p class="eyebrow">{c.format_label}</p>
                    {#if !c.is_active}<span class="rounded-full bg-smoke px-2 py-0.5 text-xs text-muted">неактивна</span>{/if}
                </div>
                <h2 class="mt-2 font-sans text-lg font-semibold">{c.name}</h2>
                <p class="mt-1 text-sm text-muted">{c.summary}</p>
                <p class="mt-4 text-sm"><span class="text-glow">{price(c)}</span> · {c.enrollments_count} пријави</p>
                <div class="mt-4 flex gap-4 text-sm">
                    <Link href={`/admin/courses/${c.id}/edit`} class="text-amber hover:text-glow">Уреди</Link>
                    <Link href={`/admin/enrollments?course=${c.id}`} class="text-muted hover:text-cream">Пријави</Link>
                    <button class="ml-auto text-muted hover:text-red-400" onclick={() => remove(c)}>Избриши</button>
                </div>
            </div>
        {/each}
    </div>
</Admin>
