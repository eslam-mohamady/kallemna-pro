export function initTyping(conversationId, currentUserId, currentUserName) {
    const channel = window.Echo.private('conversations.' + conversationId);
    const input = document.getElementById('body');
    const indicator = document.getElementById('typing');

    const names = new Map();   // user id -> display name
    const timers = new Map();  // user id -> timeout handle
    let lastWhisperAt = 0;

    function render() {
        const list = [...names.values()];
        if (list.length === 0) {
            indicator.textContent = '';
        } else {
            indicator.textContent = list.join(' and ')
                + (list.length > 1 ? ' are typing...' : ' is typing...');
        }
    }

    channel.listenForWhisper('typing', (event) => {
        if (event.user_id === currentUserId) {
            return;
        }
        names.set(event.user_id, event.name);
        clearTimeout(timers.get(event.user_id));
        timers.set(event.user_id, setTimeout(() => {
            names.delete(event.user_id);
            timers.delete(event.user_id);
            render();
        }, 3000));
        render();
    });

    input.addEventListener('input', () => {
        const now = Date.now();
        if (now - lastWhisperAt < 1500) {
            return; // debounce: at most one whisper per 1.5 seconds
        }
        lastWhisperAt = now;
        channel.whisper('typing', { user_id: currentUserId, name: currentUserName });
    });
}
