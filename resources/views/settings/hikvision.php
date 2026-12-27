<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
?>
<header class="flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="text-3xl font-semibold">Attendance terminal</h1>
    <p class="mt-1 text-sm text-white">ISAPI link to the Hikvision DS-K1T642 series terminal · Main Campus</p>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <?php if ($status['configured']): ?>
    <form method="post" action="<?= Url::to('/settings/hikvision/sync') ?>">
      <?= Csrf::field() ?>
      <button class="rounded-lg bg-teal-400/90 px-3 py-1.5 text-sm font-semibold text-slate-950 hover:bg-teal-300">Sync now</button>
    </form>
    <?php endif; ?>
    <a class="rounded-lg border border-green-800 px-3 py-1.5 text-sm" href="<?= Url::to('/attendance-register') ?>">Attendance register</a>
    <a class="rounded-lg border border-green-800 px-3 py-1.5 text-sm" href="<?= Url::to('/teacher-attendances') ?>">Teacher register</a>
    <a class="rounded-lg border border-green-800 px-3 py-1.5 text-sm" href="<?= Url::to('/staff-attendances') ?>">Staff register</a>
  </div>
</header>

<?php if (!$status['configured']): ?>
<section class="mt-6 rounded-2xl border border-amber-700/60 bg-amber-950/25 p-5">
  <h2 class="text-lg font-semibold text-amber-100">Terminal not configured</h2>
  <p class="mt-2 text-sm text-amber-100/80"><?= View::escape($status['error']) ?></p>
  <p class="mt-3 text-sm text-amber-100/70">Add these keys to the server <code class="rounded bg-black/30 px-1.5 py-0.5 text-xs">.env</code> file, then reload this page:</p>
  <pre class="mt-2 overflow-x-auto rounded-xl bg-black/40 p-4 text-xs leading-6 text-emerald-100">HIKVISION_ISAPI_BASE_URL=http://10.20.0.15
HIKVISION_ISAPI_USERNAME=app-reader
HIKVISION_ISAPI_PASSWORD=your-device-account-password
HIKVISION_BRANCH_ID=<?= (int) $status['branch_id'] ?></pre>
</section>
<?php else: ?>

<section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
  <div class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
    <p class="text-xs uppercase tracking-wide text-green-100/60">Terminal link</p>
    <p class="mt-2 text-lg font-semibold <?= $status['reachable'] ? 'text-emerald-300' : 'text-rose-300' ?>">
      <?= $status['reachable'] ? 'Reachable' : 'Unreachable' ?>
    </p>
    <p class="mt-1 truncate text-xs text-slate-400" title="<?= View::escape($status['base_url']) ?>"><?= View::escape($status['base_url']) ?></p>
  </div>
  <div class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
    <p class="text-xs uppercase tracking-wide text-green-100/60">Last sync</p>
    <p class="mt-2 text-lg font-semibold text-white">
      <?= $status['last_polled_at'] ? View::escape(\App\Core\DateFormatter::format($status['last_polled_at'], true)) : 'Never' ?>
    </p>
    <p class="mt-1 text-xs text-slate-400">Polled by the scheduled CLI job</p>
  </div>
  <div class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
    <p class="text-xs uppercase tracking-wide text-green-100/60">Marked by terminal</p>
    <p class="mt-2 text-lg font-semibold text-white">
      <?= (int) $status['marked']['students'] + (int) $status['marked']['teachers'] + (int) $status['marked']['staff'] ?> records
    </p>
    <p class="mt-1 text-xs text-slate-400">
      <?= (int) $status['marked']['students'] ?> students · <?= (int) $status['marked']['teachers'] ?> teachers · <?= (int) $status['marked']['staff'] ?> staff
    </p>
  </div>
  <div class="rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5">
    <p class="text-xs uppercase tracking-wide text-green-100/60">Device</p>
    <p class="mt-2 truncate text-lg font-semibold text-white">
      <?= $status['device_info'] ? View::escape($status['device_info']['model'] ?: 'Connected') : '—' ?>
    </p>
    <p class="mt-1 truncate text-xs text-slate-400">
      <?= $status['device_info'] ? View::escape($status['device_info']['firmware']) : 'Device details unavailable' ?>
    </p>
  </div>
</section>

<?php if ($status['error'] !== null): ?>
<section class="mt-4 rounded-2xl border border-rose-800/60 bg-rose-950/25 p-5">
  <h2 class="text-sm font-semibold text-rose-100">Connection problem</h2>
  <p class="mt-1 text-sm text-rose-100/80"><?= View::escape($status['error']) ?></p>
</section>
<?php endif; ?>

<section class="mt-6 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
  <div class="border-b border-green-900/60 px-5 py-4">
    <h2 class="text-lg font-semibold">Never seen by the terminal</h2>
    <p class="mt-1 text-sm text-slate-300">
      These people are enrolled in the school system but the terminal has never reported them.
      Until a number matches on the device, their swipes are dropped. Enrol them on the terminal
      using the exact employee ID shown here.
    </p>
  </div>
  <div class="overflow-x-auto">
    <table class="admit-list-table w-full min-w-[640px] text-left text-sm">
      <thead class="text-xs uppercase tracking-wide text-green-100/60">
        <tr><th class="px-4 py-3">Employee ID</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Type</th></tr>
      </thead>
      <tbody class="divide-y divide-green-900/50">
      <?php if ($unrecognised === []): ?>
        <tr><td colspan="3" class="px-4 py-10 text-center text-white">Every enrolled person has been reported by the terminal.</td></tr>
      <?php else: foreach (array_slice($unrecognised, 0, 200) as $person): ?>
        <tr>
          <td class="px-4 py-3 font-mono text-xs text-emerald-200"><?= View::escape($person['employee_no']) ?></td>
          <td class="px-4 py-3 text-slate-200"><?= View::escape($person['name']) ?></td>
          <td class="px-4 py-3 text-slate-400"><?= View::escape(ucfirst($person['type'])) ?></td>
        </tr>
      <?php endforeach; if (count($unrecognised) > 200): ?>
        <tr><td colspan="3" class="px-4 py-3 text-center text-slate-400"><?= count($unrecognised) - 200 ?> more not shown.</td></tr>
      <?php endif; endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="mt-6 rounded-2xl border border-green-900/60 bg-[#0b3425]/60 p-5 text-sm text-slate-300">
  <h2 class="text-base font-semibold text-white">How the link works</h2>
  <ul class="mt-3 list-disc space-y-2 pl-5">
    <li>The app polls <code class="rounded bg-black/30 px-1.5 py-0.5 text-xs">/ISAPI/AccessControl/AcsEvent</code> over HTTP with Digest authentication and writes matching events into the attendance registers.</li>
    <li>The scheduled job <code class="rounded bg-black/30 px-1.5 py-0.5 text-xs">php scripts/sync-hikvision-attendance.php</code> remembers its last poll and rechecks a two-minute overlap so no event is missed at the boundary.</li>
    <li>The first run backfills three days. Later runs continue from the last poll.</li>
    <li>The terminal's employee number must equal the student's student ID or the teacher's/staff's employee ID. Face templates and photos stay on the device.</li>
  </ul>
</section>

<?php endif; ?>
