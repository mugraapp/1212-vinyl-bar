<script>
    /**
     * Hand-drawn line icons for 1212: vinyl, coffee, clothes, culture and the offer list.
     * Strokes use currentColor; accents (record label, note, "12" print) use the amber token.
     * `mono` drops the amber accent (for watermark use). `spin` slowly turns the record (vinyl icon only), paused for reduced-motion users.
     */
    let { name, class: cls = 'size-10', spin = false, mono = false, title = '' } = $props();
    const accent = $derived(mono ? '' : 'text-amber');
</script>

<svg
    viewBox="0 0 48 48"
    class={cls}
    fill="none"
    stroke="currentColor"
    stroke-width="2"
    stroke-linecap="round"
    stroke-linejoin="round"
    role={title ? 'img' : undefined}
    aria-hidden={title ? undefined : 'true'}
    aria-label={title || undefined}
>
    {#if name === 'vinyl'}
        <g class={spin ? 'icon-spin' : ''} style="transform-origin: 22px 26px">
            <circle cx="22" cy="26" r="18" />
            <circle cx="22" cy="26" r="13.5" opacity="0.45" />
            <path d="M22 13.5a12.5 12.5 0 0 1 12.2 9.8" opacity="0.8" stroke-width="1.5" />
            <circle cx="22" cy="26" r="9" opacity="0.45" />
            <circle cx="22" cy="26" r="4.5" class={accent} fill="currentColor" stroke="none" />
            <circle cx="22" cy="26" r="1" class="text-ink" fill="currentColor" stroke="none" />
        </g>
        <circle cx="42" cy="6.5" r="2.5" />
        <path d="M42 9v10l-9.5 10.5" />
        <path d="M30 28l4.5 4" stroke-width="3" />
    {:else if name === 'coffee'}
        <path d="M10 22h24v5a12 12 0 0 1-12 12a12 12 0 0 1-12-12z" />
        <path d="M34 24.5h2.5a4.5 4.5 0 0 1 0 9H33" />
        <path d="M6 43.5h32" />
        <path d="M11.5 26h21" opacity="0.4" />
        <g class={accent}>
            <path d="M15 17c-2-2.5 2-4.5 0-7.5" />
            <path d="M29 17c-2-2.5 2-4.5 0-7.5" />
            <path d="M23.5 15V4.5l5 2" />
            <circle cx="21.5" cy="15.5" r="2" fill="currentColor" stroke="none" />
        </g>
    {:else if name === 'clothes'}
        <path d="M17 8L6 14l4 9l5-2.5V41h18V20.5l5 2.5l4-9l-11-6c-1 3-3.5 5-7 5s-6-2-7-5z" />
        <text x="24" y="33.5" text-anchor="middle" font-size="10" font-weight="700" font-family="Unbounded Variable, sans-serif" class={accent} fill="currentColor" stroke="none">12</text>
    {:else if name === 'culture'}
        <rect x="11" y="4" width="26" height="40" rx="3" />
        <circle cx="24" cy="14" r="4" />
        <circle cx="24" cy="30" r="8.5" />
        <circle cx="24" cy="30" r="3.5" class={accent} fill="currentColor" stroke="none" />
        <path d="M5 24c-2 4-2 8 0 12M43 24c2 4 2 8 0 12" class={accent} opacity="0.8" />
    {:else if name === 'food'}
        <!-- Deli board: cheese wedge and a sliced salami -->
        <rect x="3" y="34" width="34" height="8" rx="3" />
        <path d="M37 38h6" />
        <path d="M7 34V23l20-8v19z" />
        <circle cx="13" cy="27" r="1.75" opacity="0.6" />
        <circle cx="20" cy="23.5" r="1.25" opacity="0.6" />
        <circle cx="21" cy="30" r="1.5" opacity="0.6" />
        <g class={accent}>
            <circle cx="35" cy="27.5" r="6.5" />
            <circle cx="33" cy="26" r="1" fill="currentColor" stroke="none" />
            <circle cx="37" cy="28.5" r="1" fill="currentColor" stroke="none" />
            <circle cx="34.5" cy="30.5" r="0.8" fill="currentColor" stroke="none" />
        </g>
    {:else if name === 'headphones'}
        <path d="M9 31v-5a15 15 0 0 1 30 0v5" />
        <rect x="5" y="28" width="9" height="13" rx="3" />
        <rect x="34" y="28" width="9" height="13" rx="3" />
        <path d="M18 36h2l2-5l4 10l2-5h2" class={accent} />
    {:else if name === 'camera'}
        <rect x="4" y="14" width="29" height="22" rx="4" />
        <path d="M33 21.5l11-5.5v18l-11-5.5" />
        <circle cx="11" cy="20.5" r="2.25" class={accent} fill="currentColor" stroke="none" />
        <path d="M17 27.5h10" opacity="0.5" />
    {:else if name === 'cocktail'}
        <path d="M7 11h34L24 28z" />
        <path d="M24 28v12M16 42h16" />
        <path d="M12.5 16.5h23" opacity="0.4" />
        <g class={accent}>
            <path d="M33 3l-9 14" />
            <circle cx="29" cy="9.5" r="2.75" fill="currentColor" stroke="none" />
        </g>
    {/if}
</svg>

<style>
    .icon-spin {
        animation: icon-spin 6s linear infinite;
    }
    @keyframes icon-spin {
        to {
            transform: rotate(360deg);
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .icon-spin {
            animation: none;
        }
    }
</style>
