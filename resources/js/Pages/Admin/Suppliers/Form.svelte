<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { supplier } = $props();

    const form = useForm({
        name: supplier?.name ?? '',
        company_name: supplier?.company_name ?? '',
        tax_number: supplier?.tax_number ?? '',
        bank_account: supplier?.bank_account ?? '',
        bank: supplier?.bank ?? '',
        phone: supplier?.phone ?? '',
        email: supplier?.email ?? '',
        notes: supplier?.notes ?? '',
    });

    const fields = [
        ['name', 'Кратко име', 'text'],
        ['company_name', 'Целосен назив на фирмата', 'text'],
        ['tax_number', 'ЕДБ', 'text'],
        ['bank_account', 'Жиро сметка', 'text'],
        ['bank', 'Банка', 'text'],
        ['phone', 'Телефон', 'tel'],
        ['email', 'Е-пошта', 'email'],
    ];

    function submit(e) {
        e.preventDefault();
        supplier ? form.put(`/admin/suppliers/${supplier.id}`) : form.post('/admin/suppliers');
    }
</script>

<Admin title={supplier ? `Уреди ${supplier.name}` : 'Нов добавувач'}>
    <form onsubmit={submit} class="card max-w-3xl space-y-5 p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            {#each fields as [key, label, type]}
                <div>
                    <label class="label" for={key}>{label}</label>
                    <input id={key} {type} class="field" bind:value={form[key]} />
                    {#if form.errors[key]}<p class="error">{form.errors[key]}</p>{/if}
                </div>
            {/each}
        </div>
        <div>
            <label class="label" for="notes">Белешки</label>
            <textarea id="notes" rows="3" class="field" bind:value={form.notes}></textarea>
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
            <Link href="/admin/suppliers" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
