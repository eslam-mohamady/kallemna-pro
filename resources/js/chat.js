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
        });

    window.Echo.private('conversations.' + conversationId)
        .listen('MessageSent', (event) => {
            if (! list.querySelector('[data-id="' + event.id + '"]')) {
                addMessage(event);
            }
        })
        .listen('MemberJoined', () => refreshMembers())
        .listen('MemberLeft', () => refreshMembers());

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
