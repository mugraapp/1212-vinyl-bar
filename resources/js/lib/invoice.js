/** Same line maths as InvoiceItem::amounts() on the server. */
export function lineAmounts(item) {
    const q = +item.quantity || 0;
    const p = +item.unit_price || 0;
    const d = +item.discount || 0;
    const net = Math.round(q * p * (1 - d / 100) * 100) / 100;
    const vat = Math.round(net * (+item.vat_rate || 0)) / 100;
    return { net, vat, total: Math.round((net + vat) * 100) / 100 };
}

export const statusBadge = {
    unpaid: 'bg-amber/20 text-glow',
    partial: 'bg-sky-500/15 text-sky-300',
    paid: 'bg-emerald-500/15 text-emerald-300',
};
