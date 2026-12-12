(() => {
  'use strict';

  const pickers = [...document.querySelectorAll('[data-allocation-teacher-picker]')];
  if (!pickers.length) return;

  pickers.forEach((picker) => {
    const subjectId = picker.dataset.allocationTeacherPicker;
    const list = picker.querySelector('[data-allocation-teacher-list]');
    const search = picker.querySelector('[data-allocation-teacher-search]');
    const value = picker.querySelector('[data-allocation-teacher-value]');
    if (!list || !value) return;
    list.dataset.allocationSubjectId = subjectId;
    picker.dataset.initialTeacherId = value.value;
    picker.allocationTeacherList = list;
    picker.allocationTeacherSearch = search;
  });

  const preview = document.createElement('aside');
  preview.className = 'pointer-events-none fixed z-[120] hidden w-64 rounded-xl border border-emerald-200/20 bg-[#071f1a] p-3 text-slate-100 shadow-2xl';
  preview.setAttribute('role', 'tooltip');
  preview.setAttribute('aria-hidden', 'true');
  document.body.append(preview);

  const hidePreview = () => preview.classList.add('hidden');
  const showPreview = (option) => {
    const name = option.dataset.teacherName || '';
    if (!name) {
      hidePreview();
      return;
    }
    preview.replaceChildren();
    const photo = option.dataset.teacherPhoto || '';
    if (photo) {
      const image = document.createElement('img');
      image.src = photo;
      image.alt = '';
      image.className = 'h-16 w-16 shrink-0 rounded-full border border-white/10 object-cover';
      image.addEventListener('error', () => image.remove(), { once: true });
      preview.append(image);
    }
    const details = document.createElement('div');
    details.className = 'min-w-0';
    const title = document.createElement('p');
    title.className = 'truncate text-sm font-semibold';
    title.textContent = name;
    const employeeId = document.createElement('p');
    employeeId.className = 'mt-0.5 text-xs text-emerald-200';
    employeeId.textContent = option.dataset.teacherEmployeeId || '';
    details.append(title, employeeId);
    for (const [key, className] of [['teacherDesignation', 'mt-1 text-xs text-slate-300'], ['teacherDepartment', 'mt-0.5 text-xs text-slate-400']]) {
      const text = option.dataset[key] || '';
      if (!text) continue;
      const line = document.createElement('p');
      line.className = className;
      line.textContent = text;
      details.append(line);
    }
    preview.classList.toggle('flex', Boolean(photo));
    preview.classList.toggle('gap-3', Boolean(photo));
    preview.append(details);
    const bounds = option.getBoundingClientRect();
    const width = 256;
    const left = bounds.right + width + 16 < window.innerWidth ? bounds.right + 8 : Math.max(8, bounds.left - width - 8);
    const top = Math.min(Math.max(8, bounds.top), Math.max(8, window.innerHeight - 150));
    preview.style.left = `${left}px`;
    preview.style.top = `${top}px`;
    preview.classList.remove('hidden');
  };

  const getPicker = (subjectId) => pickers.find((picker) => picker.dataset.allocationTeacherPicker === String(subjectId));
  const positionPicker = (picker) => {
    const list = picker?.allocationTeacherList;
    const toggle = picker?.querySelector('[data-allocation-teacher-toggle]');
    if (!list || list.hidden || !toggle) return;

    const bounds = toggle.getBoundingClientRect();
    const viewportPadding = 8;
    const availableBelow = Math.max(0, window.innerHeight - bounds.bottom - viewportPadding * 2);
    const availableAbove = Math.max(0, bounds.top - viewportPadding * 2);
    const placeAbove = availableBelow < 180 && availableAbove > availableBelow;
    const availableSpace = placeAbove ? availableAbove : availableBelow;
    const maxHeight = Math.max(96, Math.min(288, availableSpace));
    const width = Math.min(384, window.innerWidth - viewportPadding * 2);

    list.style.position = 'fixed';
    list.style.left = `${Math.min(Math.max(viewportPadding, bounds.right - width), window.innerWidth - width - viewportPadding)}px`;
    list.style.top = placeAbove
      ? `${Math.max(viewportPadding, bounds.top - maxHeight - 4)}px`
      : `${Math.min(bounds.bottom + 4, window.innerHeight - maxHeight - viewportPadding)}px`;
    list.style.width = `${width}px`;
    list.style.maxHeight = `${maxHeight}px`;
    const optionsList = list.querySelector('[data-allocation-teacher-options]');
    if (optionsList) optionsList.style.maxHeight = `${Math.max(48, maxHeight - 56)}px`;
  };

  const closePicker = (picker, restoreFocus = false) => {
    if (!picker) return;
    const list = picker.allocationTeacherList;
    const toggle = picker.querySelector('[data-allocation-teacher-toggle]');
    if (list) {
      list.hidden = true;
      if (list.parentElement !== picker) picker.append(list);
      for (const key of ['position', 'left', 'top', 'width', 'maxHeight']) list.style[key] = '';
      const optionsList = list.querySelector('[data-allocation-teacher-options]');
      if (optionsList) optionsList.style.maxHeight = '';
    }
    if (picker.allocationTeacherSearch) picker.allocationTeacherSearch.value = '';
    picker?.querySelectorAll('[data-allocation-teacher-option]').forEach((option) => { option.hidden = false; });
    const empty = picker?.querySelector('[data-allocation-teacher-empty]');
    if (empty) empty.hidden = true;
    toggle?.setAttribute('aria-expanded', 'false');
    picker.querySelectorAll('[data-allocation-teacher-option]').forEach((option) => { option.tabIndex = -1; });
    hidePreview();
    if (restoreFocus) toggle?.focus();
  };

  const openPicker = (picker) => {
    const list = picker.allocationTeacherList;
    const toggle = picker.querySelector('[data-allocation-teacher-toggle]');
    const value = picker.querySelector('[data-allocation-teacher-value]');
    if (!list || !toggle || !value) return;
    for (const other of pickers) if (other !== picker) closePicker(other);
    document.body.append(list);
    list.hidden = false;
    positionPicker(picker);
    toggle.setAttribute('aria-expanded', 'true');
    const options = [...list.querySelectorAll('[data-allocation-teacher-option]')];
    options.forEach((option) => { option.tabIndex = -1; });
    picker.allocationTeacherSearch?.focus();
  };

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const option = target.closest('[data-allocation-teacher-option]');
    if (option) {
      const subjectId = option.closest('[data-allocation-teacher-list]')?.dataset.allocationSubjectId;
      const picker = getPicker(subjectId);
      if (!picker) return;
      const value = picker.querySelector('[data-allocation-teacher-value]');
      const label = picker.querySelector('[data-allocation-teacher-label]');
      const pending = picker.querySelector('[data-allocation-teacher-pending]');
      value.value = option.dataset.teacherValue || '0';
      label.textContent = option.dataset.teacherLabel || 'Unassigned';
      picker.querySelectorAll('[data-allocation-teacher-option]').forEach((item) => {
        const isSelected = item === option;
        item.setAttribute('aria-selected', String(isSelected));
        const check = item.querySelector('[data-teacher-option-check]');
        if (check) check.hidden = !isSelected;
      });
      if (pending) pending.hidden = value.value === picker.dataset.initialTeacherId;
      closePicker(picker, true);
      return;
    }

    const toggle = target.closest('[data-allocation-teacher-toggle]');
    if (toggle) {
      const picker = toggle.closest('[data-allocation-teacher-picker]');
      const isOpen = toggle.getAttribute('aria-expanded') === 'true';
      if (isOpen) closePicker(picker);
      else openPicker(picker);
      return;
    }

    for (const picker of pickers) {
      if (picker.contains(target) || picker.allocationTeacherList?.contains(target)) continue;
      closePicker(picker);
    }
  });

  document.addEventListener('input', (event) => {
    const search = event.target instanceof HTMLInputElement ? event.target.closest('[data-allocation-teacher-search]') : null;
    if (!search) return;
    const list = search.closest('[data-allocation-teacher-list]');
    const query = search.value.trim().toLocaleLowerCase();
    let matches = 0;
    list?.querySelectorAll('[data-allocation-teacher-option]').forEach((option) => {
      const haystack = `${option.dataset.teacherName || ''} ${option.dataset.teacherEmployeeId || ''} ${option.dataset.teacherLabel || ''}`.toLocaleLowerCase();
      option.hidden = !haystack.includes(query);
      if (!option.hidden) matches += 1;
      option.tabIndex = -1;
    });
    const empty = list?.querySelector('[data-allocation-teacher-empty]');
    if (empty) empty.hidden = matches > 0;
  });

  document.addEventListener('keydown', (event) => {
    const search = event.target instanceof Element ? event.target.closest('[data-allocation-teacher-search]') : null;
    if (search && (event.key === 'ArrowDown' || event.key === 'Enter')) {
      const list = search.closest('[data-allocation-teacher-list]');
      const first = [...(list?.querySelectorAll('[data-allocation-teacher-option]') || [])].find((option) => !option.hidden);
      if (first) {
        event.preventDefault();
        first.tabIndex = 0;
        first.focus();
      }
      return;
    }
    if (search && event.key === 'Escape') {
      event.preventDefault();
      closePicker(getPicker(search.closest('[data-allocation-teacher-list]')?.dataset.allocationSubjectId), true);
      return;
    }
    const option = event.target instanceof Element ? event.target.closest('[data-allocation-teacher-option]') : null;
    if (!option) return;
    const list = option.closest('[data-allocation-teacher-list]');
    const options = [...(list?.querySelectorAll('[data-allocation-teacher-option]') || [])].filter((item) => !item.hidden);
    const index = options.indexOf(option);
    let next = null;
    if (event.key === 'ArrowDown') next = (index + 1) % options.length;
    if (event.key === 'ArrowUp') next = (index - 1 + options.length) % options.length;
    if (event.key === 'Home') next = 0;
    if (event.key === 'End') next = options.length - 1;
    if (next !== null && options.length) {
      event.preventDefault();
      options.forEach((item, itemIndex) => { item.tabIndex = itemIndex === next ? 0 : -1; });
      options[next].focus();
    } else if (event.key === 'Escape') {
      event.preventDefault();
      closePicker(getPicker(list?.dataset.allocationSubjectId), true);
    }
  });

  document.addEventListener('pointerover', (event) => {
    const option = event.target instanceof Element ? event.target.closest('[data-allocation-teacher-option]') : null;
    if (!option || (event.relatedTarget instanceof Node && option.contains(event.relatedTarget))) return;
    showPreview(option);
  });
  document.addEventListener('focusin', (event) => {
    const option = event.target instanceof Element ? event.target.closest('[data-allocation-teacher-option]') : null;
    if (option) showPreview(option);
  });
  document.addEventListener('pointerout', (event) => {
    const option = event.target instanceof Element ? event.target.closest('[data-allocation-teacher-option]') : null;
    if (!option || (event.relatedTarget instanceof Node && option.contains(event.relatedTarget))) return;
    hidePreview();
  });
  window.addEventListener('resize', () => pickers.forEach((picker) => closePicker(picker)));
  document.addEventListener('scroll', () => {
    pickers.forEach((picker) => positionPicker(picker));
  }, true);
})();
