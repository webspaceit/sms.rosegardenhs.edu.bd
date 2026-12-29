(() => {
  'use strict';

  let activeRequest = null;
  let requestNumber = 0;
  const confirmedForms = new WeakSet();

  document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-dismissable-menu][open]').forEach((menu) => {
      if (!menu.contains(event.target)) menu.open = false;
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('details[data-dismissable-menu][open]').forEach((menu) => {
      const hadFocus = menu.contains(document.activeElement);
      menu.open = false;
      if (hadFocus) menu.querySelector('summary')?.focus();
    });
  });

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
      dialog.innerHTML = '<div class="flex items-start justify-between gap-4 border-b border-white/10 px-5 py-4"><div><h2 class="text-lg font-semibold text-white">Choose a file</h2><p class="mt-1 text-sm text-slate-400">Upload a new file or select one already stored on the server.</p></div><button type="button" data-media-picker-close aria-label="Close" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-white/10 text-slate-300 hover:bg-white/5">×</button></div><div class="flex gap-2 border-b border-white/10 px-5 pt-3" role="tablist" aria-label="Choose file source"><button type="button" data-media-picker-tab="library" role="tab" aria-selected="true" class="rounded-t-lg border border-white/10 border-b-0 bg-emerald-400/10 px-4 py-2 text-sm font-medium text-emerald-100">Media Library</button><button type="button" data-media-picker-tab="upload" role="tab" aria-selected="false" class="rounded-t-lg border border-transparent px-4 py-2 text-sm font-medium text-slate-400 hover:bg-white/5 hover:text-white">Upload Files</button></div><section data-media-picker-panel="library" role="tabpanel"><div class="grid gap-3 border-b border-white/10 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_12rem]"><input type="search" data-media-picker-search placeholder="Search file name or folder" class="w-full rounded-lg border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white placeholder:text-slate-500"><select data-media-picker-type class="w-full rounded-lg border border-white/10 bg-[#062f2d] px-3 py-2.5 text-sm text-white"><option value="all">All compatible files</option><option value="images">Images</option><option value="documents">Documents</option><option value="videos">Videos</option><option value="other">Other files</option></select></div><div data-media-picker-status class="px-5 py-3 text-sm text-slate-400" role="status">Loading files…</div><div data-media-picker-bulkbar hidden class="flex items-center justify-between gap-3 border-b border-white/10 bg-black/10 px-5 py-2.5"><span data-media-picker-bulk-count class="text-sm text-slate-300">0 images selected</span><button type="button" data-media-picker-delete-images disabled class="rounded-lg border border-rose-300/25 bg-rose-500/10 px-3 py-2 text-xs font-semibold text-rose-100 transition hover:bg-rose-500/20 disabled:cursor-not-allowed disabled:opacity-40">Delete selected images</button></div><div class="grid gap-4 px-5 pb-5 lg:grid-cols-[minmax(0,1fr)_15rem]"><div data-media-picker-grid class="grid max-h-[55vh] grid-cols-4 gap-2 overflow-y-auto sm:grid-cols-6 lg:grid-cols-8"></div><aside data-media-picker-selection class="hidden rounded-xl border border-white/10 bg-black/10 p-3"><div data-media-picker-preview class="mb-3 grid h-36 place-items-center overflow-hidden rounded-lg bg-black/20 text-sm text-slate-500">Select a file</div><div data-media-picker-file-name class="break-words text-sm font-medium text-white"></div><div data-media-picker-file-info class="mt-1 text-xs text-slate-400"></div><button type="button" data-media-picker-use disabled class="mt-4 w-full rounded-lg border border-emerald-200/20 bg-emerald-400/10 px-3 py-2 text-sm font-medium text-emerald-100 disabled:cursor-not-allowed disabled:opacity-40">Use selected file</button></aside></div></section><section data-media-picker-panel="upload" role="tabpanel" hidden class="px-5 py-6"><label data-media-picker-dropzone for="media-picker-local-file" class="grid min-h-60 cursor-pointer place-items-center rounded-xl border-2 border-dashed border-emerald-200/25 bg-emerald-400/[.03] p-6 text-center transition hover:border-emerald-200/50 hover:bg-emerald-400/[.06]"><span><span class="mb-3 block text-lg font-semibold text-white">Drop files here to upload</span><span class="mb-4 block text-sm text-slate-400">or</span><span class="inline-flex rounded-lg border border-emerald-200/20 bg-emerald-400/10 px-4 py-2 text-sm font-medium text-emerald-100">Select Files</span><span class="mt-3 block text-xs text-slate-500">Supported images, documents, and videos · Maximum 25 MB</span></span></label><input id="media-picker-local-file" type="file" data-no-media-picker data-media-picker-local-input class="sr-only"><p data-media-picker-local-status class="mt-3 text-sm text-slate-400" role="status">Files upload to the server and then appear in Media Library.</p></section><div class="flex justify-end border-t border-white/10 bg-black/10 px-5 py-3"><button type="button" data-media-picker-close class="rounded-lg border border-white/15 px-4 py-2 text-sm text-slate-300 hover:bg-white/5">Close</button></div>';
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
    let selectedFile = null;
    const search = dialog.querySelector('[data-media-picker-search]');
    const type = dialog.querySelector('[data-media-picker-type]');
    const status = dialog.querySelector('[data-media-picker-status]');
    const grid = dialog.querySelector('[data-media-picker-grid]');
    const localInput = dialog.querySelector('[data-media-picker-local-input]');
    const localStatus = dialog.querySelector('[data-media-picker-local-status]');
    const uploadUrl = document.body.dataset.mediaLibraryUploadUrl;
    const deleteImagesUrl = document.body.dataset.mediaLibraryDeleteImagesUrl;
    const dropzone = dialog.querySelector('[data-media-picker-dropzone]');
    const bulkSelection = new Set();
    const bulkbar = dialog.querySelector('[data-media-picker-bulkbar]');
    const bulkCount = dialog.querySelector('[data-media-picker-bulk-count]');
    const deleteImagesButton = dialog.querySelector('[data-media-picker-delete-images]');
    const selection = dialog.querySelector('[data-media-picker-selection]');
    const selectedPreview = dialog.querySelector('[data-media-picker-preview]');
    const selectedName = dialog.querySelector('[data-media-picker-file-name]');
    const selectedInfo = dialog.querySelector('[data-media-picker-file-info]');
    const useSelectedButton = dialog.querySelector('[data-media-picker-use]');
    const libraryPanel = dialog.querySelector('[data-media-picker-panel="library"]');
    const uploadPanel = dialog.querySelector('[data-media-picker-panel="upload"]');
    const setPickerTab = (tab) => {
      const upload = tab === 'upload';
      libraryPanel.hidden = upload;
      uploadPanel.hidden = !upload;
      dialog.querySelectorAll('[data-media-picker-tab]').forEach((button) => {
        const selected = button.dataset.mediaPickerTab === tab;
        button.setAttribute('aria-selected', selected ? 'true' : 'false');
        button.className = selected
          ? 'rounded-t-lg border border-white/10 border-b-0 bg-emerald-400/10 px-4 py-2 text-sm font-medium text-emerald-100'
          : 'rounded-t-lg border border-transparent px-4 py-2 text-sm font-medium text-slate-400 hover:bg-white/5 hover:text-white';
      });
    };
    const updateBulkBar = () => {
      const count = bulkSelection.size;
      bulkbar.hidden = count === 0;
      bulkCount.textContent = `${count} image${count === 1 ? '' : 's'} selected`;
      deleteImagesButton.disabled = count === 0;
      deleteImagesButton.textContent = count ? `Delete ${count} selected image${count === 1 ? '' : 's'}` : 'Delete selected images';
    };
    dialog.querySelectorAll('[data-media-picker-tab]').forEach((button) => {
      button.addEventListener('click', () => setPickerTab(button.dataset.mediaPickerTab));
    });
    localInput.addEventListener('change', () => {
      const selected = localInput.files?.[0];
      if (!selected || !targetInput) return;
      const extension = selected.name.includes('.') ? selected.name.split('.').pop().toLowerCase() : '';
      if (!accepts(targetInput, { extension, mime: selected.type || '' })) {
        localStatus.textContent = 'This field does not accept that file type. Choose a compatible file.';
        localInput.value = '';
        return;
      }
      const form = new FormData();
      form.append('_token', document.body.dataset.csrfToken || '');
      form.append('file', selected);
      localInput.disabled = true;
      localStatus.textContent = `Uploading ${selected.name}…`;
      fetch(uploadUrl, { method: 'POST', body: form, credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(async (response) => {
          const result = await response.json();
          if (!response.ok || !result.file) throw new Error(result.error || 'The file could not be uploaded.');
          files.unshift(result.file);
          selectedFile = result.file;
          type.value = 'all';
          search.value = '';
          render();
          updateSelection();
          setPickerTab('library');
          localStatus.textContent = `${selected.name} uploaded. Select it from Media Library to attach it.`;
          status.textContent = 'File uploaded. Select it to attach it to this record.';
        })
        .catch((error) => { localStatus.textContent = error.message || 'The file could not be uploaded.'; })
        .finally(() => { localInput.disabled = false; localInput.value = ''; });
    });
    dropzone.addEventListener('dragover', (event) => {
      event.preventDefault();
      dropzone.classList.add('border-emerald-300', 'bg-emerald-400/10');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-emerald-300', 'bg-emerald-400/10'));
    dropzone.addEventListener('drop', (event) => {
      event.preventDefault();
      dropzone.classList.remove('border-emerald-300', 'bg-emerald-400/10');
      const dropped = event.dataTransfer?.files?.[0];
      if (!dropped || localInput.disabled) return;
      const transfer = new DataTransfer();
      transfer.items.add(dropped);
      localInput.files = transfer.files;
      localInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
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
        choose.setAttribute('aria-pressed', selectedFile?.path === file.path ? 'true' : 'false');
        choose.className = `group min-w-0 overflow-hidden rounded-xl border ${selectedFile?.path === file.path ? 'border-emerald-300 ring-2 ring-emerald-300/40' : 'border-white/10'} bg-white/[.03] text-left transition hover:border-emerald-300/40 hover:bg-emerald-300/[.06] focus:outline-none focus:ring-2 focus:ring-emerald-300/50`;
        choose.style.display = 'block';
        choose.style.width = '100%';
        choose.style.minHeight = '118px';
        const preview = document.createElement('div');
        preview.className = 'grid h-28 place-items-center overflow-hidden bg-black/20';
        preview.style.height = '67px';
        preview.style.minHeight = '67px';
        preview.style.position = 'relative';
        if (file.mime.startsWith('image/')) {
          const image = document.createElement('img');
          image.src = file.url;
          image.alt = '';
          image.loading = 'eager';
          image.className = 'h-full w-full object-contain p-2';
          image.style.cssText = 'display:block;width:100%;height:100%;object-fit:contain;padding:8px';
          preview.append(image);
          const checkbox = document.createElement('input');
          checkbox.type = 'checkbox';
          checkbox.checked = bulkSelection.has(file.path);
          checkbox.setAttribute('aria-label', `Select ${file.name} for deletion`);
          checkbox.title = 'Select image for bulk deletion';
          checkbox.style.cssText = 'position:absolute;top:6px;right:6px;z-index:1;width:16px;height:16px;accent-color:#34d399;cursor:pointer';
          checkbox.addEventListener('click', (event) => event.stopPropagation());
          checkbox.addEventListener('change', (event) => {
            event.stopPropagation();
            if (checkbox.checked) bulkSelection.add(file.path);
            else bulkSelection.delete(file.path);
            updateBulkBar();
          });
          preview.append(checkbox);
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
        choose.addEventListener('click', () => {
          selectedFile = file;
          render();
          updateSelection();
        });
        grid.append(choose);
      });
      updateBulkBar();
    };
    const updateSelection = () => {
      selection.classList.toggle('hidden', !selectedFile);
      useSelectedButton.disabled = !selectedFile;
      selectedName.textContent = selectedFile?.name || '';
      selectedInfo.textContent = selectedFile ? `${selectedFile.folder} · ${selectedFile.extension.toUpperCase()} · ${(selectedFile.size / 1024).toFixed(1)} KB` : '';
      selectedPreview.replaceChildren();
      if (!selectedFile) {
        selectedPreview.textContent = 'Select a file';
        return;
      }
      if (selectedFile.mime.startsWith('image/')) {
        const image = document.createElement('img');
        image.src = selectedFile.url;
        image.alt = selectedFile.name;
        image.className = 'h-full w-full object-contain p-2';
        selectedPreview.append(image);
      } else {
        const badge = document.createElement('span');
        badge.className = 'rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-xs font-bold uppercase text-emerald-100';
        badge.textContent = selectedFile.extension || 'FILE';
        selectedPreview.append(badge);
      }
    };
    useSelectedButton.addEventListener('click', async () => {
      if (!selectedFile || !targetInput) return;
      const settingControl = targetInput.closest('[data-setting-file-control]');
      const mediaPathInput = settingControl?.querySelector('[data-setting-media-path]');
      if (mediaPathInput instanceof HTMLInputElement) {
        targetInput.value = '';
        mediaPathInput.value = selectedFile.path;
        const image = settingControl.querySelector('[data-setting-preview]');
        const preview = settingControl.querySelector('[data-setting-file-preview]');
        const removeButton = settingControl.querySelector('[data-remove-setting-image]');
        const removeCheckbox = settingControl.querySelector('[data-remove-setting-value]');
        if (image instanceof HTMLImageElement) {
          if (image.dataset.previewObjectUrl) URL.revokeObjectURL(image.dataset.previewObjectUrl);
          delete image.dataset.previewObjectUrl;
          image.src = selectedFile.url;
          image.alt = `Selected ${selectedFile.name}`;
        }
        if (preview) preview.hidden = false;
        if (removeButton instanceof HTMLButtonElement) {
          removeButton.hidden = false;
          removeButton.title = 'Clear selected image';
          removeButton.setAttribute('aria-label', 'Clear selected image');
        }
        if (removeCheckbox instanceof HTMLInputElement) removeCheckbox.checked = false;
        dialog.close();
        return;
      }
      useSelectedButton.disabled = true;
      status.textContent = 'Loading selected file…';
      try {
        const response = await fetch(selectedFile.url, { credentials: 'same-origin' });
        if (!response.ok) throw new Error(response.status === 403 ? 'You do not have access to this file.' : 'Could not load this file from the server.');
        const blob = await response.blob();
        const selected = new File([blob], selectedFile.name, { type: blob.type || selectedFile.mime, lastModified: selectedFile.modified ? selectedFile.modified * 1000 : Date.now() });
        const transfer = new DataTransfer();
        transfer.items.add(selected);
        targetInput.files = transfer.files;
        targetInput.dispatchEvent(new Event('change', { bubbles: true }));
        dialog.close();
      } catch (error) {
        showToast(error.message || 'Could not select this file.');
        useSelectedButton.disabled = false;
        status.textContent = 'Choose another file or check file access.';
      }
    });
    deleteImagesButton.addEventListener('click', () => {
      if (!bulkSelection.size) return;
      const paths = [...bulkSelection];
      confirmInToast(`Permanently delete ${paths.length} selected image${paths.length === 1 ? '' : 's'} from the server? Images linked to school records will be kept.`, async () => {
        deleteImagesButton.disabled = true;
        const form = new FormData();
        form.append('_token', document.body.dataset.csrfToken || '');
        paths.forEach((path) => form.append('paths[]', path));
        try {
          const response = await fetch(deleteImagesUrl, { method: 'POST', body: form, credentials: 'same-origin', headers: { Accept: 'application/json' } });
          const result = await response.json();
          if (!response.ok) throw new Error(result.error || 'Selected images could not be deleted.');
          const deletedPaths = new Set(result.paths || []);
          files = files.filter((file) => !deletedPaths.has(file.path));
          deletedPaths.forEach((path) => bulkSelection.delete(path));
          if (selectedFile && deletedPaths.has(selectedFile.path)) selectedFile = null;
          if (result.protected || result.failed) {
            status.textContent = `${result.deleted} image${result.deleted === 1 ? '' : 's'} deleted; ${result.protected || 0} in-use and ${result.failed || 0} unavailable.`;
          } else {
            status.textContent = `${result.deleted} image${result.deleted === 1 ? '' : 's'} deleted from the server.`;
          }
          render();
          updateSelection();
        } catch (error) {
          showToast(error.message || 'Selected images could not be deleted.');
          deleteImagesButton.disabled = false;
        }
      });
    });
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
        localInput.value = '';
        localInput.accept = input.accept || '';
        localStatus.textContent = 'Files upload to the server and then appear in Media Library.';
        localInput.accept = input.accept || '';
        files = [];
        selectedFile = null;
        grid.replaceChildren();
        updateSelection();
        status.textContent = 'Loading files…';
        type.value = 'all';
        search.value = '';
        setPickerTab('upload');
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
      const mediaTriggerTarget = input.dataset.mediaTriggerTarget
        ? document.querySelector(input.dataset.mediaTriggerTarget)
        : null;
      wrapper.append(input);
      if (mediaTriggerTarget) mediaTriggerTarget.append(button);
      else wrapper.append(button);
    });
  }

  initializeMediaLibraryPickers();

  const enhanceImageUpload = (input) => {
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || input.dataset.imageUploadEnhanced === 'true') return;
    if (input.dataset.imagePreview || input.hasAttribute('data-setting-file-input') || input.dataset.mediaTriggerTarget) return;
    if (!/(?:image\/|\.jpe?g|\.png|\.webp|\.gif|\.bmp|\.svg)/i.test(input.accept || '')) return;
    const field = input.closest('label') || input.parentElement;
    if (!field) return;
    input.dataset.imageUploadEnhanced = 'true';
    const currentLink = [...field.querySelectorAll('a[href]')].find(link => /\/uploads\/file\?path=/i.test(link.href));
    const removeCheckbox = input.name
      ? field.querySelector(`input[type="checkbox"][name="remove_${CSS.escape(input.name)}"]`)
      : null;
    if (removeCheckbox instanceof HTMLInputElement) {
      removeCheckbox.classList.add('hidden');
      removeCheckbox.closest('label')?.classList.add('hidden');
    }
    currentLink?.classList.add('hidden');

    let row = input.parentElement;
    if (!row || !getComputedStyle(row).display.includes('flex')) {
      row = document.createElement('div');
      row.className = 'flex min-w-0 flex-wrap items-center gap-2';
      input.parentNode.insertBefore(row, input);
      row.append(input);
    }
    row.classList.add('image-upload-control-row');
    input.classList.add('min-w-0', 'flex-1');

    const preview = document.createElement('img');
    preview.alt = 'Image thumbnail';
    preview.className = 'h-10 w-10 shrink-0 rounded-lg border border-green-100/20 bg-white object-contain p-0.5';
    preview.hidden = true;
    if (currentLink) {
      preview.src = currentLink.href;
      preview.hidden = Boolean(removeCheckbox?.checked);
    }
    const trash = document.createElement('button');
    trash.type = 'button';
    trash.hidden = !currentLink && !input.files?.length;
    trash.className = 'student-photo-delete-icon grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-red-400 text-red-200 transition hover:bg-red-700';
    trash.style.cssText = 'background-color:#dc2626!important;border-color:#f87171!important;color:#fff!important';
    trash.title = 'Remove image';
    trash.setAttribute('aria-label', 'Remove image');
    trash.innerHTML = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 2-.9 12H5.9L5 6m4 4v5m6-5v5"/></svg>';
    row.append(preview, trash);

    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (file && !file.type.startsWith('image/')) {
        showToast('Choose an image file.');
        input.value = '';
        return;
      }
      if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
      if (removeCheckbox instanceof HTMLInputElement) removeCheckbox.checked = false;
      if (file) {
        preview.dataset.objectUrl = URL.createObjectURL(file);
        preview.src = preview.dataset.objectUrl;
        preview.hidden = false;
      } else {
        preview.removeAttribute('src');
        preview.hidden = true;
      }
      trash.hidden = !file && !currentLink;
    });

    trash.addEventListener('click', () => {
      if (input.files?.length) {
        input.value = '';
        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        delete preview.dataset.objectUrl;
        if (removeCheckbox instanceof HTMLInputElement) removeCheckbox.checked = false;
        if (currentLink) {
          preview.src = currentLink.href;
          preview.hidden = false;
        } else {
          preview.removeAttribute('src');
          preview.hidden = true;
          trash.hidden = true;
        }
        return;
      }
      if (removeCheckbox instanceof HTMLInputElement && currentLink) {
        removeCheckbox.checked = !removeCheckbox.checked;
        preview.hidden = removeCheckbox.checked;
        trash.title = removeCheckbox.checked ? 'Undo image deletion' : 'Remove image';
        trash.setAttribute('aria-label', trash.title);
      }
    });
  };
  document.querySelectorAll('input[type="file"][accept*="image"], input[type="file"][accept*=".jpg"], input[type="file"][accept*=".png"], input[type="file"][accept*=".webp"]').forEach(enhanceImageUpload);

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

  document.querySelectorAll('[data-setting-file-control]').forEach((control) => {
    const input = control.querySelector('[data-setting-file-input]');
    const preview = control.querySelector('[data-setting-file-preview]');
    const image = control.querySelector('[data-setting-preview]');
    const removeButton = control.querySelector('[data-remove-setting-image]');
    const removeCheckbox = control.querySelector('[data-remove-setting-value]');
    if (!(input instanceof HTMLInputElement) || !(image instanceof HTMLImageElement)) return;
    input.addEventListener('change', () => {
      const file = input.files?.[0];
      if (!file) return;
      const selectedMediaPath = control.querySelector('[data-setting-media-path]');
      if (selectedMediaPath instanceof HTMLInputElement) selectedMediaPath.value = '';
      if (!file.type.startsWith('image/')) {
        showToast('Choose an image file for this setting.');
        input.value = '';
        return;
      }
      if (image.dataset.previewObjectUrl) URL.revokeObjectURL(image.dataset.previewObjectUrl);
      image.dataset.previewObjectUrl = URL.createObjectURL(file);
      image.src = image.dataset.previewObjectUrl;
      image.alt = `Selected ${file.name}`;
      if (preview) preview.hidden = false;
      if (removeButton) {
        removeButton.hidden = false;
        removeButton.title = 'Clear selected image';
        removeButton.setAttribute('aria-label', 'Clear selected image');
      }
      if (removeCheckbox) removeCheckbox.checked = false;
    });
  });

  function initializeTypography(root = document) {
  root.querySelectorAll('[data-typography-control]').forEach((control) => {
    if (control.dataset.typographyInitialized) return;
    control.dataset.typographyInitialized = 'true';
    const prefix = control.dataset.typographyPrefix || 'sidebar_brand';
    const nameField = control.dataset.typographyName ?? 'sidebar_brand_name';
    const toggle = control.querySelector('[data-typography-toggle]');
    const panel = control.querySelector('[data-typography-panel]');
    const preview = control.querySelector('[data-typography-preview]');
    const previewText = control.querySelector('[data-typography-preview-text]');
    if (!(toggle instanceof HTMLButtonElement) || !(panel instanceof HTMLElement) || !(preview instanceof HTMLElement)) return;

    const input = (name) => control.closest('section')?.querySelector(`[name="${CSS.escape(name)}"]`);
    const updatePreview = () => {
      const family = input(prefix + '_font_family')?.value || 'dm-sans';
      const families = {
        'dm-sans': "'DM Sans', sans-serif",
        system: 'system-ui, sans-serif',
        arial: 'Arial, sans-serif',
        georgia: 'Georgia, serif',
        verdana: 'Verdana, sans-serif',
        monospace: 'ui-monospace, monospace',
      };
      const size = Number(input(prefix + '_font_size')?.value || 12);
      const lineHeight = Number(input(prefix + '_line_height')?.value || 1.5);
      const letterSpacing = Number(input(prefix + '_letter_spacing')?.value || 0);
      const wordSpacing = Number(input(prefix + '_word_spacing')?.value || 0);
      preview.style.fontFamily = families[family] || families['dm-sans'];
      if (Number.isFinite(size)) preview.style.fontSize = `${size}px`;
      preview.style.fontWeight = input(prefix + '_font_weight')?.value || '500';
      preview.style.textTransform = input(prefix + '_text_transform')?.value || 'uppercase';
      preview.style.fontStyle = input(prefix + '_font_style')?.value || 'normal';
      preview.style.textDecoration = input(prefix + '_text_decoration')?.value || 'none';
      if (Number.isFinite(lineHeight)) preview.style.lineHeight = String(lineHeight);
      if (Number.isFinite(letterSpacing)) preview.style.letterSpacing = `${letterSpacing}px`;
      if (Number.isFinite(wordSpacing)) preview.style.wordSpacing = `${wordSpacing}px`;
      const nameInput = nameField !== '' ? input(nameField) : null;
      const inputText = nameInput?.value.trim() || '';
      const brandName = nameInput
        ? (inputText || (control.dataset.typographyFallbackOnEmpty === 'false' ? '' : control.dataset.typographyFallback || 'WSIT School'))
        : (control.dataset.typographyFallback || 'WSIT School');
      if (previewText) previewText.textContent = brandName;
    };

    control.querySelectorAll('[data-typography-range]').forEach((range) => {
      if (!(range instanceof HTMLInputElement)) return;
      const target = input(range.dataset.typographyRange || '');
      if (!(target instanceof HTMLInputElement)) return;
      range.addEventListener('input', () => {
        target.value = range.value;
        updatePreview();
      });
      target.addEventListener('input', () => {
        if (target.value !== '') range.value = target.value;
        updatePreview();
      });
    });

    input(nameField)?.addEventListener('input', updatePreview);
    control.querySelectorAll('select').forEach((select) => select.addEventListener('change', updatePreview));
    toggle.addEventListener('click', () => {
      const opening = panel.hidden;
      panel.hidden = !opening;
      toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
      toggle.setAttribute('aria-label', opening ? 'Close typography settings' : 'Open typography settings');
      if (opening) updatePreview();
    });
    updatePreview();
  });
  }
  initializeTypography();

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    document.querySelectorAll('[data-typography-control]').forEach((control) => {
      if (control.contains(event.target)) return;
      const panel = control.querySelector('[data-typography-panel]');
      const toggle = control.querySelector('[data-typography-toggle]');
      if (panel instanceof HTMLElement && toggle instanceof HTMLButtonElement && !panel.hidden) {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open typography settings');
      }
    });
  });

  document.addEventListener('click', event => {
    if (!(event.target instanceof Element)) return;
    const removeImage = event.target.closest('[data-remove-setting-image]');
    if (removeImage) {
      event.preventDefault();
      const form = removeImage.closest('form');
      const control = removeImage.closest('[data-setting-file-control]');
      const input = control?.querySelector('[data-setting-file-input]');
      const image = control?.querySelector('[data-setting-preview]');
      const preview = control?.querySelector('[data-setting-file-preview]');
      const checkbox = control?.querySelector('[data-remove-setting-value]');
      if (input instanceof HTMLInputElement && input.files?.length) {
        input.value = '';
        if (image instanceof HTMLImageElement && image.dataset.previewObjectUrl) {
          URL.revokeObjectURL(image.dataset.previewObjectUrl);
          delete image.dataset.previewObjectUrl;
        }
        const currentSrc = control?.dataset.currentSrc || '';
        if (image instanceof HTMLImageElement && currentSrc) {
          image.src = currentSrc;
          image.alt = 'Current image';
          if (preview) preview.hidden = false;
          removeImage.hidden = false;
          removeImage.title = 'Remove current image';
          removeImage.setAttribute('aria-label', 'Remove current image');
        } else {
          image?.removeAttribute('src');
          if (preview) preview.hidden = true;
          removeImage.hidden = true;
        }
        if (checkbox instanceof HTMLInputElement) checkbox.checked = false;
        return;
      }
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

  function initializeToast(toast) {
    if (!(toast instanceof HTMLElement) || toast.dataset.toastInitialized === 'true') return;
    toast.dataset.toastInitialized = 'true';
    let timer = 0;
    const dismiss = () => {
      window.clearTimeout(timer);
      toast.remove();
    };
    const scheduleDismiss = () => {
      window.clearTimeout(timer);
      timer = window.setTimeout(dismiss, Number(toast.dataset.autodismissMs) || 7000);
    };
    toast.querySelector('[data-toast-dismiss]')?.addEventListener('click', dismiss);
    scheduleDismiss();
  }

  function initializeToasts(root = document) {
    root.querySelectorAll('#app-toast[data-autodismiss-ms]').forEach(initializeToast);
  }

  initializeToasts();

  const mediaBulkForm = document.getElementById('media-bulk-delete');
  const mediaSelectAll = document.getElementById('media-select-all');
  const mediaDeleteSelected = document.getElementById('media-delete-selected');
  const mediaFileCheckboxes = () => [...document.querySelectorAll('[data-media-file-checkbox]')];
  const syncMediaSelection = () => {
    const checkboxes = mediaFileCheckboxes();
    const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
    if (mediaDeleteSelected) mediaDeleteSelected.disabled = selectedCount === 0;
    if (mediaSelectAll) {
      mediaSelectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
      mediaSelectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
    }
  };
  mediaSelectAll?.addEventListener('change', () => {
    mediaFileCheckboxes().forEach((checkbox) => { checkbox.checked = mediaSelectAll.checked; });
    syncMediaSelection();
  });
  document.addEventListener('change', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-media-file-checkbox]')) syncMediaSelection();
  });
  mediaBulkForm?.addEventListener('submit', (event) => {
    const selectedCount = mediaFileCheckboxes().filter((checkbox) => checkbox.checked).length;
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
    toast.className = 'toast-enter toast-auto-dismiss fixed bottom-5 right-5 z-[100] flex w-max max-w-[calc(100vw-2rem)] items-center gap-3 overflow-hidden rounded-xl border border-rose-300/20 bg-[#050b1b]/95 px-4 py-3 text-slate-100 shadow-[0_12px_36px_rgba(0,0,0,.38)] backdrop-blur';
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    const icon = document.createElement('span');
    icon.className = 'grid h-7 w-7 shrink-0 place-items-center rounded-full bg-rose-400/15 text-rose-300';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = '!';
    const text = document.createElement('span');
    text.className = 'min-w-0 flex-1 text-sm leading-5';
    text.textContent = message;
    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.dataset.toastDismiss = '';
    dismiss.className = 'ml-1 grid h-6 w-6 shrink-0 place-items-center rounded-md text-slate-300/70 transition hover:bg-white/5 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-300';
    dismiss.setAttribute('aria-label', 'Dismiss notification');
    dismiss.textContent = '×';
    const progress = document.createElement('span');
    progress.className = 'toast-progress pointer-events-none absolute inset-x-0 bottom-0 h-[2px] bg-white/10';
    progress.setAttribute('aria-hidden', 'true');
    toast.append(icon, text, dismiss, progress);
    document.body.append(toast);
    initializeToast(toast);
  }

  const allocationCodeForm = document.querySelector('[data-allocation-code-form]');
  if (allocationCodeForm) {
    let savedCodes = [];
    try {
      savedCodes = JSON.parse(allocationCodeForm.dataset.existingSubjectCodes || '[]');
    } catch {
      savedCodes = [];
    }
    const codeInputs = [...allocationCodeForm.querySelectorAll('[data-subject-code-input]')];
    codeInputs.forEach((input) => {
      input.addEventListener('input', () => {
        const code = input.value.trim();
        if (!code) {
          input.setCustomValidity('');
          input.dataset.notifiedDuplicate = '';
          return;
        }
        const subjectId = Number(input.dataset.subjectId);
        const classId = Number(input.dataset.classId);
        const savedDuplicate = savedCodes.some((saved) => String(saved.code) === code
          && !(Number(saved.subject_id) === subjectId && Number(saved.class_id) === classId));
        const formDuplicate = codeInputs.some((other) => other !== input && other.value.trim() === code);
        const duplicate = savedDuplicate || formDuplicate;
        const message = `Subject code ${code} is already used in this campus. Choose another number.`;
        input.setCustomValidity(duplicate ? message : '');
        if (duplicate && input.dataset.notifiedDuplicate !== code) {
          showToast(message);
          input.dataset.notifiedDuplicate = code;
        } else if (!duplicate) {
          input.dataset.notifiedDuplicate = '';
        }
      });
    });
  }

  const allocationSortForm = document.querySelector('[data-allocation-sort-form]');
  const allocationSortList = allocationSortForm?.querySelector('[data-allocation-sort-list]');
  if (allocationSortForm && allocationSortList) {
    let draggedRow = null;
    const sortRows = () => [...allocationSortList.querySelectorAll('[data-allocation-sort-row]')];
    const updateOrderNumbers = () => {
      sortRows().forEach((row, index) => {
        const number = row.querySelector('[data-allocation-order-number]');
        if (number) number.textContent = String(index + 1);
      });
    };

    allocationSortList.addEventListener('pointerdown', (event) => {
      const target = event.target instanceof Element ? event.target : null;
      const handle = target?.closest('[data-allocation-drag-handle]');
      const row = handle?.closest('[data-allocation-sort-row]');
      if (!handle || !row || (event.pointerType === 'mouse' && event.button !== 0)) return;
      event.preventDefault();
      draggedRow = row;
      draggedRow.classList.add('opacity-50', 'ring-2', 'ring-teal-300/60');
      handle.setPointerCapture?.(event.pointerId);
    });
    allocationSortList.addEventListener('pointermove', (event) => {
      if (!draggedRow) return;
      const targetElement = document.elementFromPoint(event.clientX, event.clientY);
      const target = targetElement instanceof Element ? targetElement.closest('[data-allocation-sort-row]') : null;
      if (!target || target === draggedRow) return;
      event.preventDefault();
      const bounds = target.getBoundingClientRect();
      const insertBefore = event.clientY < bounds.top + bounds.height / 2;
      allocationSortList.insertBefore(draggedRow, insertBefore ? target : target.nextElementSibling);
      updateOrderNumbers();
    });
    const finishReorder = () => {
      draggedRow?.classList.remove('opacity-50', 'ring-2', 'ring-teal-300/60');
      draggedRow = null;
      updateOrderNumbers();
    };
    allocationSortList.addEventListener('pointerup', finishReorder);
    allocationSortList.addEventListener('pointercancel', finishReorder);
    updateOrderNumbers();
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
        const labelText = (label?.textContent || '').replace(/\s+/g, ' ').trim().toLocaleLowerCase();
        const labelMatches = !query || revealAll || labelText.includes(query);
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

  function initializeMenuSearch(root = document) {
    root.querySelectorAll('#nav-search').forEach((searchInput) => {
      if (!(searchInput instanceof HTMLInputElement) || searchInput.dataset.menuSearchReady === 'true') return;
      searchInput.dataset.menuSearchReady = 'true';
      const apply = () => filterMenu(searchInput);
      // Bind directly to the mobile drawer input as well as the document-level
      // listener below; some mobile keyboards dispatch search/composition events
      // differently from desktop keyboards.
      searchInput.addEventListener('input', apply);
      searchInput.addEventListener('search', apply);
      searchInput.addEventListener('compositionend', apply);
      searchInput.addEventListener('keyup', apply);
    });
  }

  initializeMenuSearch();
  // Keep the menu search working when the sidebar is replaced during in-app
  // navigation or when a mobile browser misses the input's direct listener.
  document.addEventListener('input', (event) => {
    const searchInput = event.target;
    if (searchInput instanceof HTMLInputElement && searchInput.matches('#sidebar #nav-search')) {
      filterMenu(searchInput);
    }
  }, true);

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
    initializeToasts(document.body);
    addMissingSerialColumns();
    initializeDatePickers(document.body);
    initializeMediaLibraryPickers(document.body);
    initializeTypography(document.body);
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
      if (target.hash && finalUrl.pathname === target.pathname) finalUrl.hash = target.hash;
      updateDocument(html);
      requestAnimationFrame(() => {
        const sidebar = document.querySelector('.sidebar-scroll');
        if (sidebar) sidebar.scrollTop = sidebarScrollTop;
      });
      if (push) {
        window.history.replaceState({ ...(window.history.state || {}), scrollY: window.scrollY }, '', window.location.href);
        window.history.pushState({ scrollY: 0 }, '', finalUrl.href);
      }
      if (scroll) {
        const destination = finalUrl.hash ? document.getElementById(decodeURIComponent(finalUrl.hash.slice(1))) : null;
        if (destination) requestAnimationFrame(() => destination.scrollIntoView({ block: 'start' }));
        else window.scrollTo(0, 0);
      }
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
    if (event.target instanceof HTMLInputElement && event.target.matches('[data-subject-search]')) {
      const select = document.getElementById(event.target.dataset.subjectSearch || '');
      if (!(select instanceof HTMLSelectElement)) return;
      const query = event.target.value.trim().toLocaleLowerCase();
      [...select.options].forEach((option) => {
        option.hidden = query !== '' && !option.selected && !option.textContent.trim().toLocaleLowerCase().includes(query);
      });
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
    const action = (submitter?.hasAttribute('formaction') ? submitter.formAction : form.action) || window.location.href;
    const method = (submitter?.hasAttribute('formmethod') ? submitter.formMethod : form.method || 'GET').toUpperCase();
    const target = new URL(action, window.location.href);
    if (target.origin !== window.location.origin || !['GET', 'POST'].includes(method)) return;
    const targetName = submitter?.hasAttribute('formtarget') ? submitter.formTarget : form.target;
    if (targetName && targetName !== '_self') return;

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

  function cardPaletteState(root) {
    const values = root.querySelector('[data-palette-values]');
    const type = root.querySelector('[data-palette-target]')?.value || 'student';
    const select = root.querySelector(`[data-card-type-template="${type}"]`);
    if (!values || !select) return null;
    return {
      values, select,
      palettes: JSON.parse(values.value || '{}'),
      base: JSON.parse(root.dataset.baseColors || '{}'),
    };
  }

  function showCardPalette(root) {
    const state = cardPaletteState(root);
    if (!state) return;
    const classicStaffSettings = root.closest('form')?.querySelector('[data-classic-staff-settings]');
    if (classicStaffSettings) {
      const classicStaff = ['teacher', 'staff'].some((type) => root.querySelector(`[data-card-type-template="${type}"]`)?.value === '1');
      classicStaffSettings.style.display = classicStaff ? '' : 'none';
    }
    const form = root.closest('form');
    root.querySelectorAll('[data-type-color-pair]').forEach((pair) => {
      const type = pair.dataset.typeColorPair;
      const template = root.querySelector(`[data-card-type-template="${type}"]`)?.value;
      if (!template) return;
      const colors = { ...state.base[template], ...(state.palettes[template] || {}) };
      pair.querySelectorAll('[data-palette-controls], [data-palette-reset]').forEach((element) => {
        element.style.display = template === '21' ? 'none' : '';
      });
      pair.querySelectorAll('[data-palette-color]').forEach((input) => {
        if (colors[input.dataset.paletteColor]) input.value = colors[input.dataset.paletteColor];
      });
      if (!form) return;
      const classicStaff = template === '1' && type !== 'student';
      const primary = classicStaff ? form.elements.id_card_staff_classic_primary_color?.value || '#6c2164' : colors.primary;
      const accent = classicStaff ? form.elements.id_card_staff_classic_accent_color?.value || '#fec810' : colors.accent;
      const defaults = { header: primary, trim: accent, body: '#ffffff', heading: primary, heading_text: '#ffffff',
        terms: '#000000', rails: primary, signature: '#000000', footer: primary,
        decoration: colors.decoration, pin: '#ffffff' };
      pair.querySelectorAll('[data-back-color-saved="0"]').forEach((input) => {
        if (defaults[input.dataset.backColorPart]) input.value = defaults[input.dataset.backColorPart];
      });
    });
  }

  document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-palette-template], [data-palette-target]')) return;
    const root = event.target.closest('[data-card-palette]');
    if (!root) return;
    if (event.target.matches('[data-palette-template]')) {
      root.querySelector('[data-palette-target]').value = event.target.dataset.cardTypeTemplate;
    }
    showCardPalette(root);
  });

  document.addEventListener('input', (event) => {
    if (event.target.matches('[data-back-color-type]')) event.target.dataset.backColorSaved = '1';
    if (!event.target.matches('[data-palette-color]')) return;
    const root = event.target.closest('[data-card-palette]');
    const pair = event.target.closest('[data-type-color-pair]');
    if (!root || !pair) return;
    root.querySelector('[data-palette-target]').value = pair.dataset.typeColorPair;
    const state = cardPaletteState(root);
    if (!state) return;
    const colors = { ...state.base[state.select.value], ...(state.palettes[state.select.value] || {}) };
    colors[event.target.dataset.paletteColor] = event.target.value;
    state.palettes[state.select.value] = colors;
    state.values.value = JSON.stringify(state.palettes);
    showCardPalette(root);
  });

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-palette-reset]');
    if (!button) return;
    const root = button.closest('[data-card-palette]');
    const pair = button.closest('[data-type-color-pair]');
    if (!root || !pair) return;
    root.querySelector('[data-palette-target]').value = pair.dataset.typeColorPair;
    const state = cardPaletteState(root);
    if (!state) return;
    delete state.palettes[state.select.value];
    state.values.value = JSON.stringify(state.palettes);
    showCardPalette(root);
  });

  window.addEventListener('popstate', (event) => {
    loadPage(window.location.href, { push: false, scroll: false }).then(() => {
      window.scrollTo(0, Number(event.state?.scrollY || 0));
    });
  });
})();
