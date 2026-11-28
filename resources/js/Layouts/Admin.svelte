<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import Logo from '../Components/Logo.svelte';
    import Flash from '../Components/Flash.svelte';

    let { title, actions, children } = $props();

    const nav = [
        { href: '/admin', label: 'Преглед', exact: true },
        { href: '/admin/calendar', label: 'Календар' },
        { href: '/admin/events', label: 'Настани' },
        { href: '/admin/djs', label: 'DJ-и' },
        { href: '/admin/courses', label: 'DJ школа' },
        { href: '/admin/purchases', label: 'Набавки' },
        { href: '/admin/fiscal', label: 'Каса' },
        { href: '/admin/schedule', label: 'Распоред' },
        { href: '/admin/employees', label: 'Вработени' },
        { href: '/admin/payroll', label: 'Плата' },
        { href: '/admin/enrollments', label: 'Пријави' },
    ];
    const active = (item) => (item.exact ? page.url === item.href : page.url.startsWith(item.href));
</script>

<svelte:head><title>{title} · 1212 Admin</title></svelte:head>

<div class="min-h-dvh">
    <header class="border-b border-line bg-coal">
        <div class="container-site flex h-14 items-center justify-between gap-4">
            <div class="flex items-center gap-6 overflow-x-auto">
                <Link href="/admin" class="shrink-0"><Logo class="text-xl" /></Link>
                <nav class="flex gap-1 text-sm">
                    {#each nav as item}
                        <Link href={item.href} class="rounded-lg px-3 py-1.5 whitespace-nowrap {active(item) ? 'bg-smoke text-glow' : 'text-muted hover:text-cream'}">{item.label}</Link>
                    {/each}
                </nav>
            </div>
            <div class="flex shrink-0 items-center gap-3 text-sm">
                <a href="/" target="_blank" class="hidden text-muted hover:text-cream sm:inline">Сајт ↗</a>
                <button class="text-muted hover:text-cream" onclick={() => router.post('/logout')}>Одјава</button>
            </div>
        </div>
    </header>

    <main class="container-site py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">{title}</h1>
            {#if actions}<div class="flex gap-2">{@render actions()}</div>{/if}
        </div>
        {@render children()}
    </main>
</div>

<Flash />
