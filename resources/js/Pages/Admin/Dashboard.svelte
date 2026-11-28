<script>
    import { Link } from '@inertiajs/svelte';
    import Admin from '../../Layouts/Admin.svelte';
    import { dayMonth, timeRange } from '../../lib/format.js';

    let { upcoming, newEnrollments, stats } = $props();

    const tiles = $derived([
        { label: 'Претстојни настани', value: stats.upcoming, href: '/admin/events' },
        { label: 'Нацрти (не се објавени)', value: stats.drafts, href: '/admin/events' },
        { label: 'Нови пријави', value: stats.newEnrollments, href: '/admin/enrollments?status=new' },
        { label: 'Запишани ученици', value: stats.enrolled, href: '/admin/enrollments?status=enrolled' },
    ]);
</script>

<Admin title="Преглед">
    {#snippet actions()}
        <Link href="/admin/events/create" class="btn-primary">+ Нов настан</Link>
    {/snippet}

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {#each tiles as t}
            <Link href={t.href} class="card p-5 hover:border-amber/50">
                <p class="font-display text-3xl text-glow">{t.value}</p>
                <p class="mt-1 text-sm text-muted">{t.label}</p>
            </Link>
        {/each}
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-sans text-base font-semibold">Наредни настани</h2>
            <ul class="mt-3 divide-y divide-line">
                {#each upcoming as e (e.id)}
                    <li class="flex items-center justify-between gap-3 py-3 text-sm">
                        <Link href={`/admin/events/${e.slug}/edit`} class="min-w-0 hover:text-glow">
                            <span class="block truncate">{e.title}</span>
                            <span class="text-muted">{dayMonth(e.starts_at)} · {timeRange(e.starts_at, e.ends_at)}</span>
                        </Link>
                        {#if !e.is_published}<span class="rounded-full bg-smoke px-2 py-0.5 text-xs text-muted">нацрт</span>{/if}
                    </li>
                {:else}
                    <li class="py-3 text-sm text-muted">Нема претстојни настани.</li>
                {/each}
            </ul>
        </section>

        <section class="card p-5">
            <h2 class="font-sans text-base font-semibold">Нови пријави за DJ школа</h2>
            <ul class="mt-3 divide-y divide-line">
                {#each newEnrollments as en (en.id)}
                    <li class="py-3 text-sm">
                        <span class="block">{en.name} <span class="text-muted">· {en.course?.name}</span></span>
                        <a href={`mailto:${en.email}`} class="text-muted hover:text-glow">{en.email}</a>
                        {#if en.phone}<span class="text-muted"> · {en.phone}</span>{/if}
                    </li>
                {:else}
                    <li class="py-3 text-sm text-muted">Нема нови пријави.</li>
                {/each}
            </ul>
            <Link href="/admin/enrollments" class="mt-3 inline-block text-sm text-amber hover:text-glow">Сите пријави →</Link>
        </section>
    </div>
</Admin>
