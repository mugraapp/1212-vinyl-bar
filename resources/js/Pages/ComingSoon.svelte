<script>
    let { bar } = $props();

    const groups = [
        ['Винил', 'DJ', 'Култура'],
        ['Кафе', 'Коктели', 'Дели'],
        ['Облека & мерч'],
    ];

    const mapUrl = $derived(
        bar.map_url || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(bar.address)}`,
    );
    const instagram = $derived(bar.instagram || 'https://www.instagram.com/1212.vinyl/');
    const handle = $derived('@' + instagram.replace(/\/+$/, '').split('/').pop());
</script>

<svelte:head>
    <title>1212 Vinyl Bar · Наскоро · Отворање февруари 2027</title>
    <meta
        name="description"
        content="1212 Vinyl Bar, Скопје. Винил, DJ, кафе, коктели и дели. Отворање февруари 2027, секој ден 12–20ч."
    />
</svelte:head>

<div class="relative flex min-h-dvh flex-col overflow-hidden">
    <!-- The record, as on the welcome post -->
    <div class="pointer-events-none absolute -top-[min(40vw,330px)] -right-[min(45vw,330px)] size-[min(90vw,900px)]" aria-hidden="true">
        <div class="record absolute inset-0 rounded-full"></div>
        <div class="sheen absolute inset-0 rounded-full"></div>
        <div class="label absolute inset-[33.3%] rounded-full"></div>
    </div>

    <main class="relative mx-auto flex w-full max-w-5xl flex-1 flex-col px-6 pt-10 pb-8 sm:px-10 sm:pt-14">
        <p class="font-display text-xs font-medium tracking-[0.32em] text-amber uppercase sm:text-sm">1212 Vinyl Bar · Skopje</p>

        <div class="mt-[clamp(9rem,30vh,18rem)]">
            <p class="font-display text-sm font-medium tracking-[0.26em] text-muted uppercase">Наскоро</p>
            <h1 class="mt-3 text-5xl leading-none font-black sm:text-7xl">
                12<span class="text-amber">12</span> Vinyl Bar
            </h1>
            <p class="mt-4 font-display text-2xl font-bold text-amber sm:text-4xl">Плочата пак се врти.</p>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-muted sm:text-xl">
                Истото место каде што беше <b class="font-semibold text-cream">Клуб 1212</b>, сега преку ден.
                Дневен бар за музика, разговор и добар вкус.
            </p>

            <div class="mt-8 flex flex-col gap-2 font-display text-lg font-medium sm:text-2xl">
                {#each groups as items}
                    <p>
                        {#each items as item, i}{#if i}<span class="px-2 text-amber">·</span>{/if}{item}{/each}
                    </p>
                {/each}
            </div>
        </div>

        <div class="mt-auto pt-14">
            <div class="grid gap-8 border-t border-line pt-8 sm:grid-cols-[1fr_auto] sm:items-end">
                <div>
                    <p class="font-display text-xs font-medium tracking-[0.26em] text-muted uppercase">Отворање</p>
                    <p class="mt-2 font-display text-4xl leading-none font-black text-glow sm:text-5xl">Февруари 2027</p>
                </div>
                <div class="space-y-1.5 text-base sm:text-right sm:text-lg">
                    <p>Секој ден <span class="font-semibold text-amber">12–20ч</span></p>
                    <p>
                        <a href={mapUrl} target="_blank" rel="noopener" class="underline decoration-line underline-offset-4 hover:text-glow hover:decoration-amber">{bar.address}</a>
                    </p>
                    <p>
                        <a href={instagram} target="_blank" rel="noopener" class="font-semibold text-amber hover:text-glow">Instagram {handle}</a>
                    </p>
                    {#if bar.email}
                        <p><a href="mailto:{bar.email}" class="text-cream/90 hover:text-glow">{bar.email}</a></p>
                    {/if}
                </div>
            </div>
        </div>
    </main>
</div>

<style>
    .record {
        background: repeating-radial-gradient(circle, #0a0706 0 5px, #2a201a 5px 6.5px);
        box-shadow: 0 0 0 1px var(--color-line);
        opacity: 0.85;
    }
    .sheen {
        background: conic-gradient(
            from 20deg,
            transparent 0 10%,
            rgb(246 178 92 / 0.13) 14%,
            transparent 20% 60%,
            rgb(246 178 92 / 0.09) 64%,
            transparent 70%
        );
        animation: spin 24s linear infinite;
    }
    .label {
        background: radial-gradient(circle at 45% 40%, var(--color-glow), var(--color-amber));
    }
    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .sheen {
            animation: none;
        }
    }
</style>
