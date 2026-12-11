<?php
$toastType = (string) ($toast['type'] ?? 'success');
$toastStyles = [
    'error' => ['role' => 'alert', 'live' => 'assertive', 'icon' => '!', 'accent' => 'border-rose-300/20', 'iconStyle' => 'bg-rose-400/15 text-rose-300'],
    'warning' => ['role' => 'status', 'live' => 'polite', 'icon' => '!', 'accent' => 'border-amber-300/20', 'iconStyle' => 'bg-amber-300/15 text-amber-200'],
    'info' => ['role' => 'status', 'live' => 'polite', 'icon' => 'i', 'accent' => 'border-emerald-300/20', 'iconStyle' => 'bg-emerald-300/15 text-emerald-200'],
    'success' => ['role' => 'status', 'live' => 'polite', 'icon' => '✓', 'accent' => 'border-emerald-300/25', 'iconStyle' => 'bg-emerald-300/15 text-emerald-200'],
];
$toastStyle = $toastStyles[$toastType] ?? $toastStyles['success'];
?>
<div id="app-toast" data-autodismiss-ms="7000" role="<?= $toastStyle['role'] ?>" aria-live="<?= $toastStyle['live'] ?>" class="toast-enter toast-auto-dismiss fixed bottom-5 right-5 z-[100] flex w-max max-w-[calc(100vw-2rem)] items-center gap-3 overflow-hidden rounded-xl border <?= $toastStyle['accent'] ?> bg-[#050b1b]/95 px-4 py-3 text-slate-100 shadow-[0_12px_36px_rgba(0,0,0,.38)] backdrop-blur">
    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full <?= $toastStyle['iconStyle'] ?>" aria-hidden="true"><?= \App\Core\View::escape($toastStyle['icon']) ?></span>
    <span class="min-w-0 flex-1 text-sm leading-5"><?= \App\Core\View::escape((string) ($toast['message'] ?? '')) ?></span>
    <button type="button" data-toast-dismiss class="ml-1 grid h-6 w-6 shrink-0 place-items-center rounded-md text-slate-300/70 transition hover:bg-white/5 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-300" aria-label="Dismiss notification">×</button>
    <span class="toast-progress pointer-events-none absolute inset-x-0 bottom-0 h-[2px] bg-white/10" aria-hidden="true"></span>
</div>
