<?php
/** @var array<int,array<string,mixed>> $children */
/** @var array<string,mixed>|null $selected */
/** @var array<int,array<string,mixed>> $invoices */
/** @var array<int,array<string,mixed>> $payments */
/** @var float $balance */
use App\Core\Url;
use App\Core\View;
?>
<div>
    <p class="font-mono text-xs uppercase tracking-[0.2em] text-green-300/80">Parent portal · Fees</p>
    <h1 class="mt-2 text-3xl font-semibold">Fees and payments</h1>
    <p class="mt-1 text-sm text-emerald-100/60">Review invoices, balances, and recorded payments for your child.</p>
</div>

<?php if ($children === [] || $selected === null): ?>
    <div class="mt-6 rounded-2xl border border-dashed border-white/10 p-10 text-center text-sm text-emerald-100/60">No student is linked to your account yet. Please contact the school office.</div>
<?php else: ?>
    <form method="get" action="<?= Url::to('/portal/parent/fees') ?>" class="mt-6 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
        <label class="text-sm"><span class="mb-1.5 block text-emerald-100/60">Child</span><select name="child" onchange="this.form.submit()" class="min-w-56 rounded-lg border border-white/10 px-3 py-2.5 text-sm"><?php foreach ($children as $child): ?><option value="<?= (int) $child['id'] ?>"<?= (int) $selected['id'] === (int) $child['id'] ? ' selected' : '' ?>><?= View::escape((string) $child['name']) ?> — <?= View::escape((string) $child['class_name']) ?></option><?php endforeach; ?></select></label>
    </form>

    <div class="mt-5 grid gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Outstanding balance</p><p class="mt-2 text-3xl font-semibold <?= $balance > 0 ? 'text-amber-200' : 'text-green-200' ?>">BDT <?= number_format($balance, 2) ?></p></article>
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Invoices</p><p class="mt-2 text-3xl font-semibold text-sky-200"><?= count($invoices) ?></p></article>
        <article class="rounded-2xl border border-white/10 bg-white/[0.03] p-5"><p class="text-sm text-emerald-100/50">Recorded payments</p><p class="mt-2 text-3xl font-semibold text-green-200"><?= count($payments) ?></p></article>
    </div>

    <div class="mt-5 rounded-xl border border-amber-200/15 bg-amber-400/[.06] px-4 py-3 text-sm text-amber-100/80">
        Online payment is not enabled yet. The school must connect and verify its merchant account before parents can pay here. You can review all current balances and payments below.
    </div>

    <section class="mt-5 overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03]">
        <div class="border-b border-white/10 px-5 py-4"><h2 class="font-semibold">Fee invoices</h2><p class="mt-1 text-xs text-emerald-100/50"><?= View::escape((string) $selected['name']) ?> · <?= View::escape((string) $selected['student_id']) ?></p></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[720px] text-left text-sm"><thead class="bg-white/[0.04] text-xs uppercase tracking-wider text-emerald-100/50"><tr><th class="px-5 py-3">Invoice</th><th class="px-5 py-3">Fee</th><th class="px-5 py-3">Period</th><th class="px-5 py-3 text-right">Amount</th><th class="px-5 py-3 text-right">Paid</th><th class="px-5 py-3 text-right">Balance</th><th class="px-5 py-3">Status</th></tr></thead><tbody class="divide-y divide-white/5">
        <?php if ($invoices === []): ?><tr><td colspan="7" class="px-5 py-8 text-center text-emerald-100/50">No fee invoices have been raised.</td></tr><?php else: foreach ($invoices as $invoice): $status = (string) $invoice['display_status']; ?>
            <tr><td class="px-5 py-3 font-mono text-xs text-emerald-100/70"><?= View::escape((string) $invoice['invoice_no']) ?></td><td class="px-5 py-3 font-medium"><?= View::escape((string) $invoice['head_name']) ?></td><td class="px-5 py-3 text-emerald-100/60"><?= View::escape((string) ($invoice['month'] ?: '—')) ?></td><td class="px-5 py-3 text-right">BDT <?= number_format((float) $invoice['amount'], 2) ?></td><td class="px-5 py-3 text-right">BDT <?= number_format((float) $invoice['paid_amount'], 2) ?></td><td class="px-5 py-3 text-right font-semibold <?= (float) $invoice['balance'] > 0 ? 'text-amber-200' : 'text-green-200' ?>">BDT <?= number_format((float) $invoice['balance'], 2) ?></td><td class="px-5 py-3"><?= View::escape($status) ?></td></tr>
        <?php endforeach; endif; ?></tbody></table></div>
    </section>

    <section class="mt-5 overflow-hidden rounded-2xl border border-white/10 bg-white/[0.03]">
        <div class="border-b border-white/10 px-5 py-4"><h2 class="font-semibold">Payment history</h2></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><thead class="bg-white/[0.04] text-xs uppercase tracking-wider text-emerald-100/50"><tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Receipt</th><th class="px-5 py-3">Method</th><th class="px-5 py-3">Reference</th><th class="px-5 py-3 text-right">Amount</th></tr></thead><tbody class="divide-y divide-white/5">
        <?php if ($payments === []): ?><tr><td colspan="5" class="px-5 py-8 text-center text-emerald-100/50">No payments have been recorded.</td></tr><?php else: foreach ($payments as $payment): ?>
            <tr><td class="px-5 py-3"><?= View::escape(date('d M Y', strtotime((string) $payment['paid_on']))) ?></td><td class="px-5 py-3 font-mono text-xs text-emerald-100/70"><?= View::escape((string) ($payment['receipt_no'] ?: '—')) ?></td><td class="px-5 py-3"><?= View::escape((string) $payment['payment_method']) ?></td><td class="px-5 py-3 text-emerald-100/60"><?= View::escape((string) ($payment['reference_no'] ?: '—')) ?></td><td class="px-5 py-3 text-right font-semibold">BDT <?= number_format((float) $payment['amount'], 2) ?></td></tr>
        <?php endforeach; endif; ?></tbody></table></div>
    </section>
<?php endif; ?>
