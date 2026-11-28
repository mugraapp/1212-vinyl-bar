<script>
    import { page } from '@inertiajs/svelte';

    let visible = $state(false);
    let message = $state('');

    $effect(() => {
        const msg = page.props.flash?.success || page.props.flash?.error;
        if (msg) {
            message = msg;
            visible = true;
            const t = setTimeout(() => (visible = false), 5000);
            return () => clearTimeout(t);
        }
    });
</script>

{#if visible}
    <div role="status" class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-md rounded-2xl border border-amber/40 bg-smoke px-4 py-3 text-sm text-cream shadow-2xl sm:inset-x-auto sm:right-6">
        <div class="flex items-start gap-3">
            <span class="mt-1 size-2 shrink-0 rounded-full bg-amber"></span>
            <p class="flex-1">{message}</p>
            <button class="text-muted hover:text-cream" onclick={() => (visible = false)} aria-label="Затвори">×</button>
        </div>
    </div>
{/if}
