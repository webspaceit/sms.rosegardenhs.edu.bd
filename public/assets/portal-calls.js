(() => {
  const root = document.querySelector('[data-voice-calls]');
  if (!root) return;

  const token = root.dataset.token || '';
  const turnConfigured = root.dataset.turnConfigured === '1';
  const status = root.querySelector('[data-call-status]');
  const activePanel = root.querySelector('[data-call-active]');
  const incomingPanel = root.querySelector('[data-call-incoming]');
  const activeName = root.querySelector('[data-call-peer-name]');
  const activeState = root.querySelector('[data-call-state]');
  const incomingName = root.querySelector('[data-incoming-name]');
  const incomingContext = root.querySelector('[data-incoming-context]');
  const remoteAudio = root.querySelector('[data-remote-audio]');
  let callId = 0;
  let callerSide = false;
  let signalCursor = 0;
  let peerConnection = null;
  let localStream = null;
  let pendingSignals = [];
  let pendingIce = [];
  let polling = false;
  let stopped = false;
  let busy = false;
  let connectionTimer = null;
  let iceServers = [];
  try { iceServers = JSON.parse(root.dataset.iceServers || '[]'); } catch (_) { iceServers = []; }

  const setStatus = (message, error = false) => {
    if (!status) return;
    status.textContent = message;
    status.classList.toggle('text-rose-200', error);
    status.classList.toggle('text-emerald-100/70', !error);
  };

  async function post(url, values) {
    const form = new FormData();
    form.append('_token', token);
    Object.entries(values).forEach(([key, value]) => form.append(key, String(value ?? '')));
    const response = await fetch(url, { method: 'POST', body: form, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.error || 'Call request failed.');
    return result;
  }

  function showCall(name, text) {
    activePanel.hidden = false;
    incomingPanel.hidden = true;
    activeName.textContent = name || 'Portal contact';
    activeState.textContent = text;
    root.querySelectorAll('[data-call-target]').forEach(button => { button.disabled = true; });
  }

  function setCallState(text) {
    if (activeState) activeState.textContent = text;
  }

  function watchConnection() {
    window.clearTimeout(connectionTimer);
    connectionTimer = window.setTimeout(() => {
      if (!callId || peerConnection?.connectionState === 'connected') return;
      setCallState(turnConfigured
        ? 'Still connecting. Check microphone permission, network access, and TURN server settings.'
        : 'No TURN relay is configured. Set Metered, Cloudflare, or coturn credentials in the server .env.');
    }, 12000);
  }

  function closeMedia() {
    if (peerConnection) {
      peerConnection.onicecandidate = null;
      peerConnection.ontrack = null;
      peerConnection.onconnectionstatechange = null;
      peerConnection.close();
    }
    peerConnection = null;
    localStream?.getTracks().forEach(track => track.stop());
    localStream = null;
    if (remoteAudio) remoteAudio.srcObject = null;
    pendingSignals = [];
    pendingIce = [];
    signalCursor = 0;
  }

  function resetCall(message = 'Ready for calls. Keep this page open to receive one.') {
    closeMedia();
    window.clearTimeout(connectionTimer);
    connectionTimer = null;
    callId = 0;
    callerSide = false;
    activePanel.hidden = true;
    incomingPanel.hidden = true;
    root.querySelectorAll('[data-call-target]').forEach(button => { button.disabled = false; });
    setStatus(message);
  }

  async function sendSignal(type, payload) {
    if (!callId) return;
    await post(root.dataset.signalUrl, { call_id: callId, type, payload: JSON.stringify(payload) });
  }

  async function ensurePeer() {
    if (peerConnection) return peerConnection;
    if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) throw new Error('Voice calls need a modern browser with microphone access.');
    localStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true }, video: false });
    peerConnection = new RTCPeerConnection({ iceServers });
    localStream.getTracks().forEach(track => peerConnection.addTrack(track, localStream));
    peerConnection.onicecandidate = event => {
      if (event.candidate && callId) sendSignal('ice', event.candidate.toJSON()).catch(error => setCallState(error.message));
    };
    peerConnection.ontrack = event => {
      if (remoteAudio) {
        remoteAudio.srcObject = event.streams[0] || new MediaStream([event.track]);
        remoteAudio.play().catch(() => setCallState('Tap the page once to allow call audio.'));
      }
      setCallState('Connected');
    };
    peerConnection.onconnectionstatechange = () => {
      if (!peerConnection) return;
      if (peerConnection.connectionState === 'connected') {
        window.clearTimeout(connectionTimer);
        setCallState('Connected');
      }
      if (peerConnection.connectionState === 'connecting') setCallState('Connecting…');
      if (peerConnection.connectionState === 'failed') setCallState(turnConfigured
        ? 'Connection failed. Check the network and TURN server configuration.'
        : 'Connection failed. No TURN relay is configured; set Metered, Cloudflare, or coturn credentials in the server .env.');
      if (peerConnection.connectionState === 'disconnected') setCallState('Connection interrupted…');
    };
    peerConnection.oniceconnectionstatechange = () => {
      if (!peerConnection || !['failed', 'disconnected'].includes(peerConnection.iceConnectionState)) return;
      setCallState(turnConfigured
        ? 'Media connection failed. Check the TURN server and network.'
        : 'Media connection failed. No TURN relay is configured; set Metered, Cloudflare, or coturn credentials in the server .env.');
    };
    return peerConnection;
  }

  async function flushIce() {
    if (!peerConnection?.remoteDescription) return;
    const queued = pendingIce;
    pendingIce = [];
    for (const candidate of queued) {
      try { await peerConnection.addIceCandidate(new RTCIceCandidate(candidate)); } catch (_) { /* Ignore stale candidates after a peer has left. */ }
    }
  }

  async function processSignal(signal) {
    if (!peerConnection) { pendingSignals.push(signal); return; }
    if (signal.type === 'offer') {
      await peerConnection.setRemoteDescription(new RTCSessionDescription(signal.payload));
      await flushIce();
      const answer = await peerConnection.createAnswer();
      await peerConnection.setLocalDescription(answer);
      await sendSignal('answer', peerConnection.localDescription.toJSON());
      setCallState('Connecting…');
    } else if (signal.type === 'answer') {
      await peerConnection.setRemoteDescription(new RTCSessionDescription(signal.payload));
      await flushIce();
      setCallState('Connecting…');
    } else if (signal.type === 'ice') {
      if (!peerConnection.remoteDescription) pendingIce.push(signal.payload);
      else {
        try { await peerConnection.addIceCandidate(new RTCIceCandidate(signal.payload)); } catch (_) { /* Ignore stale candidates after a peer has left. */ }
      }
    }
  }

  async function flushSignals() {
    const queued = pendingSignals;
    pendingSignals = [];
    for (const signal of queued) await processSignal(signal);
  }

  async function startCall(button) {
    if (busy || callId) return;
    busy = true;
    setStatus('Starting the call…');
    button.disabled = true;
    try {
      const result = await post(root.dataset.startUrl, { recipient_id: button.dataset.callTarget, student_id: button.dataset.callStudent || 0 });
      callId = Number(result.call_id);
      callerSide = true;
      showCall(result.name || button.dataset.callName, 'Asking them to answer…');
      await ensurePeer();
      const offer = await peerConnection.createOffer();
      await peerConnection.setLocalDescription(offer);
      await sendSignal('offer', peerConnection.localDescription.toJSON());
      watchConnection();
    } catch (error) {
      if (callId) post(root.dataset.actionUrl, { call_id: callId, action: 'end' }).catch(() => {});
      resetCall(error.message || 'Could not start the call.');
      setStatus(error.message || 'Could not start the call.', true);
    } finally {
      busy = false;
      button.disabled = false;
    }
  }

  async function answerCall() {
    if (busy || !callId) return;
    busy = true;
    const answerButton = root.querySelector('[data-call-accept]');
    if (answerButton) answerButton.disabled = true;
    try {
      await post(root.dataset.actionUrl, { call_id: callId, action: 'accept' });
      callerSide = false;
      const name = incomingName.textContent;
      showCall(name, 'Connecting…');
      await ensurePeer();
      await flushSignals();
      watchConnection();
    } catch (error) {
      post(root.dataset.actionUrl, { call_id: callId, action: 'decline' }).catch(() => {});
      resetCall(error.message || 'Could not answer the call.');
      setStatus(error.message || 'Could not answer the call.', true);
    } finally {
      busy = false;
      if (answerButton) answerButton.disabled = false;
    }
  }

  async function declineCall() {
    if (!callId) return;
    const id = callId;
    try { await post(root.dataset.actionUrl, { call_id: id, action: 'decline' }); }
    catch (error) { setStatus(error.message, true); }
    resetCall('Call declined.');
  }

  async function endCall() {
    if (!callId) return;
    const id = callId;
    try { await post(root.dataset.actionUrl, { call_id: id, action: 'end' }); }
    catch (error) { setStatus(error.message, true); }
    resetCall('Call ended.');
  }

  function receiveIncoming(call) {
    if (callId && callId !== Number(call.id)) return;
    if (!callId) {
      callId = Number(call.id);
      callerSide = false;
    }
    incomingPanel.hidden = false;
    incomingName.textContent = call.caller_name || 'Portal contact';
    incomingContext.textContent = call.student_name ? `Calling about ${call.student_name}` : 'A school portal contact is calling.';
  }

  async function poll() {
    if (polling || stopped) return;
    polling = true;
    try {
      const data = await post(root.dataset.pollUrl, { call_id: callId, after: signalCursor });
      if (data.incoming && !callId) receiveIncoming(data.incoming);
      if (data.call && Number(data.call.id) === callId) {
        const call = data.call;
        if (['declined', 'ended', 'missed'].includes(call.status)) {
          resetCall(call.status === 'missed' ? 'No answer. The call timed out.' : `Call ${call.status}.`);
        } else if (call.status === 'accepted' && callerSide) {
          setCallState('They answered. Connecting…');
        }
        for (const signal of (data.signals || [])) {
          signalCursor = Math.max(signalCursor, Number(signal.id) || 0);
          try { await processSignal(signal); } catch (error) { setCallState(error.message || 'Call setup failed.'); }
        }
      }
    } catch (error) {
      if (callId) setCallState('Reconnecting to call…');
    } finally {
      polling = false;
      if (!stopped) window.setTimeout(poll, 1200);
    }
  }

  root.querySelectorAll('[data-call-target]').forEach(button => button.addEventListener('click', () => startCall(button)));
  root.querySelector('[data-call-accept]')?.addEventListener('click', answerCall);
  root.querySelector('[data-call-decline]')?.addEventListener('click', declineCall);
  root.querySelector('[data-call-end]')?.addEventListener('click', endCall);
  window.addEventListener('pagehide', () => { stopped = true; closeMedia(); });
  poll();
})();
