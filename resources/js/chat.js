export function initConversation(conversationId) {
    const token = localStorage.getItem('token');
    window.axios.defaults.headers.common['Authorization'] = 'Bearer ' + token;
    const list = document.getElementById('messages');
    const form = document.getElementById('send-form');
    const input = document.getElementById('body');

    function addMessage(message) {
        const li = document.createElement('li');
        li.dataset.id = message.id;
        if (message.type === 'system') {
            li.style.fontStyle = 'italic';
            li.style.color = '#666';
            li.textContent = message.body;
        } else if (message.type === 'image') {
            const img = document.createElement('img');
            img.src = message.media_thumb_url || message.media_url;
            img.style.maxWidth = '220px';
            img.style.cursor = 'zoom-in';
            img.addEventListener('click', () => window.open(message.media_url, '_blank'));
            li.textContent = message.sender.name + ': ';
            li.appendChild(img);
            if (message.body) {
                li.appendChild(document.createTextNode(' ' + message.body));
            }
        } else if (message.type === 'file') {
            const link = document.createElement('a');
            link.href = message.media_url;
            link.textContent = message.media_original_name || 'file';
            link.target = '_blank';
            li.textContent = message.sender.name + ': ';
            li.appendChild(link);
        } else {
            li.textContent = message.sender.name + ': ' + message.body;
        }
        list.appendChild(li);
        return li;
    }

    function refreshMembers() {
        window.axios
            .get('/api/conversations/' + conversationId)
            .then((response) => {
                const box = document.getElementById('members');
                if (! box) {
                    return;
                }
                box.textContent = 'Members: ' + response.data.participants.map((u) => u.name).join(', ');
            });
    }

    refreshMembers();

    window.axios
        .get('/api/conversations/' + conversationId + '/messages')
        .then((response) => {
            response.data.data.reverse().forEach(addMessage);
            window.axios.post('/api/conversations/' + conversationId + '/receipts/delivered');
            window.axios.post('/api/conversations/' + conversationId + '/receipts/read');
        });

    window.Echo.private('conversations.' + conversationId)
        .listen('MessageSent', (event) => {
            if (! list.querySelector('[data-id="' + event.id + '"]')) {
                addMessage(event);
            }
        })
        .listen('MemberJoined', () => refreshMembers())
        .listen('MemberLeft', () => refreshMembers())
        .listen('MessageDelivered', (event) => {
            event.message_ids.forEach((id) => markTick(id, 'delivered'));
        })
        .listen('MessagesRead', (event) => {
            event.message_ids.forEach((id) => markTick(id, 'read'));
        });

    function markTick(id, state) {
        const li = list.querySelector('[data-id="' + id + '"]');
        if (! li) {
            return;
        }
        li.dataset.tick = state;
        li.style.opacity = state === 'read' ? '1' : '0.7';
        li.title = state;
    }

    const fileInput = document.getElementById('file');
    const fileButton = document.getElementById('send-file');
    const progress = document.getElementById('upload-progress');

    fileButton.addEventListener('click', () => {
        if (! fileInput.files.length) {
            return;
        }
        const data = new FormData();
        data.append('file', fileInput.files[0]);

        window.axios.post('/api/conversations/' + conversationId + '/media', data, {
            onUploadProgress: (e) => {
                progress.value = e.total ? Math.round((e.loaded / e.total) * 100) : 0;
            },
        }).then((response) => {
            addMessage(response.data);
            fileInput.value = '';
            progress.value = 0;
        });
    });

    setupNotifications(conversationId);

    // Part 14: optimistic send. The message renders instantly with a
    // "sending" state; the server response reconciles it. A stable
    // client_message_id makes retries safe (server dedupes).
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = input.value;
        if (! text.trim()) {
            return;
        }
        const clientId = crypto.randomUUID();
        const optimistic = addMessage({
            body: text,
            sender: { name: 'me' },
            created_at: new Date().toISOString(),
        });
        optimistic.dataset.clientId = clientId;
        optimistic.style.opacity = '0.5';
        input.value = '';

        window.axios
            .post('/api/conversations/' + conversationId + '/messages', {
                body: text,
                client_message_id: clientId,
            })
            .then((response) => {
                optimistic.style.opacity = '1';
                optimistic.dataset.messageId = response.data.id;
            })
            .catch((error) => {
                optimistic.style.opacity = '1';
                optimistic.style.color = '#c00';
                const retry = document.createElement('button');
                retry.textContent = 'Retry';
                retry.addEventListener('click', () => {
                    retry.disabled = true;
                    window.axios
                        .post('/api/conversations/' + conversationId + '/messages', {
                            body: text,
                            client_message_id: clientId,
                        })
                        .then(() => {
                            optimistic.style.color = '';
                            retry.remove();
                        });
                });
                optimistic.appendChild(retry);
            });
    });

    // Part 14: search inside the conversation.
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    searchInput.addEventListener('input', () => {
        const q = searchInput.value.trim();
        if (q.length < 2) {
            searchResults.innerHTML = '';
            return;
        }
        window.axios
            .get('/api/conversations/' + conversationId + '/search', { params: { q } })
            .then((response) => {
                searchResults.innerHTML = '';
                response.data.data.forEach((message) => {
                    const item = document.createElement('li');
                    item.textContent = message.body;
                    searchResults.appendChild(item);
                });
            });
    });
}

// Part 13: notifications + Web Push subscription.
function setupNotifications(conversationId) {
    const bell = document.getElementById('notif-bell');
    const badge = document.getElementById('notif-badge');
    const muteButton = document.getElementById('mute-button');

    function refreshBadge() {
        window.axios.get('/api/notifications').then((response) => {
            const count = response.data.unread_count;
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';
        });
    }

    // Live badge updates: notifications also arrive over a private
    // per-user channel created by Laravel's broadcast notification channel.
    if (window.Echo && window.currentUserId) {
        window.Echo.private('App.Models.User.' + window.currentUserId)
            .notification(() => {
                refreshBadge();
            });
    }

    bell.addEventListener('click', () => {
        window.axios.post('/api/notifications/read-all').then(refreshBadge);
    });

    muteButton.addEventListener('click', () => {
        const muted = muteButton.dataset.muted === '1';
        window.axios
            .post('/api/conversations/' + conversationId + '/mute', { muted: ! muted })
            .then(() => {
                muteButton.dataset.muted = muted ? '0' : '1';
                muteButton.textContent = muted ? 'Mute' : 'Unmute';
            });
    });

    // Web Push: register the service worker and subscribe with VAPID.
    // Browser Push API demo, not native FCM/APNs.
    if ('serviceWorker' in navigator && 'PushManager' in window) {
        navigator.serviceWorker.register('/sw.js').then((registration) => {
            return navigator.serviceWorker.ready.then(() => {
                return registration.pushManager.getSubscription().then((existing) => {
                    if (existing) {
                        return;
                    }
                    return window.axios.get('/api/push/vapid-key').then((response) => {
                        return registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(response.data.key),
                        });
                    });
                }).then((subscription) => {
                    if (subscription) {
                        window.axios.post('/api/push/subscribe', subscription.toJSON());
                    }
                });
            });
        }).catch((error) => console.warn('Web Push disabled:', error.message));
    }

    refreshBadge();
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}
