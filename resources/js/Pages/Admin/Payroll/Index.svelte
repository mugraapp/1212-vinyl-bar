<script>
    import { router, useForm } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd, dmy } from '../../../lib/format.js';

    let { month, prev, next, employees, selected, ledger, totalOwed, charges, payments, payTypes, today } = $props();

    const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
    const monthLabel = (ym) => `${MONTHS[+ym.slice(5, 7) - 1]} ${ym.slice(0, 4)}`;
    const types = { ...charges, ...payments };
    const nav = (params) => router.get('/admin/payroll', { month, employee: selected ?? undefined, ...params }, { preserveScroll: true, preserveState: true });

    // Monthly calculation
    const chargeable = $derived(employees.filter((e) => e.earned && !e.charged && e.earned.amount > 0));
    let toCharge = $state([]);
    $effect(() => { toCharge = chargeable.map((e) => e.id); });
    function chargeMonth() {
        router.post('/admin/payroll/charge-month', { month, employees: toCharge }, { preserveScroll: true });
    }

    // Ledger form for the selected employee
    const emp = $derived(employees.find((e) => e.id === selected));
    let editing = $state(null);
    const form = useForm({ employee_id: selected, type: 'cash', date: today, period: '', amount: '', notes: '' });
    $effect(() => { form.employee_id = selected; });

    function payBalance() {
        editing = null;
        form.type = 'cash';
        form.amount = emp.balance > 0 ? emp.balance : '';
        form.date = today;
        form.notes = '';
    }
    function edit(row) {
        editing = row;
        Object.assign(form, { employee_id: row.employee_id, type: row.type, date: row.date, period: row.period ?? '', amount: row.amount, notes: row.notes ?? '' });
    }
    function cancel() {
        editing = null;
        form.reset('amount', 'notes', 'period');
        form.type = 'cash';
    }
    function submit(e) {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: cancel };
        editing ? form.put(`/admin/payroll/${editing.id}`, opts) : form.post('/admin/payroll', opts);
    }
    function remove(row) {
        if (confirm(`Да се избрише „${types[row.type]}“ ${mkd(row.amount)}?`)) router.delete(`/admin/payroll/${row.id}`, { preserveScroll: true });
    }
</script>

<Admin title="Плата">
    <div class="mb-6 card p-5">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <p class="font-medium">Пресметка за</p>
            <button class="btn-ghost px-3! py-1!" onclick={() => nav({ month: prev })} aria-label="Претходен месец">←</button>
            <p class="min-w-36 text-center font-display text-lg capitalize">{monthLabel(month)}</p>
            <button class="btn-ghost px-3! py-1!" onclick={() => nav({ month: next })} aria-label="Следен месец">→</button>
            <p class="ml-auto text-sm text-muted">Вкупно должиме: <span class="font-display text-lg text-glow">{mkd(totalOwed)}</span></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-muted">
                    <tr class="border-b border-line">
                        <th class="w-8 py-2"></th>
                        <th class="py-2 font-medium">Вработен</th>
                        <th class="hidden py-2 font-medium sm:table-cell">Пресметка</th>
                        <th class="py-2 text-right font-medium">Износ</th>
                        <th class="py-2 pl-4 font-medium">Статус</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    {#each employees.filter((e) => e.earned) as e (e.id)}
                        <tr>
                            <td class="py-2">{#if chargeable.includes(e)}<input type="checkbox" class="size-4 accent-amber" value={e.id} bind:group={toCharge} aria-label="Задолжи" />{/if}</td>
                            <td class="py-2">{e.nickname || e.name} <span class="text-xs text-muted">· {payTypes[e.pay_type]}</span></td>
                            <td class="hidden py-2 text-muted sm:table-cell">{e.earned.note}</td>
                            <td class="py-2 text-right whitespace-nowrap">{mkd(e.earned.amount)}</td>
                            <td class="py-2 pl-4 text-xs">{#if e.charged}<span class="text-emerald-300">задолжено ✓</span>{:else if e.earned.amount > 0}<span class="text-glow">не е задолжено</span>{:else}<span class="text-muted">нема смени</span>{/if}</td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
        {#if chargeable.length}
            <button class="btn-primary mt-4" disabled={!toCharge.length} onclick={chargeMonth}>Задолжи плата за {monthLabel(month)} ({toCharge.length})</button>
        {/if}
    </div>

    <div class="grid gap-6 lg:grid-cols-[18rem_1fr]">
        <div class="card h-fit divide-y divide-line">
            {#each employees as e (e.id)}
                <button class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left text-sm hover:bg-smoke {selected === e.id ? 'bg-smoke text-glow' : ''}" onclick={() => nav({ employee: e.id })}>
                    <span class={e.is_active ? '' : 'text-muted line-through'}>{e.nickname || e.name}</span>
                    <span class="whitespace-nowrap {e.balance > 0 ? 'text-glow' : e.balance < 0 ? 'text-red-300' : 'text-muted'}">{mkd(e.balance)}</span>
                </button>
            {:else}
                <p class="px-4 py-6 text-sm text-muted">Нема вработени.</p>
            {/each}
        </div>

        {#if emp}
            <div class="space-y-4">
                <div class="card flex flex-wrap items-center gap-4 p-5">
                    <div>
                        <p class="font-display text-xl">{emp.name}</p>
                        <p class="text-sm text-muted">Салдо: <span class={emp.balance > 0 ? 'text-glow' : ''}>{mkd(emp.balance)}</span> {emp.balance > 0 ? '(му должиме)' : emp.balance < 0 ? '(должи / аванс)' : ''}</p>
                    </div>
                    {#if emp.balance > 0}<button class="btn-ghost ml-auto" onclick={payBalance}>Исплати го салдото</button>{/if}
                </div>

                <form onsubmit={submit} class="card grid gap-3 p-5 sm:grid-cols-[1fr_9rem_10rem] {editing ? 'ring-1 ring-amber' : ''}">
                    <select class="field" bind:value={form.type} aria-label="Тип">
                        <optgroup label="Задолжување (му должиме)">{#each Object.entries(charges) as [v, l]}<option value={v}>{l}</option>{/each}</optgroup>
                        <optgroup label="Исплата">{#each Object.entries(payments) as [v, l]}<option value={v}>{l}</option>{/each}</optgroup>
                    </select>
                    <input type="number" step="0.01" min="0" inputmode="decimal" class="field" placeholder="Износ" bind:value={form.amount} aria-label="Износ" />
                    <DatePicker bind:value={form.date} aria-label="Датум" />
                    <input class="field sm:col-span-2" placeholder="Белешка (пр. плата за јануари)" bind:value={form.notes} aria-label="Белешка" />
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary flex-1" disabled={form.processing}>{editing ? 'Зачувај' : 'Запиши'}</button>
                        {#if editing}<button type="button" class="btn-ghost px-3!" onclick={cancel}>✕</button>{/if}
                    </div>
                    {#if form.errors.amount}<p class="error sm:col-span-3">Внеси износ поголем од 0.</p>{/if}
                </form>

                <div class="card overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-muted">
                            <tr class="border-b border-line">
                                <th class="px-4 py-3 font-medium">Датум</th>
                                <th class="px-4 py-3 font-medium">Ставка</th>
                                <th class="px-4 py-3 text-right font-medium">Износ</th>
                                <th class="px-4 py-3 text-right font-medium">Салдо</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            {#each ledger as row (row.id)}
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap">{dmy(row.date)}</td>
                                    <td class="px-4 py-3">{types[row.type]}{#if row.notes}<br /><span class="text-xs text-muted">{row.notes}</span>{/if}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap {row.signed_amount > 0 ? '' : 'text-emerald-300'}">{row.signed_amount > 0 ? '+' : '−'}{mkd(row.amount)}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap text-muted">{mkd(row.balance)}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button class="mr-3 text-amber hover:text-glow" onclick={() => edit(row)}>Уреди</button>
                                        <button class="text-muted hover:text-red-400" onclick={() => remove(row)}>Избриши</button>
                                    </td>
                                </tr>
                            {:else}
                                <tr><td colspan="5" class="px-4 py-8 text-center text-muted">Нема ставки.</td></tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
            </div>
        {:else}
            <div class="card p-10 text-center text-muted">Избери вработен за да ги видиш исплатите и салдото.</div>
        {/if}
    </div>
</Admin>
