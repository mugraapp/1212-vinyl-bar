<script>
    import { useForm, Link, page } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { staffDot } from '../../../lib/colors.js';

    let { employee, login = null, positions, payTypes, colors } = $props();
    const isAdmin = $derived(page.props.auth.user?.role === 'admin');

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
        login_email: login?.email ?? '',
        login_password: '',
        login_role: login?.role ?? 'staff',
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
        <fieldset class="space-y-4 rounded-xl border border-line p-4">
            <legend class="px-2 text-sm font-semibold">Најава во апликацијата</legend>
            <p class="text-sm text-muted">Со најава вработениот ги гледа само своите смени и добива известување на телефон кога ќе се промени смената. Остави празно ако не треба.</p>
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="label" for="login_email">Е-пошта</label>
                    <input id="login_email" type="email" autocomplete="off" class="field" bind:value={form.login_email} />
                    {#if form.errors.login_email}<p class="error">{form.errors.login_email}</p>{/if}
                </div>
                <div>
                    <label class="label" for="login_password">{login ? 'Нова лозинка' : 'Лозинка'} {#if login}<span class="text-muted/60">(празно = иста)</span>{/if}</label>
                    <input id="login_password" type="text" autocomplete="new-password" class="field" bind:value={form.login_password} />
                    {#if form.errors.login_password}<p class="error">{form.errors.login_password}</p>{/if}
                </div>
                <div>
                    <label class="label" for="login_role">Пристап</label>
                    <select id="login_role" class="field" bind:value={form.login_role} disabled={!isAdmin && login?.role && login.role !== 'staff'}>
                        <option value="staff">Вработен (само свои смени)</option>
                        {#if isAdmin || login?.role === 'manager'}<option value="manager">Менаџер (сè освен плати)</option>{/if}
                        {#if login?.role === 'admin'}<option value="admin">Админ</option>{/if}
                    </select>
                    {#if form.errors.login_role}<p class="error">{form.errors.login_role}</p>{/if}
                </div>
            </div>
            {#if login && !form.login_email}<p class="text-sm text-amber">Најавата ќе биде избришана кога ќе зачуваш.</p>{/if}
        </fieldset>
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
