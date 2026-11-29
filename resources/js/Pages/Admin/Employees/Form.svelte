<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { staffDot } from '../../../lib/colors.js';

    let { employee, positions, payTypes, colors } = $props();

    const form = useForm({
        name: employee?.name ?? '',
        nickname: employee?.nickname ?? '',
        phone: employee?.phone ?? '',
        position: employee?.position ?? 'barista',
        pay_type: employee?.pay_type ?? 'monthly',
        monthly_salary: employee?.monthly_salary ?? '',
        daily_rate: employee?.daily_rate ?? '',
        hourly_rate: employee?.hourly_rate ?? '',
        start_date: employee?.start_date ?? '',
        is_active: employee?.is_active ?? true,
        color: employee?.color ?? colors[0],
        notes: employee?.notes ?? '',
    });

    const rateField = $derived({ monthly: ['monthly_salary', 'Месечна плата (ден.)'], daily: ['daily_rate', 'Дневница по смена (ден.)'], hourly: ['hourly_rate', 'Цена по час (ден.)'] }[form.pay_type]);

    function submit(e) {
        e.preventDefault();
        employee ? form.put(`/admin/employees/${employee.id}`) : form.post('/admin/employees');
    }
</script>

<Admin title={employee ? `Уреди ${employee.name}` : 'Нов вработен'}>
    <form onsubmit={submit} class="card max-w-3xl space-y-5 p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="name">Име и презиме</label>
                <input id="name" class="field" bind:value={form.name} />
                {#if form.errors.name}<p class="error">{form.errors.name}</p>{/if}
            </div>
            <div>
                <label class="label" for="nickname">Прекар <span class="text-muted/60">(се гледа во распоредот)</span></label>
                <input id="nickname" class="field" bind:value={form.nickname} />
            </div>
            <div>
                <label class="label" for="position">Позиција</label>
                <select id="position" class="field" bind:value={form.position}>
                    {#each Object.entries(positions) as [v, l]}<option value={v}>{l}</option>{/each}
                </select>
            </div>
            <div>
                <label class="label" for="phone">Телефон</label>
                <input id="phone" type="tel" class="field" bind:value={form.phone} />
            </div>
            <div>
                <label class="label" for="pay_type">Начин на плаќање</label>
                <select id="pay_type" class="field" bind:value={form.pay_type}>
                    {#each Object.entries(payTypes) as [v, l]}<option value={v}>{l}</option>{/each}
                </select>
            </div>
            <div>
                <label class="label" for="rate">{rateField[1]}</label>
                <input id="rate" type="number" step="0.01" min="0" class="field" bind:value={form[rateField[0]]} />
                {#if form.errors[rateField[0]]}<p class="error">{form.errors[rateField[0]]}</p>{/if}
            </div>
            <div>
                <label class="label" for="start_date">Почеток на работа</label>
                <DatePicker id="start_date" clearable bind:value={form.start_date} />
            </div>
            <div>
                <p class="label">Боја во распоредот</p>
                <div class="flex gap-2 pt-2">
                    {#each colors as c}
                        <button type="button" aria-label={c} class="size-7 rounded-full {staffDot[c]} {form.color === c ? 'ring-2 ring-cream ring-offset-2 ring-offset-coal' : 'opacity-60'}" onclick={() => (form.color = c)}></button>
                    {/each}
                </div>
            </div>
        </div>
        <div>
            <label class="label" for="notes">Белешки</label>
            <textarea id="notes" rows="2" class="field" bind:value={form.notes}></textarea>
        </div>
        <label class="flex items-center gap-3">
            <input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_active} />
            <span>Активен (се појавува во распоредот)</span>
        </label>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
            <Link href="/admin/employees" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
