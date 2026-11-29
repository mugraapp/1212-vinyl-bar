<script>
    // Calendar date field (Air Datepicker, same library as dosie.biz).
    // `value` is a plain "YYYY-MM-DD" string, or '' when empty, so it can
    // replace <input type="date" bind:value> one-for-one.
    import AirDatepicker from 'air-datepicker';
    import 'air-datepicker/air-datepicker.css';
    import { onMount } from 'svelte';
    import { mk, parseYmd, toYmd } from '../lib/datepicker.js';

    let {
        value = $bindable(''),
        id = undefined,
        placeholder = 'Одбери датум',
        clearable = false,
        class: className = '',
        ...rest
    } = $props();

    let input;
    let picker;
    let lastEmitted;

    // Air Datepicker's built-in "today" button only moves the view; this one picks the date.
    const today = { content: mk.today, onClick: (dp) => dp.selectDate(new Date()) };

    onMount(() => {
        const initial = parseYmd(value);
        lastEmitted = value || '';
        picker = new AirDatepicker(input, {
            locale: mk,
            autoClose: true,
            isMobile: window.matchMedia('(max-width: 640px)').matches,
            selectedDates: initial ? [initial] : [],
            startDate: initial || new Date(),
            buttons: clearable ? [today, 'clear'] : [today],
            onSelect({ date }) {
                const d = Array.isArray(date) ? date[0] : date;
                const out = d ? toYmd(d) : '';
                lastEmitted = out;
                value = out;
            },
        });
        return () => picker.destroy();
    });

    // Keep the calendar in sync when the parent changes the value.
    $effect(() => {
        const v = value || '';
        if (!picker || v === lastEmitted) return;
        lastEmitted = v;
        const d = parseYmd(v);
        if (d) picker.selectDate(d, { silent: true });
        else picker.clear({ silent: true });
    });
</script>

<div class="relative">
    <input
        bind:this={input}
        {id}
        type="text"
        readonly
        inputmode="none"
        autocomplete="off"
        {placeholder}
        class="field cursor-pointer pr-10 {className}"
        {...rest}
    />
    <svg class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" />
    </svg>
</div>
