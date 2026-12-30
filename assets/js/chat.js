(() => {
  const page = document.body;
  const list = document.querySelector('#messages');
  const form = document.querySelector('#message-form');
  const input = document.querySelector('#message-input');
  const status = document.querySelector('#chat-status');
  const charCount = document.querySelector('#char-count');
  const roomModal = document.querySelector('#room-modal');
  const createRoomButton = document.querySelector('#create-room-button');
  const closeRoomButton = document.querySelector('#close-room-modal');
  const roomForm = document.querySelector('#room-form');
  const roomNameInput = document.querySelector('#room-name');
  const roomStatus = document.querySelector('#room-status');
  const endpoint = page.dataset.messagesUrl;
  const roomsEndpoint = page.dataset.roomsUrl;
  const csrfToken = page.dataset.csrfToken;
  const currentUserId = Number(page.dataset.userId);
  const currentRoomId = Number(page.dataset.roomId);
  let latestId = 0;
  let loading = false;

  function addMessage(message) {
    const ownMessage = Number(message.user_id) === currentUserId;
    const row = document.createElement('article');
    row.className = `message-row${ownMessage ? ' own-message' : ''}`;

    const avatar = document.createElement('span');
    avatar.className = 'message-avatar';
    avatar.setAttribute('aria-hidden', 'true');
    avatar.textContent = String(message.first_name || '?').slice(0, 1).toLocaleUpperCase('fr-FR');

    const card = document.createElement('div');
    card.className = 'message-card';
    const meta = document.createElement('div');
    meta.className = 'message-meta';
    const name = document.createElement('strong');
    name.textContent = ownMessage ? 'Vous' : `${message.first_name} ${message.last_name}`;
    const time = document.createElement('time');
    time.textContent = message.time;
    meta.append(name, time);

    const content = document.createElement('p');
    content.className = 'message-content';
    content.textContent = message.content;
    card.append(meta, content);
    row.append(avatar, card);
    list.append(row);
    latestId = Math.max(latestId, Number(message.id));
  }

  async function loadMessages() {
    if (loading) return;
    loading = true;
    try {
      const response = await fetch(`${endpoint}?room_id=${currentRoomId}&after=${latestId}`, {
        headers: { Accept: 'application/json' },
      });
      if (response.status === 401) {
        window.location.href = 'connexion.php';
        return;
      }
      if (!response.ok) throw new Error('Impossible de charger les messages.');
      const data = await response.json();
      if (data.messages.length) {
        document.querySelector('#empty-state')?.remove();
        data.messages.forEach(addMessage);
        list.scrollTop = list.scrollHeight;
      }
    } catch (error) {
      status.textContent = error.message;
    } finally {
      loading = false;
    }
  }

  input.addEventListener('input', () => {
    charCount.textContent = `${input.value.length} / 1000`;
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const content = input.value.trim();
    if (!content) return;
    const button = form.querySelector('button');
    button.disabled = true;
    status.textContent = 'Envoi du message…';
    try {
      const body = new URLSearchParams({
        content,
        room_id: String(currentRoomId),
        csrf_token: csrfToken,
      });
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
        body,
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Échec de l’envoi.');
      input.value = '';
      charCount.textContent = '0 / 1000';
      status.textContent = 'Message envoyé.';
      await loadMessages();
      input.focus();
    } catch (error) {
      status.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  function openRoomModal() {
    roomModal.hidden = false;
    roomStatus.textContent = '';
    roomNameInput.focus();
  }

  function closeRoomModal() {
    roomModal.hidden = true;
    createRoomButton.focus();
  }

  createRoomButton.addEventListener('click', openRoomModal);
  closeRoomButton.addEventListener('click', closeRoomModal);
  roomModal.addEventListener('click', (event) => {
    if (event.target === roomModal) closeRoomModal();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !roomModal.hidden) closeRoomModal();
  });

  roomForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const name = roomNameInput.value.trim();
    const button = roomForm.querySelector('button');
    button.disabled = true;
    roomStatus.textContent = 'Création du salon…';
    try {
      const body = new URLSearchParams({ name, csrf_token: csrfToken });
      const response = await fetch(roomsEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
        body,
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Impossible de créer le salon.');
      window.location.href = `chat.php?room=${encodeURIComponent(data.id)}`;
    } catch (error) {
      roomStatus.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  loadMessages();
  window.setInterval(loadMessages, 2000);
})();
