<script>
    import { Link } from '@inertiajs/svelte';
    import { day, monthShort, weekday, timeRange } from '../lib/format.js';

    let { event } = $props();
</script>

<Link href={`/nastani/${event.slug}`} class="card group flex gap-4 p-4 transition hover:border-amber/60 sm:p-5">
    <div class="flex w-16 shrink-0 flex-col items-center justify-center rounded-xl bg-ink py-3 text-center">
        <span class="font-display text-xl leading-none text-glow">{day(event.starts_at)}</span>
        <span class="mt-1 text-xs text-muted uppercase">{monthShort(event.starts_at)}</span>
    </div>
    <div class="min-w-0 flex-1">
        <p class="eyebrow">{event.type_label}</p>
        <h3 class="mt-1 truncate text-base font-semibold text-cream group-hover:text-glow">{event.title}</h3>
        <p class="mt-1 text-sm text-muted">
            <span class="capitalize">{weekday(event.starts_at)}</span> · {timeRange(event.starts_at, event.ends_at)}{event.artist ? ` · ${event.artist}` : ''}
        </p>
    </div>
</Link>
