<script>
    import { useForm, Link } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';

    let { client } = $props();

    const form = useForm({
        name: client?.name ?? '',
        tax_number: client?.tax_number ?? '',
        address: client?.address ?? '',
        city: client?.city ?? '',
        email: client?.email ?? '',
        phone: client?.phone ?? '',
        notes: client?.notes ?? '',
    });
    const fields = [['name', 'Назив / име', 'text'], ['tax_number', 'ЕДБ', 'text'], ['address', 'Адреса', 'text'], ['city', 'Град', 'text'], ['email', 'Е-пошта', 'email'], ['phone', 'Телефон', 'tel']];

    function submit(e) {
        e.preventDefault();
        client ? form.put(`/admin/clients/${client.id}`) : form.post('/admin/clients');
    }
</script>

<Admin title={client ? `Уреди ${client.name}` : 'Нов клиент'}>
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
        <p class="text-xs text-muted">Промените важат за новите фактури. Веќе издадените фактури ги чуваат податоците од денот на издавање.</p>
        <div class="flex gap-3">
            <button type="submit" class="btn-primary" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
            <Link href="/admin/clients" class="btn-ghost">Откажи</Link>
        </div>
    </form>
</Admin>
