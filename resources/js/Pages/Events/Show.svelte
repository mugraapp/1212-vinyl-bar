<script>
    import { Link } from '@inertiajs/svelte';
    import Site from '../../Layouts/Site.svelte';
    import EventCard from '../../Components/EventCard.svelte';
    import VideoEmbed from '../../Components/VideoEmbed.svelte';
    import { fullDate, timeRange } from '../../lib/format.js';

    let { event, more } = $props();
</script>

<svelte:head>
    <title>{event.title} · 1212 Vinyl Bar</title>
    {#if event.description}<meta name="description" content={event.description.slice(0, 160)} />{/if}
    {#if event.image_url}<meta property="og:image" content={event.image_url} />{/if}
</svelte:head>

<Site>
    <article class="container-site py-12">
        <Link href="/nastani" class="text-sm text-muted hover:text-glow">← Сите настани</Link>
        <div class="mt-6 grid gap-10 md:grid-cols-[1fr_20rem]">
            <div>
                <p class="eyebrow">{event.type_label}</p>
                <h1 class="mt-3 text-4xl font-bold sm:text-5xl">{event.title}</h1>
                {#if event.artist}<p class="mt-3 font-display text-xl text-glow">{event.artist}</p>{/if}

                {#if event.image_url}
                    <img src={event.image_url} alt={event.title} class="mt-8 w-full rounded-2xl border border-line object-cover" />
                {/if}

                {#if event.description}
                    <div class="mt-8 max-w-prose text-lg whitespace-pre-line text-cream/90">{event.description}</div>
                {/if}

                {#if event.youtube_id}
                    <div class="mt-10"><VideoEmbed id={event.youtube_id} title={event.title} /></div>
                {:else if event.video_url}
                    <a href={event.video_url} target="_blank" rel="noopener" class="btn-ghost mt-8">Погледни го сетот</a>
                {/if}
            </div>

            <aside class="card h-fit p-6 md:sticky md:top-24">
                <p class="eyebrow">Кога</p>
                <p class="mt-2 text-cream capitalize">{fullDate(event.starts_at)}</p>
                <p class="mt-1 font-display text-2xl text-glow">{timeRange(event.starts_at, event.ends_at)}</p>
                <p class="eyebrow mt-6">Каде</p>
                <p class="mt-2 text-muted">1212 Vinyl Bar</p>
                <Link href="/#poseti" class="btn-ghost mt-6 w-full">Како до нас</Link>
            </aside>
        </div>
    </article>

    {#if more.length}
        <section class="container-site py-6">
            <h2 class="text-2xl font-bold">Уште наскоро</h2>
            <div class="mt-6 grid gap-3 md:grid-cols-3">
                {#each more as e (e.id)}<EventCard event={e} />{/each}
            </div>
        </section>
    {/if}
</Site>
