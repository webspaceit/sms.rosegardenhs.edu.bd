(() => {
  const editor = document.querySelector('[data-id-card-editor]');
  const preview = editor?.querySelector('[data-editor-preview]');
  if (!editor || !preview) return;

  const inputs = new Map();
  editor.querySelectorAll('[data-position-field]').forEach(input => {
    const key = input.dataset.positionField;
    if (!inputs.has(key)) inputs.set(key, {});
    inputs.get(key)[input.dataset.positionProperty] = input;
  });
  const boxes = new Map([...preview.querySelectorAll('[data-editor-box]')]
    .map(box => [box.dataset.editorBox, box]));
  const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
  const number = input => Number.isFinite(Number(input?.value)) ? Number(input.value) : 0;
  const refresh = key => {
    const fields = inputs.get(key);
    const box = boxes.get(key);
    if (!fields || !box) return;
    box.hidden = !fields.visible.checked;
    Object.assign(box.style, {
      left: number(fields.x) + '%', top: number(fields.y) + '%',
      width: number(fields.w) + '%', height: number(fields.h) + '%'
    });
  };
  const set = (input, value) => { input.value = String(Math.round(value * 10) / 10); };
  editor.addEventListener('input', event => {
    const input = event.target;
    if (input.dataset.positionField) refresh(input.dataset.positionField);
  });
  boxes.forEach((box, key) => {
    let drag = null;
    box.addEventListener('pointerdown', event => {
      if (event.button !== 0) return;
      const fields = inputs.get(key);
      drag = {
        x: event.clientX, y: event.clientY, left: number(fields.x), top: number(fields.y),
        width: number(fields.w), height: number(fields.h),
        resize: Boolean(event.target.closest('[data-editor-resize]'))
      };
      box.setPointerCapture(event.pointerId);
      event.preventDefault();
    });
    box.addEventListener('pointermove', event => {
      if (!drag) return;
      const fields = inputs.get(key);
      const bounds = preview.getBoundingClientRect();
      const dx = (event.clientX - drag.x) / bounds.width * 100;
      const dy = (event.clientY - drag.y) / bounds.height * 100;
      if (drag.resize) {
        set(fields.w, clamp(drag.width + dx, 2, 100 - drag.left));
        set(fields.h, clamp(drag.height + dy, 2, 100 - drag.top));
      } else {
        set(fields.x, clamp(drag.left + dx, 0, 100 - drag.width));
        set(fields.y, clamp(drag.top + dy, 0, 100 - drag.height));
      }
      refresh(key);
    });
    const stop = () => { drag = null; };
    box.addEventListener('pointerup', stop);
    box.addEventListener('pointercancel', stop);
    box.addEventListener('lostpointercapture', stop);
  });
})();
