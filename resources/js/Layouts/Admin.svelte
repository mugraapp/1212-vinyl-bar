<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import Logo from '../Components/Logo.svelte';
    import Flash from '../Components/Flash.svelte';

    let { title, actions, children } = $props();

    // Grouped so the bar stays readable as modules grow.
    const groups = [
        { label: 'Програма', items: [
            { href: '/admin/calendar', label: 'Календар' },
            { href: '/admin/events', label: 'Настани' },
            { href: '/admin/djs', label: 'DJ-и' },
            { href: '/admin/courses', label: 'DJ школа' },
            { href: '/admin/enrollments', label: 'Пријави' },
        ] },
        { label: 'Финансии', items: [
            { href: '/admin/purchases', label: 'Набавки' },
            { href: '/admin/suppliers', label: 'Добавувачи' },
            { href: '/admin/fiscal', label: 'Каса' },
            { href: '/admin/invoices', label: 'Фактури' },
            { href: '/admin/clients', label: 'Клиенти' },
        ] },
        { label: 'Персонал', items: [
            { href: '/admin/schedule', label: 'Распоред' },
            { href: '/admin/employees', label: 'Вработени' },
            { href: '/admin/payroll', label: 'Плата' },
        ] },
    ];
    const path = $derived(page.url.split('?')[0]);
    const active = (href) => path === href || path.startsWith(href + '/');
    const current = $derived(groups.find((g) => g.items.some((i) => active(i.href))));
</script>

<svelte:head><title>{title} · 1212 Admin</title></svelte:head>

<div class="min-h-dvh">
    <header class="border-b border-line bg-coal">
        <div class="container-site flex h-14 items-center justify-between gap-4">
            <div class="flex items-center gap-6 overflow-x-auto">
                <Link href="/admin" class="shrink-0"><Logo class="text-xl" /></Link>
                <nav class="flex gap-1 text-sm">
                    <Link href="/admin" class="rounded-lg px-3 py-1.5 whitespace-nowrap {path === '/admin' ? 'bg-smoke text-glow' : 'text-muted hover:text-cream'}">Преглед</Link>
                    {#each groups as g}
                        <Link href={g.items[0].href} class="rounded-lg px-3 py-1.5 whitespace-nowrap {current === g ? 'bg-smoke text-glow' : 'text-muted hover:text-cream'}">{g.label}</Link>
                    {/each}
                </nav>
            </div>
            <div class="flex shrink-0 items-center gap-3 text-sm">
                <a href="/" target="_blank" class="hidden text-muted hover:text-cream sm:inline">Сајт ↗</a>
                <button class="text-muted hover:text-cream" onclick={() => router.post('/logout')}>Одјава</button>
            </div>
        </div>
    </header>
    {#if current}
        <div class="border-b border-line bg-coal/60">
            <nav class="container-site flex gap-1 overflow-x-auto py-1.5 text-sm">
                {#each current.items as item}
                    <Link href={item.href} class="rounded-lg px-3 py-1 whitespace-nowrap {active(item.href) ? 'text-glow' : 'text-muted hover:text-cream'}">{item.label}</Link>
                {/each}
            </nav>
        </div>
    {/if}

    <main class="container-site py-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">{title}</h1>
            {#if actions}<div class="flex gap-2">{@render actions()}</div>{/if}
        </div>
        {@render children()}
    </main>
</div>

<Flash />
