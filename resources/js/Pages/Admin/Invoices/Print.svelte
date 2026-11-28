<script>
    import { mkd, dmy } from '../../../lib/format.js';

    let { invoice, types, company, vatRates } = $props();

    const byRate = vatRates
        .map((r) => {
            const items = invoice.items.filter((i) => +i.vat_rate === r);
            return { r, net: items.reduce((s, i) => s + +i.net, 0), vat: items.reduce((s, i) => s + +i.vat, 0) };
        })
        .filter((x) => x.net);
    const money = (v) => mkd(v).replace(' ден.', '');
</script>

<svelte:head>
    <title>{types[invoice.type]} {invoice.number} · {invoice.client_name}</title>
</svelte:head>

<div class="print-page min-h-dvh bg-neutral-200 py-8 text-neutral-900 print:bg-white print:py-0">
    <div class="mx-auto mb-4 flex max-w-[210mm] justify-end gap-3 px-4 print:hidden">
        <a href={`/admin/invoices/${invoice.id}`} class="rounded-full border border-neutral-400 px-4 py-2 text-sm">← Назад</a>
        <button class="rounded-full bg-neutral-900 px-4 py-2 text-sm text-white" onclick={() => window.print()}>Печати / зачувај PDF</button>
    </div>

    <article class="mx-auto min-h-[297mm] max-w-[210mm] bg-white p-[16mm] text-[10.5pt] leading-snug shadow-xl print:min-h-0 print:p-0 print:shadow-none">
        <header class="flex items-start justify-between gap-8 border-b-2 border-neutral-900 pb-5">
            <div>
                <p class="text-2xl font-black tracking-tight">{company.name}</p>
                {#if company.address}<p>{company.address}</p>{/if}
                {#if company.tax_number}<p>ЕДБ: {company.tax_number}</p>{/if}
                {#if company.registration_number}<p>ЕМБС: {company.registration_number}</p>{/if}
                {#if company.bank_account}<p>Жиро сметка: {company.bank_account}{company.bank ? `, ${company.bank}` : ''}</p>{/if}
            </div>
            <div class="text-right">
                <p class="text-xl font-bold uppercase">{types[invoice.type]}</p>
                <p class="text-lg">бр. {invoice.number}</p>
                <p class="mt-2">Датум: {dmy(invoice.date)}</p>
                {#if invoice.due_date}<p>Рок за плаќање: {dmy(invoice.due_date)}</p>{/if}
            </div>
        </header>

        <section class="mt-6 w-1/2 rounded border border-neutral-300 p-3">
            <p class="text-xs uppercase text-neutral-500">Купувач</p>
            <p class="font-semibold">{invoice.client_name}</p>
            {#if invoice.client_address || invoice.client_city}<p>{[invoice.client_address, invoice.client_city].filter(Boolean).join(', ')}</p>{/if}
            {#if invoice.client_tax_number}<p>ЕДБ: {invoice.client_tax_number}</p>{/if}
        </section>

        <table class="mt-6 w-full border-collapse text-left">
            <thead>
                <tr class="border-y border-neutral-900 text-xs uppercase">
                    <th class="py-2 pr-2">Р.бр.</th>
                    <th class="py-2 pr-2">Опис</th>
                    <th class="py-2 pr-2 text-right">Кол.</th>
                    <th class="py-2 pr-2">Ед.</th>
                    <th class="py-2 pr-2 text-right">Цена без ДДВ</th>
                    <th class="py-2 pr-2 text-right">Попуст</th>
                    <th class="py-2 pr-2 text-right">ДДВ</th>
                    <th class="py-2 text-right">Износ со ДДВ</th>
                </tr>
            </thead>
            <tbody>
                {#each invoice.items as it, i (it.id)}
                    <tr class="border-b border-neutral-200">
                        <td class="py-1.5 pr-2">{i + 1}</td>
                        <td class="py-1.5 pr-2">{it.description}</td>
                        <td class="py-1.5 pr-2 text-right">{+it.quantity}</td>
                        <td class="py-1.5 pr-2">{it.unit}</td>
                        <td class="py-1.5 pr-2 text-right">{money(it.unit_price)}</td>
                        <td class="py-1.5 pr-2 text-right">{+it.discount ? `${+it.discount}%` : ''}</td>
                        <td class="py-1.5 pr-2 text-right">{it.vat_rate}%</td>
                        <td class="py-1.5 text-right">{money(it.total)}</td>
                    </tr>
                {/each}
            </tbody>
        </table>

        <div class="mt-4 ml-auto w-80">
            <p class="flex justify-between py-0.5"><span>Износ без ДДВ</span><span>{money(invoice.subtotal)}</span></p>
            {#each byRate as x}<p class="flex justify-between py-0.5"><span>ДДВ {x.r}% (основа {money(x.net)})</span><span>{money(x.vat)}</span></p>{/each}
            <p class="mt-1 flex justify-between gap-4 border-t-2 border-neutral-900 pt-1 text-lg font-bold whitespace-nowrap"><span>Вкупно за плаќање</span><span>{mkd(invoice.total)}</span></p>
            {#if +invoice.paid > 0 && invoice.type !== 'proforma'}
                <p class="flex justify-between py-0.5 text-neutral-600"><span>Платено</span><span>{money(invoice.paid)}</span></p>
                <p class="flex justify-between py-0.5 font-semibold"><span>Останува</span><span>{mkd(Math.max(0, invoice.balance))}</span></p>
            {/if}
        </div>

        {#if invoice.notes}<p class="mt-8 whitespace-pre-line">{invoice.notes}</p>{/if}
        {#if company.bank_account && invoice.type !== 'proforma'}<p class="mt-4 text-sm">Уплатата да се изврши на жиро сметка {company.bank_account}{company.bank ? ` во ${company.bank}` : ''}, со повик на број {invoice.number}.</p>{/if}

        <footer class="mt-20 grid grid-cols-2 gap-16 text-center text-sm">
            <div class="border-t border-neutral-500 pt-1">Фактурирал</div>
            <div class="border-t border-neutral-500 pt-1">Примил</div>
        </footer>
    </article>
</div>

<style>
    @page { size: A4; margin: 14mm; }
    :global(body:has(.print-page)) { background: #e5e5e5; }
    @media print { :global(body:has(.print-page)) { background: white; } }
</style>
