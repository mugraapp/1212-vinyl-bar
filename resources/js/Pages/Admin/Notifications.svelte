<script>
    import { router, useForm } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import Admin from '../../Layouts/Admin.svelte';
    import { supported, isIos, isStandalone, currentSubscription, subscribe, unsubscribe } from '../../lib/push.js';

    let { types, devices, vapidKey } = $props();

    const form = useForm({ types: Object.fromEntries(Object.entries(types).map(([k, t]) => [k, t.enabled])) });

    // State of this phone/browser: unsupported, ios-install, denied, off, on
    let state = $state('loading');
    let busy = $state(false);
    let error = $state('');

    async function refresh() {
        if (!supported()) {
            state = isIos() && !isStandalone() ? 'ios-install' : 'unsupported';
            return;
        }
        if (Notification.permission === 'denied') {
            state = 'denied';
            return;
        }
        state = (await currentSubscription()) ? 'on' : 'off';
    }
    onMount(refresh);

    async function enable() {
        busy = true;
        error = '';
        try {
            await subscribe(vapidKey);
            router.reload({ only: ['devices'] });
        } catch (e) {
            error = e.message || String(e);
        }
        busy = false;
        await refresh();
    }
    async function disable() {
        busy = true;
        try {
            await unsubscribe();
            router.reload({ only: ['devices'] });
        } catch (e) {
            error = e.message || String(e);
        }
        busy = false;
        await refresh();
    }
    const removeDevice = (id) => router.delete('/admin/push-subscriptions', { data: { id }, preserveScroll: true });
    const test = () => router.post('/admin/notifications/test', {}, { preserveScroll: true });
    const save = (e) => { e.preventDefault(); form.put('/admin/notifications', { preserveScroll: true }); };
    const when = (iso) => (iso ? new Date(iso).toLocaleDateString('mk-MK', { day: 'numeric', month: 'short', year: 'numeric' }) : '—');
</script>

<Admin title="Известувања на телефон">
    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        <section class="card space-y-4 p-6">
            <h2 class="text-lg font-semibold">Овој уред</h2>

            {#if !vapidKey}
                <p class="text-muted">Известувањата уште не се поставени на серверот.</p>
            {:else if state === 'loading'}
                <p class="text-muted">Се проверува…</p>
            {:else if state === 'ios-install'}
                <p>На iPhone, известувањата работат само кога апликацијата е додадена на почетниот екран:</p>
                <ol class="list-decimal space-y-1 pl-5 text-sm text-muted">
                    <li>Отвори ја оваа страница во <b class="text-cream">Safari</b>.</li>
                    <li>Притисни на копчето <b class="text-cream">Сподели</b> (квадрат со стрелка нагоре).</li>
                    <li>Избери <b class="text-cream">Add to Home Screen</b> / „Додај на почетен екран“.</li>
                    <li>Отвори ја апликацијата <b class="text-cream">1212</b> од почетниот екран и најави се.</li>
                    <li>Врати се тука и вклучи ги известувањата.</li>
                </ol>
            {:else if state === 'unsupported'}
                <p class="text-muted">Овој прелистувач не поддржува известувања. На Android користи Chrome, на iPhone Safari (iOS 16.4 или понов).</p>
            {:else if state === 'denied'}
                <p>Известувањата се блокирани за овој сајт.</p>
                <p class="text-sm text-muted">Дозволи ги во поставките на телефонот (на iPhone: Settings → Notifications → 1212, на Android: долг притисок на иконата → App info → Notifications), па освежи ја страницата.</p>
            {:else if state === 'on'}
                <p class="flex items-center gap-2"><span class="size-2.5 rounded-full bg-emerald-400"></span> Вклучени на овој уред.</p>
                <div class="flex flex-wrap gap-3">
                    <button class="btn-primary" onclick={test}>Испрати пробно</button>
                    <button class="btn-ghost" onclick={disable} disabled={busy}>Исклучи на овој уред</button>
                </div>
            {:else}
                <p class="text-muted">Вклучи за да добиваш известувања на овој телефон или компјутер.</p>
                <button class="btn-primary" onclick={enable} disabled={busy}>{busy ? 'Се вклучува…' : 'Вклучи известувања'}</button>
                {#if isIos() === false && !isStandalone()}
                    <p class="text-xs text-muted">Совет: на Android додај ја апликацијата на почетен екран (мени ⋮ → Install app) за да се отвора како апликација.</p>
                {/if}
            {/if}
            {#if error}<p class="error">{error}</p>{/if}

            {#if devices.length}
                <div class="border-t border-line pt-4">
                    <h3 class="mb-2 text-sm font-semibold text-muted">Уреди со вклучени известувања</h3>
                    <ul class="space-y-2 text-sm">
                        {#each devices as d}
                            <li class="flex items-center justify-between gap-3">
                                <span>{d.device || 'Уред'} <span class="text-muted">· од {when(d.created_at)}</span></span>
                                <button class="text-muted hover:text-cream" onclick={() => removeDevice(d.id)}>Отстрани</button>
                            </li>
                        {/each}
                    </ul>
                </div>
            {/if}
        </section>

        <form class="card space-y-4 p-6" onsubmit={save}>
            <h2 class="text-lg font-semibold">Што да ми стигнува</h2>
            {#each Object.entries(types) as [key, t]}
                <label class="flex items-start gap-3">
                    <input type="checkbox" class="mt-1 size-4 accent-amber" bind:checked={form.types[key]} />
                    <span>{t.label}</span>
                </label>
            {:else}
                <p class="text-muted">Нема известувања за твојата улога.</p>
            {/each}
            {#if Object.keys(types).length}
                <button type="submit" class="btn-primary" disabled={form.processing || !form.isDirty}>Зачувај</button>
            {/if}
        </form>
    </div>
</Admin>
