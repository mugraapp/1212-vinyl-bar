<script>
    // Date (calendar) + time (typed HH:mm) side by side, replacing
    // <input type="datetime-local">. `value` stays "YYYY-MM-DDTHH:mm" or ''.
    import DatePicker from './DatePicker.svelte';
    import { splitDateTime, joinDateTime } from '../lib/datepicker.js';

    let {
        value = $bindable(''),
        id = undefined,
        defaultTime = '20:00',
        clearable = false,
        label = '',
    } = $props();

    let date = $state(splitDateTime(value).date);
    let time = $state(splitDateTime(value).time);

    // Parent -> fields (e.g. form reset or prefilled from the calendar).
    $effect(() => {
        const parts = splitDateTime(value);
        if (joinDateTime(date, time, defaultTime) === (value || '')) return;
        date = parts.date;
        time = parts.time;
    });

    function update(nextDate, nextTime) {
        date = nextDate;
        if (nextDate && !nextTime) nextTime = defaultTime;
        time = nextTime;
        value = joinDateTime(nextDate, nextTime, defaultTime);
    }
</script>

<div class="grid grid-cols-[1fr_8.5rem] gap-2">
    <DatePicker
        {id}
        {clearable}
        aria-label={label ? `${label}: датум` : undefined}
        bind:value={() => date, (d) => update(d, time)}
    />
    <input
        type="time"
        class="field"
        aria-label={label ? `${label}: време` : 'Време'}
        value={time}
        oninput={(e) => update(date, e.currentTarget.value)}
    />
</div>
