<script>
    // Shows the YouTube thumbnail first and loads the player only on click,
    // so the page stays fast and no YouTube cookies are set until then.
    let { id, title = 'DJ сет' } = $props();
    let playing = $state(false);
</script>

<div class="relative aspect-video overflow-hidden rounded-2xl border border-line bg-coal">
    {#if playing}
        <iframe
            class="absolute inset-0 size-full"
            src={`https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0`}
            {title}
            allow="autoplay; encrypted-media; picture-in-picture"
            allowfullscreen
        ></iframe>
    {:else}
        <button class="group absolute inset-0" onclick={() => (playing = true)} aria-label={`Пушти: ${title}`}>
            <img src={`https://i.ytimg.com/vi/${id}/hqdefault.jpg`} alt="" class="size-full object-cover opacity-70 transition group-hover:opacity-90" loading="lazy" />
            <span class="absolute inset-0 grid place-items-center">
                <span class="grid size-16 place-items-center rounded-full bg-amber text-ink shadow-xl transition group-hover:scale-105">
                    <svg viewBox="0 0 24 24" class="ml-1 size-7" fill="currentColor"><path d="M8 5v14l11-7z" /></svg>
                </span>
            </span>
        </button>
    {/if}
</div>
