<?php
use App\Core\Url;
use App\Core\View;
$iceJson = json_encode($iceServers ?? [], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
?>
<section class="mx-auto max-w-4xl" data-voice-calls
    data-token="<?= View::escape($csrfToken) ?>"
    data-start-url="<?= View::escape(Url::to('/portal/calls/start')) ?>"
    data-poll-url="<?= View::escape(Url::to('/portal/calls/poll')) ?>"
    data-action-url="<?= View::escape(Url::to('/portal/calls/action')) ?>"
    data-signal-url="<?= View::escape(Url::to('/portal/calls/signal')) ?>"
    data-turn-configured="<?= !empty($turnConfigured) ? '1' : '0' ?>"
    data-ice-servers="<?= View::escape($iceJson ?: '[]') ?>">
    <div class="rounded-2xl border border-emerald-300/15 bg-[#0b3425]/90 p-5 sm:p-7">
        <p class="text-xs font-semibold uppercase tracking-[.18em] text-emerald-300">Parent and school communication</p>
        <h1 class="mt-2 text-2xl font-semibold text-white sm:text-3xl">Internet voice calls</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-emerald-50/70">Call a linked teacher or parent from this portal using an internet connection. No SIM balance is used. Keep this page open while you wait for a call.</p>
    </div>

    <div class="mt-5 rounded-2xl border border-emerald-300/15 bg-[#0b3425]/70 p-4 sm:p-6">
        <h2 class="text-lg font-semibold text-white">Available contacts</h2>
        <?php if ($contacts === []): ?>
            <p class="mt-3 rounded-xl border border-white/10 bg-black/10 p-4 text-sm text-emerald-50/65">No linked parent or teacher accounts are available for calls yet. Ask the school office to link the portal accounts and class relationships.</p>
        <?php else: ?>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <?php foreach ($contacts as $contact): ?>
                    <article class="flex min-w-0 items-center justify-between gap-3 rounded-xl border border-white/10 bg-black/10 p-3 sm:p-4">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-white"><?= View::escape($contact['name']) ?></h3>
                            <p class="mt-1 text-xs capitalize text-emerald-50/60"><?= View::escape($contact['role']) ?><?php if ($contact['student_name'] !== ''): ?> · <?= View::escape($contact['student_name']) ?><?php endif; ?><?php if ($contact['class_name'] !== ''): ?> · <?= View::escape($contact['class_name']) ?><?php endif; ?></p>
                        </div>
                        <button type="button" data-call-target="<?= (int) $contact['user_id'] ?>" data-call-student="<?= (int) $contact['student_id'] ?>" data-call-name="<?= View::escape($contact['name']) ?>" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl bg-emerald-400 px-3 py-2 text-sm font-semibold text-slate-950 transition hover:bg-emerald-300 disabled:cursor-not-allowed disabled:opacity-50" aria-label="Call <?= View::escape($contact['name']) ?>">
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>
                            <span>Call</span>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div data-call-status class="mt-4 min-h-6 text-center text-sm text-emerald-100/70" role="status" aria-live="polite">Ready for calls. Keep this page open to receive one.</div>

    <section data-call-active hidden class="fixed inset-x-3 bottom-3 z-40 mx-auto max-w-md rounded-2xl border border-emerald-200/20 bg-[#082b23] p-4 shadow-2xl sm:inset-x-auto sm:bottom-6 sm:p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0"><p class="text-xs uppercase tracking-wider text-emerald-200/60">Internet voice call</p><h2 data-call-peer-name class="mt-1 truncate text-lg font-semibold text-white"></h2><p data-call-state class="mt-1 text-sm text-emerald-100/70">Connecting…</p></div>
            <button type="button" data-call-end class="min-h-11 shrink-0 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500">End call</button>
        </div>
        <audio data-remote-audio autoplay playsinline class="hidden"></audio>
    </section>

    <section data-call-incoming hidden class="fixed inset-x-3 bottom-3 z-50 mx-auto max-w-md rounded-2xl border border-emerald-200/25 bg-[#082b23] p-4 shadow-2xl sm:inset-x-auto sm:bottom-6 sm:p-5" role="dialog" aria-modal="false" aria-labelledby="incoming-call-heading">
        <p class="text-xs uppercase tracking-wider text-emerald-200/60">Incoming internet voice call</p>
        <h2 id="incoming-call-heading" data-incoming-name class="mt-1 truncate text-lg font-semibold text-white"></h2>
        <p data-incoming-context class="mt-1 text-sm text-emerald-100/70"></p>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <button type="button" data-call-decline class="min-h-11 rounded-xl border border-white/10 px-3 py-2 text-sm font-semibold text-white hover:bg-white/5">Decline</button>
            <button type="button" data-call-accept class="min-h-11 rounded-xl bg-emerald-400 px-3 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-300">Answer</button>
        </div>
    </section>
</section>
<script src="<?= View::escape(Url::to('/assets/portal-calls.js?v=' . (string) @filemtime(__DIR__ . '/../../../public/assets/portal-calls.js'))) ?>" defer></script>
