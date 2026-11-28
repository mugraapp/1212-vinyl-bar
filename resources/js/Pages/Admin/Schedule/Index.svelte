<script>
    import { Link, router, useForm } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import { staffColor } from '../../../lib/colors.js';

    let { week, prev, next, today, days, employees, shifts, events, presets, positions } = $props();

    const WD = ['пон', 'вто', 'сре', 'чет', 'пет', 'саб', 'нед'];
    const MS = ['јан', 'фев', 'мар', 'апр', 'мај', 'јун', 'јул', 'авг', 'сеп', 'окт', 'ное', 'дек'];
    const dayLabel = (d) => `${+d.slice(8)} ${MS[+d.slice(5, 7) - 1]}`;
    const go = (w) => router.get('/admin/schedule', { week: w }, { preserveScroll: true });

    const cell = (empId, d) => shifts.filter((s) => s.employee_id === empId && s.date === d);
    const empHours = (empId) => shifts.filter((s) => s.employee_id === empId).reduce((t, s) => t + s.hours, 0);
    const dayCount = (d) => new Set(shifts.filter((s) => s.date === d).map((s) => s.employee_id)).size;
    const dayEvents = (d) => events.filter((e) => e.date === d);
    const empName = (id) => { const e = employees.find((x) => x.id === id); return e?.nickname || e?.name; };

    // One editor for add and edit.
    let editing = $state(null);
    const form = useForm({ employee_id: '', date: '', start: '11:30', end: '20:30', position: '', notes: '' });

    function open(emp, d, shift = null) {
        editing = { shift, emp, date: d };
        form.clearErrors();
        form.employee_id = emp.id;
        form.date = d;
        form.start = shift?.start ?? presets.full.start;
        form.end = shift?.end ?? presets.full.end;
        form.position = shift?.position ?? '';
        form.notes = shift?.notes ?? '';
    }
    function quick(emp, d, key) {
        router.post('/admin/shifts', { employee_id: emp.id, date: d, start: presets[key].start, end: presets[key].end }, { preserveScroll: true, onSuccess: () => (editing = null) });
    }
    function save(e) {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => (editing = null) };
        editing.shift ? form.put(`/admin/shifts/${editing.shift.id}`, opts) : form.post('/admin/shifts', opts);
    }
    function remove() {
        router.delete(`/admin/shifts/${editing.shift.id}`, { preserveScroll: true, onSuccess: () => (editing = null) });
    }
    function copyWeek() {
        if (confirm('Да се копираат смените од минатата недела во оваа?')) router.post('/admin/schedule/copy-week', { week }, { preserveScroll: true });
    }
</script>

<Admin title="Распоред на вработени">
    {#snippet actions()}
        <button class="btn-ghost" onclick={copyWeek}>Копирај ја минатата недела</button>
        <Link href="/admin/employees" class="btn-ghost">Вработени</Link>
    {/snippet}

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <button class="btn-ghost px-3!" onclick={() => go(prev)} aria-label="Претходна недела">←</button>
        <h2 class="min-w-52 text-center font-display text-lg">{dayLabel(days[0])} – {dayLabel(days[6])} {days[6].slice(0, 4)}</h2>
        <button class="btn-ghost px-3!" onclick={() => go(next)} aria-label="Следна недела">→</button>
        <button class="text-sm text-muted hover:text-cream" onclick={() => go(today)}>Оваа недела</button>
        <span class="ml-auto hidden text-xs text-muted md:inline">Клик на празно поле = додај смена · клик на смена = уреди</span>
    </div>

    {#if !employees.length}
        <div class="card p-10 text-center text-muted">Прво <Link href="/admin/employees/create" class="text-amber hover:text-glow">додај вработени</Link>, па направи распоред.</div>
    {:else}
        <div class="card overflow-x-auto">
            <table class="w-full min-w-[56rem] table-fixed text-sm">
                <thead>
                    <tr class="border-b border-line text-muted">
                        <th class="w-40 px-3 py-2 text-left font-medium">Вработен</th>
                        {#each days as d, i (d)}
                            <th class="px-2 py-2 text-left font-medium {d === today ? 'text-glow' : ''}">
                                <span class="uppercase">{WD[i]}</span> <span class="text-cream">{dayLabel(d)}</span>
                                <span class="block text-xs font-normal">{dayCount(d)} на смена</span>
                                {#each dayEvents(d) as ev}
                                    <Link href={`/admin/events/${ev.slug}/edit`} class="mt-1 block truncate rounded bg-brick/25 px-1 text-xs font-normal text-cream" title={ev.title}>♫ {ev.time} {ev.title}</Link>
                                {/each}
                            </th>
                        {/each}
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    {#each employees as emp (emp.id)}
                        <tr>
                            <td class="px-3 py-2 align-top">
                                <p class="font-medium {emp.is_active ? '' : 'text-muted line-through'}">{emp.nickname || emp.name}</p>
                                <p class="text-xs text-muted">{positions[emp.position]} · {empHours(emp.id)} ч</p>
                            </td>
                            {#each days as d (d)}
                                {@const list = cell(emp.id, d)}
                                <td class="group h-16 px-1.5 py-1.5 align-top {d === today ? 'bg-amber/5' : ''}">
                                    {#each list as s (s.id)}
                                        <button type="button" class="mb-1 block w-full rounded-md border px-1.5 py-1 text-left text-xs hover:brightness-125 {staffColor[emp.color] ?? staffColor.amber}" onclick={() => open(emp, d, s)}>
                                            {s.start}–{s.end}
                                            {#if s.position && s.position !== emp.position}<span class="block text-muted">{positions[s.position]}</span>{/if}
                                            {#if s.notes}<span class="block truncate text-muted">{s.notes}</span>{/if}
                                        </button>
                                    {/each}
                                    {#if emp.is_active}
                                        <div class="flex gap-1 opacity-30 group-hover:opacity-100 {list.length ? '' : 'h-full'}">
                                            <button type="button" class="flex-1 rounded border border-dashed border-line text-xs text-muted hover:border-amber hover:text-cream" title="Цел ден {presets.full.start}–{presets.full.end}" onclick={() => quick(emp, d, 'full')}>+</button>
                                            <button type="button" class="rounded border border-dashed border-line px-1.5 text-xs text-muted hover:border-amber hover:text-cream" title="Друго време" onclick={() => open(emp, d)}>⋯</button>
                                        </div>
                                    {/if}
                                </td>
                            {/each}
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-muted">„+“ додава цел ден ({presets.full.start}–{presets.full.end}), „⋯“ избира друго време.</p>
    {/if}

    {#if editing}
        <div class="fixed inset-0 z-40 flex items-end justify-center bg-ink/70 p-4 sm:items-center" role="presentation" onclick={(e) => e.target === e.currentTarget && (editing = null)}>
            <form onsubmit={save} class="card w-full max-w-md space-y-4 p-6" role="dialog" aria-modal="true" aria-label="Смена">
                <div>
                    <p class="font-display text-lg">{empName(editing.emp.id)}</p>
                    <p class="text-sm text-muted">{WD[days.indexOf(editing.date)]} {dayLabel(editing.date)}</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    {#each Object.values(presets) as p}
                        <button type="button" class="rounded-full border px-3 py-1 {form.start === p.start && form.end === p.end ? 'border-amber text-glow' : 'border-line hover:border-amber'}" onclick={() => { form.start = p.start; form.end = p.end; }}>{p.label} {p.start}–{p.end}</button>
                    {/each}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label" for="start">Од</label><input id="start" type="time" class="field" bind:value={form.start} /></div>
                    <div><label class="label" for="end">До</label><input id="end" type="time" class="field" bind:value={form.end} /></div>
                </div>
                {#if form.errors.start}<p class="error">{form.errors.start}</p>{/if}
                {#if form.errors.end}<p class="error">Крајот мора да е различен од почетокот.</p>{/if}
                <div>
                    <label class="label" for="position">Позиција во смената</label>
                    <select id="position" class="field" bind:value={form.position}>
                        <option value="">Иста ({positions[editing.emp.position]})</option>
                        {#each Object.entries(positions) as [v, l]}<option value={v}>{l}</option>{/each}
                    </select>
                </div>
                <div><label class="label" for="notes">Белешка</label><input id="notes" class="field" bind:value={form.notes} placeholder="пр. отвора, прима стока" /></div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn-primary" disabled={form.processing}>Зачувај</button>
                    <button type="button" class="btn-ghost" onclick={() => (editing = null)}>Откажи</button>
                    {#if editing.shift}<button type="button" class="ml-auto text-sm text-muted hover:text-red-400" onclick={remove}>Избриши смена</button>{/if}
                </div>
            </form>
        </div>
    {/if}
</Admin>
