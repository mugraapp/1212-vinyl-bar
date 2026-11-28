<script>
    import { Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { dayMonth as date } from '../../../lib/format.js';

    let { enrollments, filters, statuses, levels, courses } = $props();

    const badge = {
        new: 'bg-amber/20 text-glow',
        contacted: 'bg-sky-500/15 text-sky-300',
        enrolled: 'bg-emerald-500/15 text-emerald-300',
        cancelled: 'bg-smoke text-muted',
    };

    function filter(key, value) {
        router.get('/admin/enrollments', { ...filters, [key]: value || undefined }, { preserveState: true, replace: true });
    }

    function setStatus(en, status) {
        router.patch(`/admin/enrollments/${en.id}`, { status, notes: en.notes }, { preserveScroll: true });
    }

    function saveNotes(en, notes) {
        if (notes === (en.notes ?? '')) return;
        router.patch(`/admin/enrollments/${en.id}`, { status: en.status, notes }, { preserveScroll: true });
    }

</script>

<Admin title="Пријави за DJ школа">
    <div class="mb-4 flex flex-wrap gap-3">
        <select class="field w-auto py-2" value={filters.status ?? ''} onchange={(e) => filter('status', e.currentTarget.value)}>
            <option value="">Сите статуси</option>
            {#each Object.entries(statuses) as [v, l]}<option value={v}>{l}</option>{/each}
        </select>
        <select class="field w-auto py-2" value={filters.course ?? ''} onchange={(e) => filter('course', e.currentTarget.value)}>
            <option value="">Сите програми</option>
            {#each courses as c}<option value={String(c.id)}>{c.name}</option>{/each}
        </select>
    </div>

    <div class="space-y-3">
        {#each enrollments.data as en (en.id)}
            <div class="card grid gap-4 p-5 md:grid-cols-[1fr_1fr_12rem]">
                <div class="min-w-0">
                    <p class="font-semibold">{en.name}</p>
                    <p class="text-sm"><a href={`mailto:${en.email}`} class="text-amber hover:text-glow">{en.email}</a></p>
                    {#if en.phone}<p class="text-sm"><a href={`tel:${en.phone}`} class="text-muted hover:text-cream">{en.phone}</a></p>{/if}
                    <p class="mt-2 text-xs text-muted">{en.course?.name} · {levels[en.level] ?? en.level} · {date(en.created_at)}</p>
                </div>
                <div class="space-y-2 text-sm">
                    {#if en.message}<p class="text-cream/90">„{en.message}“</p>{/if}
                    <textarea rows="2" class="field text-sm" placeholder="Интерни белешки…" value={en.notes ?? ''} onblur={(e) => saveNotes(en, e.currentTarget.value)}></textarea>
                </div>
                <div>
                    <span class="inline-block rounded-full px-2.5 py-0.5 text-xs {badge[en.status]}">{statuses[en.status]}</span>
                    <select class="field mt-2 py-2 text-sm" value={en.status} onchange={(e) => setStatus(en, e.currentTarget.value)} aria-label="Статус">
                        {#each Object.entries(statuses) as [v, l]}<option value={v}>{l}</option>{/each}
                    </select>
                </div>
            </div>
        {:else}
            <p class="card p-6 text-muted">Нема пријави.</p>
        {/each}
    </div>

    {#if enrollments.last_page > 1}
        <nav class="mt-6 flex flex-wrap gap-1">
            {#each enrollments.links as l}
                {#if l.url}
                    <Link href={l.url} preserveScroll class="rounded-lg px-3 py-1.5 text-sm {l.active ? 'bg-smoke text-glow' : 'text-muted hover:text-cream'}">{@html l.label}</Link>
                {:else}
                    <span class="px-3 py-1.5 text-sm text-muted/50">{@html l.label}</span>
                {/if}
            {/each}
        </nav>
    {/if}
</Admin>
