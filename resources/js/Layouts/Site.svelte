<script>
    import { Link, page } from '@inertiajs/svelte';
    import Logo from '../Components/Logo.svelte';
    import Flash from '../Components/Flash.svelte';

    let { children } = $props();
    let open = $state(false);

    const nav = [
        { href: '/nastani', label: 'Настани' },
        { href: '/dj-skola', label: 'DJ школа' },
        { href: '/klub-1212', label: 'Клуб 1212' },
        { href: '/#poseti', label: 'Посети нè' },
    ];
    const bar = $derived(page.props.bar);
    const isActive = (href) => !href.includes('#') && page.url.startsWith(href);
</script>

<div class="flex min-h-dvh flex-col">
    <header class="sticky top-0 z-40 border-b border-line/60 bg-ink/85 backdrop-blur">
        <div class="container-site flex h-16 items-center justify-between">
            <Link href="/" class="flex items-baseline gap-2" aria-label="1212 Vinyl Bar, почетна">
                <Logo class="text-2xl" />
                <span class="hidden text-xs font-semibold tracking-[0.25em] text-muted uppercase sm:inline">Vinyl Bar</span>
            </Link>
            <nav class="hidden items-center gap-7 text-sm font-medium md:flex">
                {#each nav as item}
                    <Link href={item.href} class={isActive(item.href) ? 'text-glow' : 'text-cream/80 hover:text-glow'}>{item.label}</Link>
                {/each}
                <Link href="/dj-skola#prijava" class="btn-primary">Запиши се</Link>
            </nav>
            <button class="-mr-2 p-2 md:hidden" onclick={() => (open = !open)} aria-expanded={open} aria-label="Мени">
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2">
                    {#if open}<path d="M6 6l12 12M18 6L6 18" />{:else}<path d="M4 7h16M4 12h16M4 17h16" />{/if}
                </svg>
            </button>
        </div>
        {#if open}
            <nav class="container-site flex flex-col gap-1 pb-4 md:hidden">
                {#each nav as item}
                    <Link href={item.href} class="rounded-lg px-2 py-2.5 text-cream/90 hover:bg-coal" onclick={() => (open = false)}>{item.label}</Link>
                {/each}
                <Link href="/dj-skola#prijava" class="btn-primary mt-2" onclick={() => (open = false)}>Запиши се во DJ школа</Link>
            </nav>
        {/if}
    </header>

    <main class="flex-1">
        {@render children()}
    </main>

    <footer class="mt-24 border-t border-line">
        <div class="container-site grid gap-10 py-12 sm:grid-cols-3">
            <div>
                <Logo class="text-3xl" />
                <p class="mt-3 text-sm text-muted">{bar.tagline}</p>
            </div>
            <div class="text-sm">
                <p class="eyebrow">Отворено</p>
                <p class="mt-2 text-cream">{bar.hours}</p>
                <p class="mt-1 text-muted">{bar.address}</p>
                {#if bar.phone}<p class="mt-1"><a class="text-muted hover:text-glow" href={`tel:${bar.phone}`}>{bar.phone}</a></p>{/if}
                {#if bar.email}<p class="mt-1"><a class="text-muted hover:text-glow" href={`mailto:${bar.email}`}>{bar.email}</a></p>{/if}
            </div>
            <div class="text-sm">
                <p class="eyebrow">Следи нè</p>
                <ul class="mt-2 space-y-1">
                    {#if bar.instagram}<li><a class="text-cream hover:text-glow" href={bar.instagram} target="_blank" rel="noopener">Instagram</a></li>{/if}
                    {#if bar.youtube}<li><a class="text-cream hover:text-glow" href={bar.youtube} target="_blank" rel="noopener">YouTube</a></li>{/if}
                    {#if bar.tiktok}<li><a class="text-cream hover:text-glow" href={bar.tiktok} target="_blank" rel="noopener">TikTok</a></li>{/if}
                    {#if !bar.instagram && !bar.youtube && !bar.tiktok}<li class="text-muted">Профилите наскоро</li>{/if}
                </ul>
            </div>
        </div>
        <div class="container-site flex justify-between border-t border-line/60 py-5 text-xs text-muted">
            <span>© {new Date().getFullYear()} 1212 Vinyl Bar · <Link href="/klub-1212" class="hover:text-cream">Во чест на Клуб 1212</Link></span>
            <Link href="/admin" class="hover:text-cream">Админ</Link>
        </div>
    </footer>
</div>

<Flash />
