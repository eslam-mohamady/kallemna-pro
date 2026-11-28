export function initConversation(conversationId) {
    const token = localStorage.getItem('token');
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

    window.axios.defaults.headers.common['Authorization'] = 'Bearer ' + token;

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

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.axios
            .post('/api/conversations/' + conversationId + '/messages', {
                body: input.value,
            })
            .then((response) => {
                addMessage(response.data);
                input.value = '';
            });
    });
}
