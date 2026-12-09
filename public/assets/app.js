(() => {
  'use strict';

  let activeRequest = null;
  let requestNumber = 0;
  const confirmedForms = new WeakSet();

  function addMissingSerialColumns(root = document) {
    root.querySelectorAll('table').forEach((table) => {
      const head = table.tHead;
      const body = table.tBodies[0];
      if (!head || head.rows.length !== 1 || !body) return;

      const header = head.rows[0];
      if ([...header.cells].some((cell) => /^(sl\.?|s\.?l\.?|serial(?:\s+no\.?)?|no\.?|#)$/i.test(cell.textContent.trim()))) return;
      if ([...header.cells].some((cell) => cell.colSpan !== 1 || cell.rowSpan !== 1)) return;

      const rows = [...body.rows].filter((row) => [...row.cells].length > 0 && ![...row.cells].some((cell) => cell.colSpan !== 1 || cell.rowSpan !== 1));
      if (rows.length === 0) return;
      const width = rows[0].cells.length;
      if (rows.some((row) => row.cells.length !== width || [...row.cells].some((cell) => cell.tagName !== 'TD'))) return;

      const heading = document.createElement('th');
      heading.className = header.cells[0]?.className || 'px-5 py-3 font-medium';
      heading.scope = 'col';
      heading.textContent = 'Sl.';
      header.insertBefore(heading, header.firstElementChild);

      rows.forEach((row, index) => {
        const cell = document.createElement('td');
        cell.className = row.cells[0]?.className || 'px-5 py-2 text-slate-300';
        cell.textContent = String(index + 1);
        cell.setAttribute('aria-label', `Serial number ${index + 1}`);
        row.insertBefore(cell, row.firstElementChild);
      });
    });
  }

  addMissingSerialColumns();

  function initializeDatePickers(root = document) {
    if (typeof window.flatpickr !== 'function') return;
    root.querySelectorAll('input[type="date"],input[type="month"]').forEach((input) => {
      if (input.dataset.noFlatpickr !== undefined || input.dataset.flatpickrReady === 'true') return;
      const isMonth = input.type === 'month';
      if (isMonth && typeof window.monthSelectPlugin !== 'function') return;
      input.dataset.flatpickrReady = 'true';
      const picker = window.flatpickr(input, {
        dateFormat: isMonth ? 'Y-m' : 'Y-m-d',
        altInput: true,
        altFormat: isMonth ? 'F Y' : 'd-F-Y',
        altInputClass: `${input.className} flatpickr-alt-input`,
        allowInput: true,
        disableMobile: true,
        monthSelectorType: 'dropdown',
        minDate: input.min || undefined,
        maxDate: input.max || undefined,
        ...(isMonth ? { plugins: [new window.monthSelectPlugin({ shorthand: false, dateFormat: 'Y-m', altFormat: 'F Y', theme: 'light' })] } : {}),
      });
      if (picker.altInput) {
        picker.altInput.placeholder = isMonth ? 'Month Year' : 'DD-Month-YYYY';
        picker.altInput.setAttribute('aria-label', input.labels?.[0]?.textContent?.replace('*', '').trim() || input.name || (isMonth ? 'Month' : 'Date'));
      }
    });
  }

  initializeDatePickers();

  function initializeMediaLibraryPickers(root = document) {
    if (document.body?.dataset.mediaLibraryPicker !== 'true') return;
    const pickerUrl = document.body.dataset.mediaLibraryPickerUrl;
    if (!pickerUrl) return;

    let dialog = document.getElementById('media-library-picker-dialog');
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.id = 'media-library-picker-dialog';
      dialog.className = 'w-[min(58rem,calc(100vw-2rem))] max-h-[min(80vh,52rem)] overflow-hidden rounded-2xl border border-emerald-200/15 bg-[#082b23] p-0 text-slate-100 shadow-2xl backdrop:bg-slate-950/70';
      dialog.innerHTML = '<div class="flex items-start justify-between gap-4 border-b border-white/10 px-5 py-4"><div><h2 class="text-lg font-semibold text-white">Choose from Media Library</h2><p class="mt-1 text-sm text-slate-400">Select a file already stored on the server.</p></div><button type="button" data-media-picker-close aria-label="Close" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-white/10 text-slate-300 hover:bg-white/5">×</button></div><div class="grid gap-3 border-b border-white/10 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_12rem]"><input type="search" data-media-picker-search placeholder="Search file name or folder" class="w-full rounded-lg border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white placeholder:text-slate-500"><select data-media-picker-type class="w-full rounded-lg border border-white/10 bg-[#062f2d] px-3 py-2.5 text-sm text-white"><option value="all">All compatible files</option><option value="images">Images</option><option value="documents">Documents</option><option value="videos">Videos</option><option value="other">Other files</option></select></div><div data-media-picker-status class="px-5 py-3 text-sm text-slate-400" role="status">Loading files…</div><div data-media-picker-grid class="grid max-h-[55vh] grid-cols-2 gap-3 overflow-y-auto px-5 pb-5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"></div><div class="flex justify-end border-t border-white/10 bg-black/10 px-5 py-3"><button type="button" data-media-picker-close class="rounded-lg border border-white/15 px-4 py-2 text-sm text-slate-300 hover:bg-white/5">Close</button></div>';
      document.body.append(dialog);
      dialog.querySelectorAll('[data-media-picker-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
      dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    }

    const accepts = (input, file) => {
      const accepted = (input.accept || '').split(',').map((part) => part.trim().toLowerCase()).filter(Boolean);
      if (accepted.length === 0) return true;
      const extension = `.${(file.extension || '').toLowerCase()}`;
      return accepted.some((rule) => rule === extension || (rule.endsWith('/*') && file.mime.startsWith(rule.slice(0, -1))) || rule === file.mime.toLowerCase());
    };

    let targetInput = null;
    let files = [];
    const search = dialog.querySelector('[data-media-picker-search]');
    const type = dialog.querySelector('[data-media-picker-type]');
    const status = dialog.querySelector('[data-media-picker-status]');
    const grid = dialog.querySelector('[data-media-picker-grid]');
    const render = () => {
      const query = search.value.trim().toLowerCase();
      const mode = type.value;
      const shown = files.filter((file) => {
        if (!accepts(targetInput, file)) return false;
        const image = file.mime.startsWith('image/');
        const video = file.mime.startsWith('video/');
        const documentFile = ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt'].includes(file.extension);
        if (mode === 'images' && !image) return false;
        if (mode === 'videos' && !video) return false;
        if (mode === 'documents' && !documentFile) return false;
        if (mode === 'other' && (image || video || documentFile)) return false;
        return !query || `${file.name} ${file.path} ${file.folder}`.toLowerCase().includes(query);
      });
      grid.replaceChildren();
      status.textContent = shown.length ? `${shown.length} file${shown.length === 1 ? '' : 's'} available` : 'No compatible files found.';
      shown.forEach((file) => {
        const choose = document.createElement('button');
        choose.type = 'button';
        choose.className = 'group min-w-0 overflow-hidden rounded-xl border border-white/10 bg-white/[.03] text-left transition hover:border-emerald-300/40 hover:bg-emerald-300/[.06] focus:outline-none focus:ring-2 focus:ring-emerald-300/50';
        const preview = document.createElement('div');
        preview.className = 'grid h-28 place-items-center overflow-hidden bg-black/20';
        if (file.mime.startsWith('image/')) {
          const image = document.createElement('img');
          image.src = file.url;
          image.alt = '';
          image.loading = 'lazy';
          image.className = 'h-full w-full object-contain p-2';
          preview.append(image);
        } else {
          const badge = document.createElement('span');
          badge.className = 'rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-xs font-bold uppercase tracking-wider text-emerald-100';
          badge.textContent = file.extension || 'FILE';
          preview.append(badge);
        }
        const details = document.createElement('span');
        details.className = 'block min-w-0 p-2.5';
        const name = document.createElement('span');
        name.className = 'block truncate text-xs font-medium text-slate-100';
        name.textContent = file.name;
        const folder = document.createElement('span');
        folder.className = 'mt-1 block truncate text-[11px] text-slate-500';
        folder.textContent = file.folder;
        details.append(name, folder);
        choose.append(preview, details);
        choose.addEventListener('click', async () => {
          choose.disabled = true;
          status.textContent = 'Loading selected file…';
          try {
            const response = await fetch(file.url, { credentials: 'same-origin' });
            if (!response.ok) throw new Error(response.status === 403 ? 'You do not have access to this file.' : 'Could not load this file from the server.');
            const blob = await response.blob();
            const selected = new File([blob], file.name, { type: blob.type || file.mime, lastModified: file.modified ? file.modified * 1000 : Date.now() });
            const transfer = new DataTransfer();
            transfer.items.add(selected);
            targetInput.files = transfer.files;
            targetInput.dispatchEvent(new Event('change', { bubbles: true }));
            dialog.close();
          } catch (error) {
            showToast(error.message || 'Could not select this file.');
            choose.disabled = false;
            status.textContent = 'Choose another file or check file access.';
          }
        });
        grid.append(choose);
      });
    };
    search.oninput = render;
    type.onchange = render;

    root.querySelectorAll('input[type="file"]:not([data-no-media-picker])').forEach((input) => {
      if (input.dataset.mediaPickerReady === 'true' || /\.csv|text\/csv/i.test(input.accept || '')) return;
      input.dataset.mediaPickerReady = 'true';
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'media-library-trigger inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg border border-emerald-300/25 bg-emerald-400/10 px-3 py-2 text-xs font-medium text-emerald-100 transition hover:border-emerald-200/50 hover:bg-emerald-400/15';
      button.title = 'Choose an existing server file from the Media Library';
      button.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/></svg><span>Media Library</span>';
      button.addEventListener('click', async (event) => {
        event.preventDefault();
        event.stopPropagation();
        targetInput = input;
        files = [];
        grid.replaceChildren();
        status.textContent = 'Loading files…';
        type.value = 'all';
        search.value = '';
        dialog.showModal();
        try {
          const response = await fetch(pickerUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
          if (!response.ok) throw new Error('Could not load the Media Library.');
          const result = await response.json();
          files = Array.isArray(result.files) ? result.files : [];
          render();
        } catch (error) {
          status.textContent = error.message || 'Could not load the Media Library.';
        }
      });
      const parent = input.parentElement;
      const parentIsFlex = parent && getComputedStyle(parent).display.includes('flex');
      input.classList.remove('w-full');
      input.classList.add('min-w-0', 'flex-1');
      input.style.flex = '1 1 11rem';
      input.style.maxWidth = '100%';
      if (input.dataset.imagePreview && parentIsFlex) {
        button.classList.add('image-media-library-trigger');
        parent.insertAdjacentElement('afterend', button);
        return;
      }
      const wrapper = document.createElement('div');
      wrapper.className = 'flex min-w-0 flex-wrap items-center gap-2';
      wrapper.style.flex = parentIsFlex ? '1 1 14rem' : 'none';
      wrapper.style.width = parentIsFlex ? 'auto' : '100%';
      input.parentNode.insertBefore(wrapper, input);
      wrapper.append(input, button);
    });
  }

  initializeMediaLibraryPickers();

  function setRequiredSelectMessage(field) {
    if (!(field instanceof HTMLSelectElement) || !field.required || !field.validity.valueMissing) return;
    const label = field.labels?.[0];
    const text = label?.querySelector('span')?.textContent || label?.textContent || field.name;
    const name = text.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
    field.setCustomValidity(`Please select an option for ${name}.`);
  }

  document.addEventListener('invalid', event => setRequiredSelectMessage(event.target), true);
  document.addEventListener('change', event => {
    if (event.target instanceof HTMLSelectElement) event.target.setCustomValidity('');
  });

  document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) return;
    const removeImage = event.target.closest('[data-remove-setting-image]');
    if (removeImage) {
      event.preventDefault();
      const form = removeImage.closest('form');
      const checkbox = form?.querySelector('[data-remove-setting-value]');
      if (!form || !(checkbox instanceof HTMLInputElement)) return;
      checkbox.checked = true;
      form.requestSubmit();
      return;
    }
    const button = event.target.closest('[data-restore-display-color]');
    if (!button) return;
    const form = button.closest('form');
    const setting = button.dataset.colorSetting;
    if (!form || !setting) return;
    event.preventDefault();
    const formData = new FormData(form);
    formData.set('color_setting', setting);
    loadPage(new URL(button.dataset.restoreUrl || '/settings/display/restore-color', window.location.href).href, {
      method: 'POST',
      body: formData,
      scroll: false,
    });
  });

  document.querySelectorAll('#app-toast[data-autodismiss-ms]').forEach((toast) => {
        window.setTimeout(() => toast.remove(), Number(toast.dataset.autodismissMs) || 7000);
  });

  const mediaBulkForm = document.getElementById('media-bulk-delete');
  const mediaSelectAll = document.getElementById('media-select-all');
  const mediaDeleteSelected = document.getElementById('media-delete-selected');
  const mediaFileCheckboxes = [...document.querySelectorAll('[data-media-file-checkbox]')];
  const syncMediaSelection = () => {
    const selectedCount = mediaFileCheckboxes.filter((checkbox) => checkbox.checked).length;
    if (mediaDeleteSelected) mediaDeleteSelected.disabled = selectedCount === 0;
    if (mediaSelectAll) {
      mediaSelectAll.checked = mediaFileCheckboxes.length > 0 && selectedCount === mediaFileCheckboxes.length;
      mediaSelectAll.indeterminate = selectedCount > 0 && selectedCount < mediaFileCheckboxes.length;
    }
  };
  mediaSelectAll?.addEventListener('change', () => {
    mediaFileCheckboxes.forEach((checkbox) => { checkbox.checked = mediaSelectAll.checked; });
    syncMediaSelection();
  });
  mediaFileCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', syncMediaSelection));
  mediaBulkForm?.addEventListener('submit', (event) => {
    const selectedCount = mediaFileCheckboxes.filter((checkbox) => checkbox.checked).length;
    if (selectedCount === 0) {
      event.preventDefault();
      showToast('Select at least one unused file to delete.');
      return;
    }
    mediaBulkForm.dataset.confirm = `Permanently delete ${selectedCount} selected file${selectedCount === 1 ? '' : 's'} from the server? This cannot be undone.`;
  });
  syncMediaSelection();

  const progressStyle = document.createElement('style');
  progressStyle.textContent = 'body[data-ajax-loading="true"]::before{content:"";position:fixed;z-index:9999;inset:0 100% auto 0;height:2px;background:#22c55e;animation:ajax-progress 1.1s ease-in-out infinite}@keyframes ajax-progress{0%{inset-inline-end:100%}55%{inset-inline-end:18%}100%{inset-inline-end:0}}';
  document.head.append(progressStyle);

  function showToast(message) {
    document.getElementById('app-toast')?.remove();
    const toast = document.createElement('div');
    toast.id = 'app-toast';
    toast.dataset.autodismissMs = '7000';
    toast.className = 'toast-enter toast-auto-dismiss fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-3 rounded-xl border border-red-400/30 bg-red-950 px-4 py-3 text-red-100 shadow-2xl';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    const icon = document.createElement('span');
    icon.className = 'grid h-7 w-7 shrink-0 place-items-center rounded-full bg-red-400/15 text-red-300';
    icon.textContent = '!';
    const text = document.createElement('span');
    text.className = 'text-sm';
    text.textContent = message;
    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.className = 'ml-2 text-white hover:text-white';
    dismiss.setAttribute('aria-label', 'Dismiss');
    dismiss.textContent = '×';
    dismiss.addEventListener('click', () => toast.remove());
    toast.append(icon, text, dismiss);
    document.body.append(toast);
    window.setTimeout(() => toast.remove(), 7000);
  }

  function confirmInToast(message, onConfirm, options = {}) {
    document.getElementById('app-toast')?.remove();
    const toast = document.createElement('div');
    toast.id = 'app-toast';
    toast.className = 'app-confirmation-toast fixed z-50 w-full overflow-hidden rounded-2xl border border-emerald-200/15 bg-[#071f1a] text-slate-100 shadow-[0_24px_80px_rgba(0,0,0,.48)] ring-1 ring-black/20';
    toast.setAttribute('role', 'alertdialog');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-modal', 'true');
    toast.style.animation = 'confirm-toast-in .18s ease-out both';
    const content = document.createElement('div');
    content.className = 'flex items-start gap-3.5 px-5 py-4';
    const icon = document.createElement('span');
    icon.className = 'grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-amber-300/20 bg-amber-300/10 text-amber-200';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z"/></svg>';
    const copy = document.createElement('div');
    copy.className = 'min-w-0 flex-1 pt-0.5';
    const heading = document.createElement('div');
    heading.className = 'text-sm font-semibold tracking-wide text-white';
    heading.textContent = 'Confirm action';
    const text = document.createElement('span');
    text.className = 'mt-1 block text-sm leading-6 text-slate-300';
    text.textContent = message;
    let reasonInput = null;
    if (options.reasonLabel) {
      const prompt = document.createElement('label');
      prompt.className = 'border-t border-white/10 px-5 py-3 text-sm font-medium text-slate-200';
      prompt.textContent = options.reasonLabel;
      reasonInput = document.createElement('textarea');
      reasonInput.name = 'confirmation_reason';
      reasonInput.rows = 2;
      reasonInput.maxLength = options.reasonMaxLength || 500;
      reasonInput.required = true;
      reasonInput.placeholder = 'Enter a reason';
      reasonInput.className = 'mt-2 w-full resize-y rounded-lg border border-white/15 bg-black/20 px-3 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-emerald-300 focus:outline-none';
      prompt.append(reasonInput);
    }
    const actions = document.createElement('div');
    actions.className = 'flex items-center justify-end gap-2.5 border-t border-white/10 bg-white/[.025] px-5 py-3';
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'rounded-lg border border-white/15 bg-white/[.03] px-4 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/[.08] hover:text-white';
    cancel.textContent = 'Cancel';
    const confirm = document.createElement('button');
    confirm.type = 'button';
    confirm.className = 'rounded-lg border border-rose-400/25 bg-rose-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-400 disabled:cursor-not-allowed disabled:opacity-45';
    confirm.textContent = 'Confirm';
    if (reasonInput) confirm.disabled = true;
    reasonInput?.addEventListener('input', () => {
      confirm.disabled = reasonInput.value.trim().length === 0;
    });
    const dismiss = () => toast.remove();
    cancel.addEventListener('click', dismiss);
    confirm.addEventListener('click', () => {
      const reason = reasonInput?.value.trim() || '';
      if (reasonInput && !reason) {
        reasonInput.focus();
        return;
      }
      dismiss();
      onConfirm(reason);
    });
    toast.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') dismiss();
    });
    actions.append(cancel, confirm);
    copy.append(heading, text);
    content.append(icon, copy);
    toast.append(content);
    if (reasonInput) toast.append(reasonInput.parentElement);
    toast.append(actions);
    document.body.append(toast);
    (reasonInput || confirm).focus();
    window.setTimeout(dismiss, 15000);
  }

  function filterMenu(searchInput) {
    const sidebar = searchInput.closest('#sidebar');
    if (!sidebar) return;
    const query = searchInput.value.trim().toLocaleLowerCase();
    const groups = [...sidebar.querySelectorAll('.nav-group')];
    const clearButton = sidebar.querySelector('#nav-search-clear');
    const emptyMessage = sidebar.querySelector('#nav-search-empty');
    let hasResults = false;

    function filterList(list, revealAll = false) {
      let listHasMatch = false;
      for (const item of list.children) {
        if (!(item instanceof HTMLLIElement)) continue;
        const label = [...item.children].find((child) => child.matches('a, [aria-disabled="true"]'));
        const labelMatches = !query || revealAll || (label?.textContent || '').toLocaleLowerCase().includes(query);
        const nestedList = [...item.children].find((child) => child instanceof HTMLUListElement);
        const childMatches = nestedList ? filterList(nestedList, labelMatches && Boolean(query)) : false;
        const visible = !query || labelMatches || childMatches;
        item.hidden = !visible;
        listHasMatch = listHasMatch || visible;
      }
      return listHasMatch;
    }

    for (const group of groups) {
      const groupLabel = group.querySelector(':scope > summary')?.textContent || '';
      const groupMatches = Boolean(query) && groupLabel.toLocaleLowerCase().includes(query);
      const list = [...group.children].find((child) => child instanceof HTMLUListElement);
      const itemMatches = list ? filterList(list, groupMatches) : false;
      const visible = !query || groupMatches || itemMatches;
      group.hidden = !visible;
      group.open = query ? visible : group.dataset.initialOpen === 'true';
      hasResults = hasResults || visible;
    }

    if (clearButton) clearButton.classList.toggle('hidden', query.length === 0);
    if (emptyMessage) emptyMessage.classList.toggle('hidden', !query || hasResults);
  }

  function revealStudentActions(menu, reveal) {
    const controls = menu.querySelector('.student-actions-controls');
    if (!controls) return;
    // A closed <details> hides its contents at the browser level, so changing
    // the controls' display alone cannot reveal the actions on hover.
    if (reveal) {
      menu.open = true;
      return;
    }

    if (!menu.contains(document.activeElement)) {
      menu.open = false;
    }
  }

  function runInsertedScripts(root) {
    root.querySelectorAll('script').forEach((oldScript) => {
      const script = document.createElement('script');
      for (const attribute of oldScript.attributes) script.setAttribute(attribute.name, attribute.value);
      script.textContent = oldScript.textContent;
      oldScript.replaceWith(script);
    });
  }

  function updateDocument(html) {
    const nextDocument = new DOMParser().parseFromString(html, 'text/html');
    if (!nextDocument.body || !nextDocument.title) throw new Error('The page response was incomplete.');

    document.title = nextDocument.title;
    document.documentElement.lang = nextDocument.documentElement.lang || 'en';
    for (const attribute of [...document.body.attributes]) {
      if (!nextDocument.body.hasAttribute(attribute.name)) document.body.removeAttribute(attribute.name);
    }
    for (const attribute of [...nextDocument.body.attributes]) {
      document.body.setAttribute(attribute.name, attribute.value);
    }
    document.body.replaceChildren(...[...nextDocument.body.childNodes].map((node) => document.importNode(node, true)));
    runInsertedScripts(document.body);
    addMissingSerialColumns();
    initializeDatePickers(document.body);
    initializeMediaLibraryPickers(document.body);
  }

  async function loadPage(url, { method = 'GET', body = undefined, push = true, scroll = true } = {}) {
    const target = new URL(url, window.location.href);
    if (target.origin !== window.location.origin) {
      window.location.assign(target.href);
      return;
    }

    activeRequest?.abort();
    activeRequest = new AbortController();
    const thisRequest = ++requestNumber;
    const sidebarScrollTop = document.querySelector('.sidebar-scroll')?.scrollTop ?? 0;
    document.body.dataset.ajaxLoading = 'true';

    try {
      const response = await fetch(target.href, {
        method,
        body,
        credentials: 'same-origin',
        redirect: 'follow',
        signal: activeRequest.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      });
      if (thisRequest !== requestNumber) return;

      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('text/html')) {
        window.location.assign(response.url || target.href);
        return;
      }

      const html = await response.text();
      if (thisRequest !== requestNumber) return;
      const finalUrl = new URL(response.url || target.href, window.location.href);
      updateDocument(html);
      requestAnimationFrame(() => {
        const sidebar = document.querySelector('.sidebar-scroll');
        if (sidebar) sidebar.scrollTop = sidebarScrollTop;
      });
      if (push) {
        window.history.replaceState({ ...(window.history.state || {}), scrollY: window.scrollY }, '', window.location.href);
        window.history.pushState({ scrollY: 0 }, '', finalUrl.href);
      }
      if (scroll) window.scrollTo(0, 0);
    } catch (error) {
      if (error.name !== 'AbortError') {
        showToast('Could not complete the request. Check your connection and try again.');
        document.dispatchEvent(new CustomEvent('app:ajax-error', { detail: { error, url: target.href, method } }));
      }
    } finally {
      if (thisRequest === requestNumber) {
        delete document.body.dataset.ajaxLoading;
        activeRequest = null;
      }
    }
  }

  document.addEventListener('click', (event) => {
    const clearSearch = event.target.closest('#nav-search-clear');
    if (clearSearch) {
      const searchInput = clearSearch.closest('#sidebar')?.querySelector('#nav-search');
      if (searchInput) {
        searchInput.value = '';
        filterMenu(searchInput);
        searchInput.focus();
      }
      return;
    }
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const anchor = event.target.closest('a[href]');
    if (!anchor || anchor.hasAttribute('download') || anchor.target && anchor.target !== '_self' || anchor.dataset.noAjax !== undefined || anchor.relList.contains('external')) return;
    const target = new URL(anchor.href, window.location.href);
    if (!['http:', 'https:'].includes(target.protocol) || target.origin !== window.location.origin) return;
    if (target.pathname === window.location.pathname && target.search === window.location.search && target.hash) return;
    event.preventDefault();
    loadPage(target.href);
  });

  document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.id === 'nav-search') {
      filterMenu(event.target);
    }
  });

  document.addEventListener('pointerover', (event) => {
    if (!(event.target instanceof Element)) return;
    const menu = event.target.closest('.student-actions');
    if (!menu || (event.relatedTarget instanceof Node && menu.contains(event.relatedTarget))) return;
    revealStudentActions(menu, true);
  });

  document.addEventListener('pointerout', (event) => {
    if (!(event.target instanceof Element)) return;
    const menu = event.target.closest('.student-actions');
    if (!menu || (event.relatedTarget instanceof Node && menu.contains(event.relatedTarget))) return;
    revealStudentActions(menu, false);
  });

  document.addEventListener('focusin', (event) => {
    if (event.target instanceof Element) {
      const menu = event.target.closest('.student-actions');
      if (menu) revealStudentActions(menu, true);
    }
  });

  document.addEventListener('focusout', (event) => {
    if (!(event.target instanceof Element)) return;
    const menu = event.target.closest('.student-actions');
    if (!menu || (event.relatedTarget instanceof Node && menu.contains(event.relatedTarget))) return;
    revealStudentActions(menu, false);
  });

  document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const submitter = event.submitter;
    if (form.dataset.confirm && !confirmedForms.has(form)) {
      event.preventDefault();
      confirmInToast(form.dataset.confirm, (reason) => {
        const reasonFieldName = form.dataset.confirmReason;
        if (reasonFieldName) {
          const reasonField = [...form.elements].find((element) => element.name === reasonFieldName);
          if (reasonField) reasonField.value = reason;
        }
        confirmedForms.add(form);
        if (submitter && submitter.isConnected) form.requestSubmit(submitter);
        else form.requestSubmit();
      }, form.dataset.confirmReasonLabel ? {
        reasonLabel: form.dataset.confirmReasonLabel,
        reasonMaxLength: Number(form.dataset.confirmReasonMaxlength || 500),
      } : {});
      return;
    }
    confirmedForms.delete(form);
    if (form.dataset.noAjax !== undefined) return;
    const action = submitter?.formAction || form.action || window.location.href;
    const method = (submitter?.formMethod || form.method || 'GET').toUpperCase();
    const target = new URL(action, window.location.href);
    if (target.origin !== window.location.origin || !['GET', 'POST'].includes(method)) return;
    if ((submitter?.formTarget || form.target) && (submitter?.formTarget || form.target) !== '_self') return;

    event.preventDefault();
    const formData = submitter ? new FormData(form, submitter) : new FormData(form);
    if (method === 'GET') {
      target.search = '';
      for (const [key, value] of formData.entries()) {
        if (typeof value === 'string') target.searchParams.append(key, value);
      }
      loadPage(target.href);
      return;
    }
    loadPage(target.href, { method, body: formData, scroll: false });
  });

  window.addEventListener('popstate', (event) => {
    loadPage(window.location.href, { push: false, scroll: false }).then(() => {
      window.scrollTo(0, Number(event.state?.scrollY || 0));
    });
  });
})();
