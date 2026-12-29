<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

/**
 * @var array<string, mixed> $status
 * @var list<array<string, mixed>> $unrecognised
 * @var list<array<string, mixed>> $links
 * @var list<array<string, mixed>> $branches
 * @var array<string, mixed> $saved
 * @var bool $agentConfigured
 * @var string $serverUrl
 * @var int $branchId
 */
$configured = (bool) $status['configured'];
$savedBranch = (int) ($saved['branch_id'] ?? $status['branch_id']);
$passwordPlaceholder = $configured ? 'Leave blank to keep the saved password' : 'Device account password';
?>
<header class="flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="text-3xl font-semibold">Attendance terminal</h1>
    <p class="mt-1 text-sm text-white">Hikvision DS-K1T642 series · ISAPI link for this campus</p>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <?php if ($configured): ?>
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

<?php if (!$configured): ?>
<section class="mt-6 rounded-2xl border border-amber-700/60 bg-amber-950/25 p-5">
  <h2 class="text-lg font-semibold text-amber-100">Terminal not set up yet</h2>
  <p class="mt-2 text-sm text-amber-100/80">Enter the terminal details below and click <strong>Test connection</strong>, then <strong>Save</strong>. The attendance sync will start polling the terminal.</p>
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
    <p class="mt-1 text-xs text-slate-400">Polled by the scheduled sync job</p>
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

<?php endif; ?>

<section id="setup" class="mt-6 rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
  <div class="border-b border-green-900/60 px-5 py-4">
    <h2 class="text-lg font-semibold">Terminal connection</h2>
    <p class="mt-1 text-sm text-slate-300">Saved here and used by the sync on this server. Leave the password blank to keep the current one.</p>
  </div>
  <div class="grid gap-6 p-5 lg:grid-cols-2">
    <form method="post" action="<?= Url::to('/settings/hikvision/save') ?>" class="grid gap-4 sm:grid-cols-2">
      <?= Csrf::field() ?>
      <label class="block sm:col-span-2">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Terminal address</span>
        <input name="base_url" type="url" required value="<?= View::escape((string) ($saved['base_url'] ?? $status['base_url'])) ?>" placeholder="http://192.168.10.101" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
        <span class="mt-1 block text-xs text-slate-400">The IP or URL of the terminal on the school network, e.g. http://192.168.10.101</span>
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Username</span>
        <input name="username" type="text" required value="<?= View::escape((string) ($saved['username'] ?? $status['username'])) ?>" placeholder="admin" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm" autocomplete="off">
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Password</span>
        <input name="password" type="password" value="" placeholder="<?= View::escape($passwordPlaceholder) ?>" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm" autocomplete="new-password">
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Campus</span>
        <select name="branch_id" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
          <?php foreach ($branches as $branch): ?>
            <option value="<?= (int) $branch['id'] ?>"<?= (int) $branch['id'] === $savedBranch ? ' selected' : '' ?>><?= View::escape($branch['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="mt-1 block text-xs text-slate-400">Attendance from this terminal is saved to this campus.</span>
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">TLS certificate</span>
        <select name="verify_tls" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
          <option value="1"<?= (bool) ($saved['verify_tls'] ?? $status['verify_tls'] ?? true) ? ' selected' : '' ?>>Verify certificate (https)</option>
          <option value="0"<?= !(bool) ($saved['verify_tls'] ?? $status['verify_tls'] ?? true) ? ' selected' : '' ?>>Do not verify (self-signed)</option>
        </select>
      </label>
      <div class="sm:col-span-2 flex flex-wrap items-center gap-2">
        <button class="rounded-lg bg-teal-400/90 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-teal-300">Save connection</button>
        <button formaction="<?= Url::to('/settings/hikvision/test') ?>" class="rounded-lg border border-green-800 px-4 py-2 text-sm font-semibold text-white hover:border-teal-400/60">Test connection</button>
        <span class="text-xs text-slate-400">Test checks the terminal before you save.</span>
      </div>
    </form>

    <div class="rounded-xl border border-green-800/70 bg-[#062f2d]/45 p-4 text-sm text-slate-300">
      <h3 class="text-sm font-semibold text-emerald-100">How the sync runs</h3>
      <ul class="mt-3 list-disc space-y-2 pl-5 text-xs leading-5">
        <li><strong>On this server</strong> (same network or VPN): schedule <code class="rounded bg-black/30 px-1.5 py-0.5">php scripts/sync-hikvision-attendance.php</code> every minute (cron on Linux, Task Scheduler on Windows).</li>
        <li><strong>From a school PC</strong> (server cannot reach the terminal): the PC runs <code class="rounded bg-black/30 px-1.5 py-0.5">php scripts/sync-agent.php</code> every minute and posts the events to this server. It needs the agent key below in its <code class="rounded bg-black/30 px-1.5 py-0.5">.env</code> as <code class="rounded bg-black/30 px-1.5 py-0.5">AGENT_KEY</code>, and <code class="rounded bg-black/30 px-1.5 py-0.5">AGENT_SERVER_URL</code>.</li>
        <li>Every poll rechecks the last two minutes, so no event is missed at the boundary. The first run backfills three days.</li>
        <li>To catch up a day, run the sync with <code class="rounded bg-black/30 px-1.5 py-0.5">--since="YYYY-MM-DD 00:00:00"</code>.</li>
      </ul>
      <h3 class="mt-4 text-sm font-semibold text-emerald-100">School PC (agent) setup</h3>
      <?php if ($agentConfigured): ?>
        <p class="mt-2 text-xs">The server accepts agent events. On the PC, run:</p>
        <pre class="mt-2 overflow-x-auto rounded-lg bg-black/40 p-3 text-[11px] leading-5 text-emerald-100">php scripts\sync-agent.php --server=<?= View::escape($serverUrl) ?> --key=&lt;AGENT_KEY&gt;</pre>
        <p class="mt-2 text-xs text-slate-400">Or put <code class="rounded bg-black/30 px-1.5 py-0.5">AGENT_SERVER_URL</code> and <code class="rounded bg-black/30 px-1.5 py-0.5">AGENT_KEY</code> in the PC's <code class="rounded bg-black/30 px-1.5 py-0.5">.env</code> and schedule <code class="rounded bg-black/30 px-1.5 py-0.5">php scripts\sync-agent.php</code> every minute in Task Scheduler.</p>
      <?php else: ?>
        <p class="mt-2 text-xs">To let a school PC post events to this server, add a key to this server's <code class="rounded bg-black/30 px-1.5 py-0.5">.env</code> and reload this page:</p>
        <pre class="mt-2 overflow-x-auto rounded-lg bg-black/40 p-3 text-[11px] leading-5 text-emerald-100">HIKVISION_AGENT_KEY=<?= View::escape(bin2hex(random_bytes(16))) ?></pre>
        <p class="mt-2 text-xs text-slate-400">The PC needs the same key. Events are accepted at <code class="rounded bg-black/30 px-1.5 py-0.5"><?= View::escape($serverUrl) ?>/api/hikvision/events</code>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($configured): ?>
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
<?php endif; ?>

<section id="links" class="mt-6 overflow-hidden rounded-2xl border border-green-900/60 bg-[#0b3425]/80">
  <div class="border-b border-green-900/60 px-5 py-4">
    <h2 class="text-lg font-semibold">Terminal number links</h2>
    <p class="mt-1 text-sm text-slate-300">
      The terminal uses short numbers (1, 42) while school records use IDs like STU-2026-078 or TCH-111.
      A link maps one terminal number to one person. Without a link, a terminal number must equal the person's ID exactly.
    </p>
  </div>
  <div class="grid gap-6 p-5 lg:grid-cols-2">
    <div class="overflow-x-auto">
      <table class="admit-list-table w-full min-w-[360px] text-left text-sm">
        <thead class="text-xs uppercase tracking-wide text-green-100/60">
          <tr><th class="px-3 py-2">Terminal no.</th><th class="px-3 py-2">Person</th><th class="px-3 py-2">School ID</th><th class="px-3 py-2"></th></tr>
        </thead>
        <tbody class="divide-y divide-green-900/50">
        <?php if ($links === []): ?>
          <tr><td colspan="4" class="px-3 py-8 text-center text-slate-400">No links yet. Terminal numbers must match a person's ID exactly until you add one.</td></tr>
        <?php else: foreach ($links as $link): ?>
          <tr>
            <td class="px-3 py-2 font-mono text-xs text-emerald-200"><?= View::escape($link['employee_no']) ?></td>
            <td class="px-3 py-2 text-slate-200"><?= View::escape((string) $link['person_name']) ?> <span class="text-xs text-slate-400">(<?= View::escape(ucfirst((string) $link['person_type'])) ?>)</span></td>
            <td class="px-3 py-2 font-mono text-xs text-slate-300"><?= View::escape((string) $link['school_id']) ?></td>
            <td class="px-3 py-2 text-right">
              <form method="post" action="<?= Url::to('/settings/hikvision/unlink') ?>" onsubmit="return confirm('Remove this link?');">
                <?= Csrf::field() ?>
                <input type="hidden" name="employee_no" value="<?= View::escape($link['employee_no']) ?>">
                <input type="hidden" name="branch_id" value="<?= (int) $link['branch_id'] ?>">
                <button class="rounded-lg border border-rose-800/70 px-2.5 py-1 text-xs text-rose-200 hover:border-rose-500">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <form method="post" action="<?= Url::to('/settings/hikvision/link') ?>" class="grid gap-3 self-start rounded-xl border border-green-800/70 bg-[#062f2d]/45 p-4 sm:grid-cols-2">
      <?= Csrf::field() ?>
      <h3 class="text-sm font-semibold text-emerald-100 sm:col-span-2">Add a link</h3>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Terminal number</span>
        <input name="employee_no" type="text" required placeholder="e.g. 42" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
      </label>
      <label class="block">
        <span class="text-xs uppercase tracking-wide text-green-100/60">Type</span>
        <select name="person_type" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
          <option value="teacher">Teacher</option>
          <option value="staff">Staff</option>
          <option value="student">Student</option>
        </select>
      </label>
      <label class="block sm:col-span-2">
        <span class="text-xs uppercase tracking-wide text-green-100/60">School ID</span>
        <input name="school_id" type="text" required placeholder="e.g. TCH-111 or STU-2026-078" class="mt-1 w-full rounded-lg border border-green-800/80 bg-[#062f2d] px-3 py-2 text-sm">
      </label>
      <input type="hidden" name="branch_id" value="<?= (int) $status['branch_id'] ?>">
      <div class="sm:col-span-2">
        <button class="rounded-lg bg-teal-400/90 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-teal-300">Save link</button>
      </div>
    </form>
  </div>
</section>

<section class="mt-6 rounded-2xl border border-green-900/60 bg-[#0b3425]/60 p-5 text-sm text-slate-300">
  <h2 class="text-base font-semibold text-white">How the link works</h2>
  <ul class="mt-3 list-disc space-y-2 pl-5">
    <li>The app polls <code class="rounded bg-black/30 px-1.5 py-0.5 text-xs">/ISAPI/AccessControl/AcsEvent</code> over HTTP with Digest authentication and writes matching events into the attendance registers.</li>
    <li>The sync remembers its last poll and rechecks a two-minute overlap so no event is missed at the boundary.</li>
    <li>The terminal's employee number must equal the student's student ID or the teacher's/staff's employee ID, or match a link above. Face templates and photos stay on the device.</li>
  </ul>
</section>
