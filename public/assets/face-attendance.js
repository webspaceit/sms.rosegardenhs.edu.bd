(() => {
  'use strict';

  const root = document.querySelector('[data-face-attendance-root]');
  if (!root) return;

  const openButton = root.querySelector('[data-face-attendance-open]');
  const dialog = document.querySelector('[data-face-attendance-dialog]');
  if (!openButton || !dialog) return;

  const video = dialog.querySelector('[data-face-attendance-video]');
  const status = dialog.querySelector('[data-face-attendance-status]');
  const startButton = dialog.querySelector('[data-face-attendance-start]');
  const candidateCard = dialog.querySelector('[data-face-attendance-candidate]');
  const candidateName = dialog.querySelector('[data-face-candidate-name]');
  const candidateId = dialog.querySelector('[data-face-candidate-id]');
  const confirmButton = dialog.querySelector('[data-face-attendance-confirm]');
  const rejectButton = dialog.querySelector('[data-face-attendance-reject]');
  const closeButton = dialog.querySelector('[data-face-attendance-close]');
  const stopButton = dialog.querySelector('[data-face-attendance-stop]');
  const roster = JSON.parse(root.dataset.roster || '[]');
  const modelBase = root.dataset.modelBase || '';

  const state = {
    human: null,
    camera: null,
    references: [],
    candidate: null,
    scanning: false,
    waitingForClear: false,
    checkedIds: new Set(),
    token: 0,
  };

  const setStatus = (message) => { status.textContent = message; };

  function waitForImage(url) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = () => reject(new Error('Profile image could not be loaded.'));
      image.src = url;
    });
  }

  async function prepareReferences() {
    const loaded = [];
    for (let i = 0; i < roster.length; i += 1) {
      const person = roster[i];
      setStatus(`Preparing profile photos (${i + 1} of ${roster.length})…`);
      try {
        const image = await waitForImage(person.photo_url);
        const result = await state.human.detect(image);
        const face = result.face?.[0];
        if (face?.embedding?.length) loaded.push({ person, embedding: face.embedding });
      } catch (error) {
        // Skip unusable photos; the page keeps its normal manual attendance flow.
      }
    }
    state.references = loaded;
    return loaded.length;
  }

  function matchFace(embedding) {
    let best = null;
    let runnerUp = null;
    for (const reference of state.references) {
      if (state.checkedIds.has(reference.person.id)) continue;
      const similarity = state.human.match.similarity(embedding, reference.embedding);
      if (!Number.isFinite(similarity)) continue;
      if (best === null || similarity > best.similarity) {
        runnerUp = best;
        best = { ...reference, similarity };
      } else if (runnerUp === null || similarity > runnerUp.similarity) {
        runnerUp = { ...reference, similarity };
      }
    }
    if (!best || best.similarity < 0.62) return null;
    if (runnerUp && best.similarity - runnerUp.similarity < 0.08) return null;
    return best;
  }

  function showCandidate(match) {
    state.candidate = match.person;
    state.scanning = false;
    candidateName.textContent = match.person.name;
    candidateId.textContent = [match.person.reference, match.person.details].filter(Boolean).join(' · ');
    candidateCard.hidden = false;
    setStatus('Possible match found. Verify the student before confirming.');
  }

  function waitUntilFaceLeaves() {
    state.candidate = null;
    candidateCard.hidden = true;
    state.waitingForClear = true;
    setStatus('Move away from the camera to continue scanning.');
    state.scanning = true;
    scheduleScan(350);
  }

  function scheduleScan(delay = 650) {
    if (!state.scanning) return;
    window.setTimeout(scanFrame, delay);
  }

  async function scanFrame() {
    if (!state.scanning || video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
      scheduleScan();
      return;
    }

    const currentToken = state.token;
    try {
      const result = await state.human.detect(video);
      if (!state.scanning || currentToken !== state.token) return;
      const faces = result.face || [];
      if (faces.length !== 1) {
        if (state.waitingForClear && faces.length === 0) state.waitingForClear = false;
        setStatus(faces.length > 1 ? 'Only one person should face the camera at a time.' : 'Position one person in the camera view.');
        scheduleScan();
        return;
      }

      if (state.waitingForClear) {
        setStatus('Move away from the camera to continue scanning.');
        scheduleScan();
        return;
      }

      const embedding = faces[0]?.embedding;
      if (!embedding?.length) {
        setStatus('Face details are not clear. Move closer and face the camera.');
        scheduleScan(900);
        return;
      }
      const match = matchFace(embedding);
      if (match) {
        showCandidate(match);
        return;
      }
      setStatus('No confident match. Try again or use the manual attendance list.');
    } catch (error) {
      setStatus('Face scan could not process this frame. Keep the camera steady and try again.');
    }
    scheduleScan(850);
  }

  async function startCamera() {
    if (!window.Human?.Human) {
      setStatus('The face matching library did not load. Refresh the page and try again.');
      return;
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      setStatus('Camera access requires a supported browser on HTTPS or localhost.');
      return;
    }

    startButton.disabled = true;
    startButton.textContent = 'Preparing camera…';
    state.scanning = false;
    candidateCard.hidden = true;
    state.references = [];
    state.checkedIds.clear();

    try {
      setStatus('Requesting camera access…');
      state.camera = await navigator.mediaDevices.getUserMedia({
        audio: false,
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
      });
      video.srcObject = state.camera;
      await video.play();

      state.human = new window.Human.Human({
        modelBasePath: modelBase,
        backend: 'webgl',
        async: true,
        face: {
          enabled: true,
          detector: { enabled: true, modelPath: 'blazeface.json', maxDetected: 2, minConfidence: 0.65, rotation: true, return: true },
          mesh: { enabled: true, modelPath: 'facemesh.json' },
          description: { enabled: true, modelPath: 'faceres.json' },
          iris: { enabled: false },
          emotion: { enabled: false },
          antispoof: { enabled: false },
          liveness: { enabled: false },
        },
        body: { enabled: false },
        hand: { enabled: false },
        object: { enabled: false },
        gesture: { enabled: false },
        segmentation: { enabled: false },
        filter: { enabled: true },
      });
      setStatus('Loading face models…');
      await state.human.load();
      const usableProfiles = await prepareReferences();
      if (usableProfiles === 0) {
        stopCamera();
        setStatus('No usable profile photos were found. Use the manual register or add clear profile photos.');
        return;
      }
      state.token += 1;
      state.scanning = true;
      setStatus(`${usableProfiles} profile photo(s) ready. Present one person at a time.`);
      scheduleScan(300);
    } catch (error) {
      stopCamera();
      const denied = error?.name === 'NotAllowedError' || error?.name === 'PermissionDeniedError';
      setStatus(denied ? 'Camera permission was denied. Allow camera access or use manual attendance.' : 'Face attendance could not start on this device. Use manual attendance.');
    } finally {
      startButton.disabled = false;
      startButton.textContent = 'Start camera and prepare class';
    }
  }

  function stopCamera() {
    state.scanning = false;
    state.token += 1;
    state.waitingForClear = false;
    if (state.camera) {
      state.camera.getTracks().forEach((track) => track.stop());
      state.camera = null;
    }
    video.srcObject = null;
    state.references = [];
    state.candidate = null;
    candidateCard.hidden = true;
    setStatus('Camera is off.');
  }

  confirmButton.addEventListener('click', () => {
    const person = state.candidate;
    if (!person) return;
    const row = document.querySelector(`[data-face-person-row="${Number(person.id)}"]`);
    const select = row?.querySelector('select[name^="status["], select[name^="statuses["]');
    if (!select) {
      setStatus('The selected student is no longer in this list. Refresh and try again.');
      return;
    }
    select.value = 'present';
    select.dispatchEvent(new Event('change', { bubbles: true }));
    const confirmed = row.querySelector('[data-face-attendance-confirmed]');
    if (confirmed) confirmed.hidden = false;
    state.checkedIds.add(person.id);
    row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    waitUntilFaceLeaves();
  });

  rejectButton.addEventListener('click', waitUntilFaceLeaves);
  startButton.addEventListener('click', startCamera);
  stopButton.addEventListener('click', stopCamera);
  closeButton.addEventListener('click', () => dialog.close());
  openButton.addEventListener('click', () => dialog.showModal());
  dialog.addEventListener('close', stopCamera);
  window.addEventListener('pagehide', stopCamera, { once: true });
})();
