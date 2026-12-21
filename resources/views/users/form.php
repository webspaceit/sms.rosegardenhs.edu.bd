<?php
/**
 * Create or change an account.
 *
 * @var array<string, mixed>|null $account
 * @var array<string, string> $roles
 * @var array<int, string> $students
 * @var array<int, array{name:string, employee_id:string}> $teachers
 * @var array<int, string> $guardians
 */
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

$editing = $account !== null;
$value = static function (string $name, mixed $fallback = '') use ($account): mixed {
    return $account !== null && array_key_exists($name, $account) && $account[$name] !== null
        ? $account[$name]
        : $fallback;
};
$linkType = (string) $value('link_type', '');
?>
<div class="mx-auto max-w-3xl">
    <a href="<?= Url::to('/users') ?>" class="text-sm text-teal-300 hover:text-teal-200">← User accounts</a>
    <h1 class="mt-2 text-3xl font-semibold"><?= $editing ? 'Edit account' : 'New account' ?></h1>
    <p class="mt-1 text-sm text-white">A teacher, student or parent account needs to be linked to its person record to reach the portal.</p>

    <form id="user-account-form" method="post" action="<?= Url::to($editing ? '/users/update' : '/users') ?>" data-no-ajax class="mt-7 rounded-2xl border border-green-900/60 bg-[#0b3425]/80 p-5 sm:p-6">
        <?= Csrf::field() ?>
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><?php endif; ?>

        <div class="grid gap-5 sm:grid-cols-2">
            <label class="text-sm">
                <span class="mb-1.5 block text-slate-300">Name <span class="text-rose-300">*</span></span>
                <input required name="name" data-account-name value="<?= View::escape((string) $value('name')) ?>" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400">
            </label>

            <label class="text-sm">
                <span class="mb-1.5 block text-slate-300">Email <span class="text-rose-300">*</span></span>
                <input required type="email" name="email" value="<?= View::escape((string) $value('email')) ?>" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400">
            </label>

            <label class="text-sm">
                <span class="mb-1.5 block text-slate-300">Password <?= $editing ? '' : '<span class="text-rose-300">*</span>' ?></span>
                <input type="password" name="password"<?= $editing ? '' : ' required' ?> minlength="8" placeholder="<?= $editing ? 'Leave blank to keep the current password' : 'At least 8 characters' ?>" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm outline-none focus:border-teal-400">
            </label>

            <label class="text-sm">
                <span class="mb-1.5 block text-slate-300">Role <span class="text-rose-300">*</span></span>
                <select name="role" id="account-role" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                    <?php foreach ($roles as $role => $label): ?>
                        <option value="<?= View::escape($role) ?>"<?= (string) $value('role', 'admin') === $role ? ' selected' : '' ?>><?= View::escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="text-sm">
                <span class="mb-1.5 block text-slate-300">Acts as</span>
                <select name="link_type" id="link-type" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm">
                    <option value="">Not linked</option>
                    <option value="student"<?= $linkType === 'student' ? ' selected' : '' ?>>A student</option>
                    <option value="teacher"<?= $linkType === 'teacher' ? ' selected' : '' ?>>A teacher</option>
                    <option value="guardian"<?= $linkType === 'guardian' ? ' selected' : '' ?>>A guardian</option>
                </select>
            </label>

            <div class="text-sm" data-link-panel="student" hidden>
                <label for="student-picker-toggle" class="mb-1.5 block text-slate-300">Student</label>
                <div class="relative" data-person-picker>
                    <button id="student-picker-toggle" type="button" data-person-picker-toggle aria-haspopup="listbox" aria-expanded="false" class="flex min-h-[42px] w-full appearance-none items-center justify-between gap-3 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-left text-sm text-white outline-none focus:border-teal-400"><span data-person-picker-label class="min-w-0 flex-1 truncate whitespace-nowrap">Choose a student</span><svg aria-hidden="true" viewBox="0 0 20 20" class="h-4 w-4 shrink-0 text-slate-400" fill="currentColor"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg></button>
                    <div data-person-picker-menu hidden class="absolute left-0 top-full z-30 mt-2 w-full overflow-hidden rounded-xl border border-slate-700 bg-[#071b18] shadow-2xl">
                        <div class="border-b border-white/10 p-2"><input type="search" data-person-search autocomplete="off" placeholder="Search students" aria-label="Search students" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white outline-none placeholder:text-slate-500 focus:border-teal-400"></div>
                        <div data-person-picker-options role="listbox" aria-label="Students" class="max-h-56 overflow-y-auto p-1"></div>
                    </div>
                    <select id="student-link-select" name="link_id_student" data-person-select aria-hidden="true" tabindex="-1" class="hidden">
                        <option value="0">Choose a student</option>
                        <?php foreach ($students as $id => $name): ?>
                            <option value="<?= (int) $id ?>" data-person-name="<?= View::escape((string) preg_replace('/\\s+\\([^)]*\\)$/', '', $name)) ?>"<?= $linkType === 'student' && (int) $value('link_id') === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="text-sm" data-link-panel="teacher" hidden>
                <label for="teacher-picker-toggle" class="mb-1.5 block text-slate-300">Teacher</label>
                <div class="relative" data-person-picker>
                    <button id="teacher-picker-toggle" type="button" data-person-picker-toggle aria-haspopup="listbox" aria-expanded="false" class="flex min-h-[42px] w-full appearance-none items-center justify-between gap-3 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-left text-sm text-white outline-none focus:border-teal-400">
                        <span data-person-picker-label class="min-w-0 flex-1 truncate whitespace-nowrap">Choose a teacher</span>
                        <svg aria-hidden="true" viewBox="0 0 20 20" class="h-4 w-4 shrink-0 text-slate-400" fill="currentColor"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    </button>
                    <div data-person-picker-menu hidden class="absolute left-0 top-full z-30 mt-2 w-full overflow-hidden rounded-xl border border-slate-700 bg-[#071b18] shadow-2xl">
                        <div class="border-b border-white/10 p-2">
                            <input type="search" data-person-search autocomplete="off" placeholder="Search teacher name or ID" aria-label="Search teacher name or ID" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white outline-none placeholder:text-slate-500 focus:border-teal-400">
                        </div>
                        <div data-person-picker-options role="listbox" aria-label="Teachers" class="max-h-56 overflow-y-auto p-1"></div>
                    </div>
                    <select id="teacher-link-select" name="link_id_teacher" data-person-select data-teacher-link-select aria-hidden="true" tabindex="-1" class="hidden">
                        <option value="0">Choose a teacher</option>
                        <?php foreach ($teachers as $id => $teacher): ?>
                            <option value="<?= (int) $id ?>" data-person-name="<?= View::escape($teacher['name']) ?>"<?= $linkType === 'teacher' && (int) $value('link_id') === (int) $id ? ' selected' : '' ?>><?= View::escape($teacher['name']) ?> · <?= View::escape($teacher['employee_id']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="text-sm" data-link-panel="guardian" hidden>
                <label for="guardian-picker-toggle" class="mb-1.5 block text-slate-300">Guardian</label>
                <div class="relative" data-person-picker>
                    <button id="guardian-picker-toggle" type="button" data-person-picker-toggle aria-haspopup="listbox" aria-expanded="false" class="flex min-h-[42px] w-full appearance-none items-center justify-between gap-3 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-left text-sm text-white outline-none focus:border-teal-400"><span data-person-picker-label class="min-w-0 flex-1 truncate whitespace-nowrap">Choose a guardian</span><svg aria-hidden="true" viewBox="0 0 20 20" class="h-4 w-4 shrink-0 text-slate-400" fill="currentColor"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg></button>
                    <div data-person-picker-menu hidden class="absolute left-0 top-full z-30 mt-2 w-full overflow-hidden rounded-xl border border-slate-700 bg-[#071b18] shadow-2xl">
                        <div class="border-b border-white/10 p-2"><input type="search" data-person-search autocomplete="off" placeholder="Search guardians" aria-label="Search guardians" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white outline-none placeholder:text-slate-500 focus:border-teal-400"></div>
                        <div data-person-picker-options role="listbox" aria-label="Guardians" class="max-h-56 overflow-y-auto p-1"></div>
                    </div>
                    <select id="guardian-link-select" name="link_id_guardian" data-person-select aria-hidden="true" tabindex="-1" class="hidden">
                        <option value="0">Choose a guardian</option>
                        <?php foreach ($guardians as $id => $name): ?>
                            <option value="<?= (int) $id ?>" data-person-name="<?= View::escape($name) ?>"<?= $linkType === 'guardian' && (int) $value('link_id') === (int) $id ? ' selected' : '' ?>><?= View::escape($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2.5 self-end rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-slate-300">
                <input type="checkbox" name="is_active" value="1"<?= (int) $value('is_active', 1) === 1 ? ' checked' : '' ?> class="h-4 w-4 rounded border-slate-600 bg-slate-900 text-teal-400 focus:ring-teal-400">
                The account is active
            </label>
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= Url::to('/users') ?>" class="rounded-lg border border-slate-700 px-4 py-2.5 text-sm text-slate-300 hover:border-slate-500">Cancel</a>
            <button class="rounded-lg bg-teal-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-teal-300"><?= $editing ? 'Save changes' : 'Create account' ?></button>
        </div>
    </form>
</div>

<style>
#user-account-form [data-person-picker-toggle]::before,
#user-account-form [data-person-picker-toggle]::after{content:none!important;display:none!important}
</style>

<script>
(() => {
    const typeSelect = document.getElementById('link-type');
    const roleSelect = document.getElementById('account-role');
    const panels = document.querySelectorAll('[data-link-panel]');
    const nameInput = document.querySelector('[data-account-name]');
    const pickers = Array.from(document.querySelectorAll('[data-person-picker]'));
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'link_id';
    hiddenInput.value = '<?= (int) $value('link_id') ?>';
    typeSelect.form.appendChild(hiddenInput);

    const pickerParts = (picker) => ({
        panel: picker.closest('[data-link-panel]'),
        select: picker.querySelector('[data-person-select]'),
        toggle: picker.querySelector('[data-person-picker-toggle]'),
        label: picker.querySelector('[data-person-picker-label]'),
        menu: picker.querySelector('[data-person-picker-menu]'),
        options: picker.querySelector('[data-person-picker-options]'),
        search: picker.querySelector('[data-person-search]'),
    });

    const sync = () => {
        const type = typeSelect.value;
        panels.forEach((panel) => {
            const active = panel.dataset.linkPanel === type;
            panel.hidden = !active;
            const select = panel.querySelector('[data-person-select]');
            if (select) select.disabled = !active;
        });
        pickers.forEach((picker) => {
            if (pickerParts(picker).panel?.dataset.linkPanel !== type) closePicker(picker);
            const toggle = pickerParts(picker).toggle;
            if (toggle) toggle.disabled = pickerParts(picker).panel?.dataset.linkPanel !== type;
        });
        const active = document.querySelector('[data-link-panel="' + type + '"] [data-person-select]');
        hiddenInput.value = active && type !== '' ? active.value : '0';
    };

    const updatePickerLabel = (picker) => {
        const { select, label } = pickerParts(picker);
        if (!label || !select) return;
        const selected = select.selectedOptions[0];
        label.textContent = selected && selected.value !== '0' ? selected.textContent.trim() : (select.options[0]?.textContent.trim() || 'Choose');
    };

    const renderPickerOptions = (picker) => {
        const { select, options: list, search } = pickerParts(picker);
        if (!list || !select) return;
        const query = search?.value.trim().toLocaleLowerCase() || '';
        const matches = Array.from(select.options).filter((option) => option.value !== '0' && option.textContent.toLocaleLowerCase().includes(query));
        list.replaceChildren();
        if (matches.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-3 py-2 text-sm text-slate-400';
            empty.textContent = 'No matching people.';
            list.append(empty);
            return;
        }
        matches.forEach((option) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
            item.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-emerald-400/10 hover:text-white ' + (option.selected ? 'bg-emerald-400/15 text-emerald-100' : 'text-slate-200');
            item.textContent = option.textContent.trim();
            item.addEventListener('click', () => {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                closePicker(picker);
                pickerParts(picker).toggle?.focus();
            });
            list.append(item);
        });
    };

    function closePicker(picker) {
        const { menu, toggle } = pickerParts(picker);
        if (!menu || !toggle) return;
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
    }

    const openPicker = (picker) => {
        const { menu, toggle, search } = pickerParts(picker);
        if (!menu || !toggle || !search) return;
        search.value = '';
        renderPickerOptions(picker);
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        search.focus();
    };

    const syncAccountName = () => {
        const activeSelect = document.querySelector('[data-link-panel="' + typeSelect.value + '"] [data-person-select]');
        if (!activeSelect || activeSelect.value === '0') return;
        const personName = activeSelect.selectedOptions[0]?.dataset.personName?.trim();
        if (personName) nameInput.value = personName;
    };

    pickers.forEach((picker) => {
        const { select, toggle, search } = pickerParts(picker);
        updatePickerLabel(picker);
        toggle?.addEventListener('click', () => {
            if (pickerParts(picker).menu?.hidden) openPicker(picker);
            else closePicker(picker);
        });
        search?.addEventListener('input', () => renderPickerOptions(picker));
        search?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closePicker(picker);
                toggle?.focus();
            }
        });
        select?.addEventListener('change', () => {
            hiddenInput.value = typeSelect.value === pickerParts(picker).panel?.dataset.linkPanel ? select.value : '0';
            updatePickerLabel(picker);
            if (search) search.value = '';
            syncAccountName();
        });
    });

    document.addEventListener('click', (event) => {
        pickers.forEach((picker) => {
            if (!picker.contains(event.target)) closePicker(picker);
        });
    });

    typeSelect.addEventListener('change', () => {
        sync();
        syncAccountName();
    });
    roleSelect.addEventListener('change', () => {
        const roleLinkTypes = { student: 'student', teacher: 'teacher', parent: 'guardian' };
        typeSelect.value = roleLinkTypes[roleSelect.value] || '';
        sync();
        syncAccountName();
    });

    sync();
})();
</script>
