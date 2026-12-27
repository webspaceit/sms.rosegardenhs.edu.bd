<dialog data-face-attendance-dialog class="w-[min(48rem,calc(100vw-2rem))] rounded-2xl border border-emerald-200/20 bg-[#082f2a] p-0 text-white shadow-2xl backdrop:bg-slate-950/75">
    <div class="flex items-start justify-between border-b border-emerald-100/10 px-5 py-4">
        <div>
            <h2 class="text-lg font-semibold">Face assisted attendance</h2>
            <p class="mt-1 text-sm text-emerald-100/70">The camera stays on this device. No camera image or face template is saved.</p>
        </div>
        <button type="button" data-face-attendance-close aria-label="Close camera" class="grid h-9 w-9 place-items-center rounded-lg border border-white/10 text-white/70 hover:bg-white/5">×</button>
    </div>
    <div class="grid gap-4 p-5 md:grid-cols-[minmax(0,1.35fr)_minmax(14rem,.9fr)]">
        <div class="relative overflow-hidden rounded-xl border border-emerald-100/15 bg-black">
            <video data-face-attendance-video autoplay muted playsinline class="aspect-video w-full object-cover"></video>
            <div class="absolute inset-x-0 bottom-0 bg-black/60 px-3 py-2 text-xs text-white/90" data-face-attendance-status>Camera is off.</div>
        </div>
        <div class="flex min-h-48 flex-col rounded-xl border border-emerald-100/10 bg-white/[.03] p-4">
            <p class="text-sm font-semibold">Check-in steps</p>
            <p class="mt-2 text-xs leading-5 text-emerald-100/70">Start the camera and have one person look toward it. Check the displayed identity, then confirm before marking them present. People without usable profile photos can still be marked manually.</p>
            <div data-face-attendance-candidate hidden class="mt-4 rounded-lg border border-emerald-200/20 bg-emerald-300/[.06] p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-200">Possible match — verify the identity</p>
                <p data-face-candidate-name class="mt-2 font-semibold"></p>
                <p data-face-candidate-id class="mt-0.5 text-xs text-emerald-100/70"></p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" data-face-attendance-confirm class="rounded-lg bg-emerald-300 px-3 py-2 text-xs font-semibold text-emerald-950 hover:bg-emerald-200">Confirm present</button>
                    <button type="button" data-face-attendance-reject class="rounded-lg border border-white/15 px-3 py-2 text-xs font-medium text-white/85 hover:bg-white/5">Not this person</button>
                </div>
            </div>
            <button type="button" data-face-attendance-start class="mt-auto rounded-lg border border-emerald-200/20 bg-emerald-300/10 px-4 py-2.5 text-sm font-semibold text-emerald-100 hover:bg-emerald-300/15">Start camera and prepare register</button>
        </div>
    </div>
    <div class="flex items-center justify-between gap-3 border-t border-emerald-100/10 px-5 py-3 text-xs text-emerald-100/60">
        <span>Matches are suggestions. Staff must verify every person.</span>
        <button type="button" data-face-attendance-stop class="rounded-lg border border-white/10 px-3 py-2 font-medium text-white/80 hover:bg-white/5">Stop camera</button>
    </div>
</dialog>
<script src="<?= \App\Core\View::escape(\App\Core\Url::to('/assets/face-attendance/human.js?v=3.3.6')) ?>" defer></script>
<script src="<?= \App\Core\View::escape(\App\Core\Url::to('/assets/face-attendance.js?v=20261213')) ?>" defer></script>
