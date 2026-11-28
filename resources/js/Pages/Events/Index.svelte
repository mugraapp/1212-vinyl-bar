<script>
    import Site from '../../Layouts/Site.svelte';
    import EventCard from '../../Components/EventCard.svelte';

    let { upcoming, past } = $props();
</script>

<svelte:head><title>Настани · 1212 Vinyl Bar</title></svelte:head>

<Site>
    <section class="container-site pt-12 pb-6">
        <p class="eyebrow">Програма</p>
        <h1 class="mt-3 text-4xl font-bold sm:text-5xl">Настани</h1>
        <p class="mt-4 max-w-xl text-muted">DJ сетови на винил секоја вечер од 17 часот, гости викенд, отворени часови од школата и маркети со локални брендови.</p>
    </section>

    <section class="container-site py-6">
        {#if upcoming.length}
            <div class="grid gap-3 md:grid-cols-2">
                {#each upcoming as event (event.id)}
                    <EventCard {event} />
                {/each}
            </div>
        {:else}
            <p class="card p-6 text-muted">Во моментов нема најавени настани. Наскоро нова програма.</p>
        {/if}
    </section>

    {#if past.length}
        <section class="container-site py-12">
            <h2 class="text-2xl font-bold">Минати настани</h2>
            <div class="mt-6 grid gap-3 opacity-80 md:grid-cols-2">
                {#each past as event (event.id)}
                    <EventCard {event} />
                {/each}
            </div>
        </section>
    {/if}
</Site>
