<script>
    import { useForm, Link, router } from '@inertiajs/svelte';
    import Admin from '../../../Layouts/Admin.svelte';
    import DatePicker from '../../../Components/DatePicker.svelte';
    import { mkd } from '../../../lib/format.js';

    let { purchase, defaults, suppliers, paymentTypes, categories, paidOnTheSpot } = $props();

    const isEdit = !!purchase;
    const form = useForm({
        supplier_id: purchase?.supplier_id ?? '',
        date: purchase?.date ?? defaults.date,
        payment_type: purchase?.payment_type ?? defaults.payment_type,
        category: purchase?.category ?? 'coffee',
        document_number: purchase?.document_number ?? '',
        amount: purchase?.amount ?? '',
        tax: purchase?.tax ?? '',
        due_date: purchase?.due_date ?? '',
        is_paid: purchase?.is_paid ?? false,
        paid_at: purchase?.paid_at ?? '',
        notes: purchase?.notes ?? '',
        attachment: null,
        remove_attachment: false,
        stay: false,
    });

    const onTheSpot = $derived(paidOnTheSpot.includes(form.payment_type));

    // VAT included in a gross amount: tax = gross * rate / (100 + rate)
    function vat(rate) {
        const gross = +form.amount || 0;
        form.tax = rate ? (Math.round((gross * rate) / (100 + rate) * 100) / 100).toFixed(2) : '0';
    }

    function submit(e, stay = false) {
        e?.preventDefault();
        form.stay = stay;
        if (isEdit) {
            form.transform((d) => ({ ...d, _method: 'put' })).post(`/admin/purchases/${purchase.id}`, { forceFormData: true });
        } else {
            form.post('/admin/purchases', { forceFormData: true, onSuccess: () => stay && form.reset('supplier_id', 'document_number', 'amount', 'tax', 'notes', 'attachment') });
        }
    }

    let newSupplier = $state('');
    function quickAdd() {
        const name = newSupplier.trim();
        if (!name) return;
        router.post('/admin/suppliers', { name, quick: true }, {
            preserveState: true,
            preserveScroll: true,
            only: ['suppliers', 'flash', 'errors'],
            onSuccess: () => {
                const s = suppliers.find((x) => x.name === name);
                if (s) form.supplier_id = s.id;
                newSupplier = '';
            },
        });
    }
</script>

<Admin title={isEdit ? 'Уреди набавка' : 'Нова набавка'}>
    <form onsubmit={(e) => submit(e)} class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <div class="card space-y-5 p-6">
            <div>
                <p class="label">Начин на плаќање</p>
                <div class="flex flex-wrap gap-2">
                    {#each Object.entries(paymentTypes) as [v, l]}
                        <button type="button" class="rounded-full border px-4 py-2 text-sm {form.payment_type === v ? 'border-amber bg-amber text-ink' : 'border-line hover:border-amber'}" onclick={() => (form.payment_type = v)}>{l}</button>
                    {/each}
                </div>
            </div>

            <div>
                <label class="label" for="supplier_id">Добавувач</label>
                <div class="flex flex-wrap gap-2">
                    <select id="supplier_id" class="field flex-1" bind:value={form.supplier_id}>
                        <option value="">Избери…</option>
                        {#each suppliers as s (s.id)}<option value={s.id}>{s.name}</option>{/each}
                    </select>
                    <input class="field w-44! flex-none" placeholder="или нов добавувач" bind:value={newSupplier} onkeydown={(e) => { if (e.key === 'Enter') { e.preventDefault(); quickAdd(); } }} />
                    <button type="button" class="btn-ghost" onclick={quickAdd} disabled={!newSupplier.trim()}>Додај</button>
                </div>
                {#if form.errors.supplier_id}<p class="error">Избери добавувач.</p>{/if}
                {#if form.errors.name}<p class="error">{form.errors.name}</p>{/if}
            </div>

            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="label" for="date">Датум</label>
                    <DatePicker id="date" bind:value={form.date} />
                    {#if form.errors.date}<p class="error">{form.errors.date}</p>{/if}
                </div>
                <div>
                    <label class="label" for="category">Категорија</label>
                    <select id="category" class="field" bind:value={form.category}>
                        {#each Object.entries(categories) as [v, l]}<option value={v}>{l}</option>{/each}
                    </select>
                </div>
                <div>
                    <label class="label" for="document_number">Број на документ {form.payment_type === 'invoice' ? '' : '(по избор)'}</label>
                    <input id="document_number" class="field" bind:value={form.document_number} />
                    {#if form.errors.document_number}<p class="error">{form.errors.document_number}</p>{/if}
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="amount">Вкупно со ДДВ (ден.)</label>
                    <input id="amount" type="number" step="0.01" min="0" inputmode="decimal" class="field text-lg" bind:value={form.amount} />
                    {#if form.errors.amount}<p class="error">{form.errors.amount}</p>{/if}
                </div>
                <div>
                    <label class="label" for="tax">од тоа ДДВ (ден.)</label>
                    <input id="tax" type="number" step="0.01" min="0" inputmode="decimal" class="field" bind:value={form.tax} />
                    <div class="mt-2 flex gap-2 text-xs">
                        {#each [18, 10, 5, 0] as r}
                            <button type="button" class="rounded-full border border-line px-3 py-1 hover:border-amber" onclick={() => vat(r)}>{r}%</button>
                        {/each}
                    </div>
                    {#if form.errors.tax}<p class="error">ДДВ не може да е поголем од износот.</p>{/if}
                </div>
            </div>

            {#if !onTheSpot}
                <div class="grid gap-5 rounded-xl border border-line p-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="due_date">Рок на плаќање</label>
                        <DatePicker id="due_date" clearable bind:value={form.due_date} />
                        {#if form.errors.due_date}<p class="error">Рокот е пред датумот.</p>{/if}
                    </div>
                    <div class="space-y-2">
                        <label class="mt-6 flex items-center gap-3">
                            <input type="checkbox" class="size-4 accent-amber" bind:checked={form.is_paid} />
                            <span>Платено</span>
                        </label>
                        {#if form.is_paid}<DatePicker aria-label="Датум на плаќање" bind:value={form.paid_at} />{/if}
                    </div>
                </div>
            {:else}
                <p class="text-sm text-muted">{paymentTypes[form.payment_type]} се смета платено на денот на набавката.</p>
            {/if}

            <div>
                <label class="label" for="notes">Белешка</label>
                <textarea id="notes" rows="2" class="field" bind:value={form.notes}></textarea>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card space-y-3 p-6">
                {#if +form.amount}<p class="text-center font-display text-2xl text-glow">{mkd(form.amount)}</p>{/if}
                <button type="submit" class="btn-primary w-full" disabled={form.processing}>{form.processing ? 'Се зачувува…' : 'Зачувај'}</button>
                {#if !isEdit}<button type="button" class="btn-ghost w-full" disabled={form.processing} onclick={(e) => submit(e, true)}>Зачувај и додај уште</button>{/if}
                <Link href={`/admin/purchases?month=${(form.date || '').slice(0, 7)}`} class="block text-center text-sm text-muted hover:text-cream">Откажи</Link>
            </div>
            <div class="card space-y-3 p-6">
                <p class="label">Фактура / сметка (слика или PDF)</p>
                {#if purchase?.has_attachment && !form.remove_attachment}
                    <a href={`/admin/purchases/${purchase.id}/attachment`} target="_blank" class="text-amber hover:text-glow">📎 Отвори документ</a>
                    <button type="button" class="block text-sm text-muted hover:text-red-400" onclick={() => (form.remove_attachment = true)}>Отстрани</button>
                {/if}
                <input type="file" accept="image/*,application/pdf" class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-smoke file:px-4 file:py-2 file:text-cream" onchange={(e) => (form.attachment = e.currentTarget.files[0] ?? null)} />
                {#if form.errors.attachment}<p class="error">{form.errors.attachment}</p>{/if}
            </div>
        </div>
    </form>
</Admin>
