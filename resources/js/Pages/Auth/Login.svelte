<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Logo from '../../Components/Logo.svelte';

    const form = useForm({ email: '', password: '', remember: true });

    function submit(e) {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    }
</script>

<svelte:head><title>Најава · 1212 Admin</title></svelte:head>

<div class="grid min-h-dvh place-items-center px-4">
    <div class="w-full max-w-sm">
        <Link href="/" class="block text-center"><Logo class="text-5xl" /></Link>
        <form onsubmit={submit} class="card mt-8 space-y-4 p-6">
            <h1 class="text-lg font-bold">Најава за тимот</h1>
            <div>
                <label class="label" for="email">Е-пошта</label>
                <input id="email" type="email" class="field" autocomplete="username" bind:value={form.email} />
                {#if form.errors.email}<p class="error">{form.errors.email}</p>{/if}
            </div>
            <div>
                <label class="label" for="password">Лозинка</label>
                <input id="password" type="password" class="field" autocomplete="current-password" bind:value={form.password} />
                {#if form.errors.password}<p class="error">{form.errors.password}</p>{/if}
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" class="accent-amber" bind:checked={form.remember} /> Запомни ме
            </label>
            <button type="submit" class="btn-primary w-full" disabled={form.processing}>Најави се</button>
        </form>
    </div>
</div>
