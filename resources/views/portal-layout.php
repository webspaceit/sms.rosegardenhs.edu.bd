<?php
/**
 * The portal shell.
 *
 * Teachers, students and parents get a simpler page than the administration
 * screens: a top bar, the account they are signed in with, and a short menu
 * of the pages that belong to their role.
 */
use App\Core\Auth;
use App\Core\Toast;
use App\Core\Url;
use App\Core\View;

$toast = Toast::pull();
$portalUser = Auth::user();
$portalMenu = $portalMenu ?? [];
$portalRole = (string) ($portalUser['role'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::escape($title ?? 'Portal') ?> · <?= View::escape(\App\Core\BrowserTitle::siteName()) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/style.css">
    <link rel="stylesheet" href="<?= Url::to('/assets/date-picker.css?v=' . (string) @filemtime(__DIR__ . '/../../public/assets/date-picker.css')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:'DM Sans',sans-serif}
        :is(input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button]):not([type=reset]):not([type=file]):not([type=range]),textarea,select){background-color:#062f2d;border-color:rgba(22,101,52,.8);color:#f1f5f9;color-scheme:dark}
        :is(input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button]):not([type=reset]):not([type=file]):not([type=range]),textarea)::placeholder{color:#94a3b8;opacity:1}
        :is(input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=submit]):not([type=button]):not([type=reset]):not([type=file]):not([type=range]),textarea,select):focus{border-color:#34d399;outline:none;box-shadow:0 0 0 2px rgba(52,211,153,.18)}
        select option{background-color:#062f2d;color:#f1f5f9}
        select option:checked,select option:hover,select option:focus,select option:active{background-color:#047857;color:#fff}
        *{scrollbar-width:thin;scrollbar-color:rgba(22,135,83,.9) rgba(4,47,41,.72)}
        *::-webkit-scrollbar{width:8px;height:8px}
        *::-webkit-scrollbar-track{border-radius:999px;background:rgba(4,47,41,.72)}
        *::-webkit-scrollbar-thumb{border:2px solid rgba(4,47,41,.72);border-radius:999px;background:linear-gradient(180deg,rgba(52,180,117,.86),rgba(19,121,75,.78));background-clip:padding-box}
        *::-webkit-scrollbar-thumb:hover{background:linear-gradient(180deg,rgba(110,231,183,.95),rgba(34,197,94,.88));background-clip:padding-box}
        *::-webkit-scrollbar-corner{background:rgba(4,47,41,.72)}
        .toast-enter{animation:toast-in .2s ease-out}
        .toast-auto-dismiss{animation:toast-in .2s ease-out,toast-out .35s ease 6.65s forwards}
        .toast-progress::after{content:"";display:block;width:100%;height:100%;background:rgba(110,231,183,.85);transform:scaleX(1);transform-origin:left center;animation:toast-progress-drain 7s linear forwards}
        @keyframes toast-progress-drain{to{transform:scaleX(0)}}
        .app-confirmation-toast{position:fixed!important;top:1.25rem!important;left:50%!important;right:auto!important;bottom:auto!important;width:min(34rem,calc(100vw - 2rem))!important;max-width:34rem!important;transform:translateX(-50%);z-index:70}
        @keyframes confirm-toast-in{from{opacity:0;translate:0 -8px}to{opacity:1;translate:0 0}}
        @keyframes toast-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
        @keyframes toast-out{to{opacity:0;visibility:hidden;transform:translateY(6px)}}
    </style>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/plugins/monthSelect/index.js" defer></script>
    <script src="<?= Url::to('/assets/app.js?v=20261212-allocation-picker-fix') ?>" defer></script>
</head>
<body class="min-h-screen bg-[#06150d] text-emerald-50 antialiased">
    <header class="sticky top-0 z-30 border-b border-white/10 bg-[#06150d]/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-5 py-3">
            <a href="<?= Url::to('/portal') ?>" class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-green-400 to-sky-500 font-bold text-slate-950">WS</span>
                <span class="hidden sm:block">
                    <span class="block text-sm font-semibold leading-tight">WSIT School</span>
                    <span class="block font-mono text-[9px] uppercase tracking-[0.2em] text-emerald-100/50"><?= View::escape(ucfirst($portalRole)) ?> portal</span>
                </span>
            </a>

            <?php if ($portalMenu !== []): ?>
                <nav class="flex flex-wrap items-center gap-1 sm:ml-4" aria-label="Portal">
                    <?php foreach ($portalMenu as $item): ?>
                        <a href="<?= Url::to($item['href']) ?>" class="rounded-lg px-3 py-1.5 text-[13px] text-emerald-100/70 transition hover:bg-white/[0.06] hover:text-white"><?= View::escape($item['title']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <div class="ml-auto flex items-center gap-3">
                <span class="hidden text-right sm:block">
                    <span class="block text-sm font-medium leading-tight"><?= View::escape((string) ($portalUser['name'] ?? '')) ?></span>
                    <span class="block font-mono text-[9px] uppercase tracking-[0.18em] text-emerald-100/50"><?= View::escape($portalRole) ?></span>
                </span>
                <span class="grid h-9 w-9 place-items-center rounded-full bg-green-400/15 text-sm font-semibold text-green-100"><?= View::escape(strtoupper(substr((string) ($portalUser['name'] ?? 'U'), 0, 1))) ?></span>
                <form method="post" action="<?= Url::to('/logout') ?>" data-no-ajax>
                    <?= \App\Core\Csrf::field() ?>
                    <button class="rounded-lg border border-white/10 px-3 py-1.5 text-xs text-emerald-100/60 transition hover:border-red-300/40 hover:text-red-200">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-7">
        <?= $content ?>
    </main>

    <?php if ($toast): require BASE_PATH . '/resources/views/partials/toast.php'; endif; ?>
</body>
</html>
