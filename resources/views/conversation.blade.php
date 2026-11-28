<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kallimna Pro - Conversation {{ $conversation->id }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased p-6">
    <h1>Conversation {{ $conversation->id }}</h1>

    <div id="notif-bar" style="margin-bottom: 12px;">
        <button id="notif-bell">Notifications <span id="notif-badge" style="display:none; background:#c00; color:#fff; border-radius:10px; padding:0 6px;"></span></button>
        <button id="mute-button" data-muted="0">Mute</button>
    </div>

    <div id="login-box">
        <label>API token (from /api/auth/login):
            <input id="token-input" size="60">
        </label>
        <button id="save-token">Save</button>
    </div>

    <p id="members"></p>
    <p id="online" style="color: green;"></p>
    <p id="typing" style="color: #888; font-style: italic;"></p>
    <div id="search-box" style="margin-bottom: 12px;">
        <input id="search-input" placeholder="Search in this conversation" size="40">
        <ul id="search-results"></ul>
    </div>

    <ul id="messages"></ul>

    <form id="send-form">
        <input id="body" autocomplete="off" placeholder="Type a message">
        <button type="submit">Send</button>
    </form>

    <div>
        <input id="file" type="file">
        <button id="send-file" type="button">Send file</button>
        <progress id="upload-progress" value="0" max="100"></progress>
    </div>

    <script type="module">
        document.getElementById('save-token').addEventListener('click', () => {
            localStorage.setItem('token', document.getElementById('token-input').value);
            location.reload();
        });

        document.addEventListener('DOMContentLoaded', async () => {
            if (! localStorage.getItem('token')) {
                return;
            }

            const { initConversation } = await import('../../resources/js/chat.js');
            initConversation({{ $conversation->id }});

            const { initTyping } = await import('../../resources/js/typing.js');
            const me = await window.axios.get('/api/me');
            initTyping({{ $conversation->id }}, me.data.id, me.data.name);

            const { initPresence } = await import('../../resources/js/presence.js');
            initPresence((users) => {
                document.getElementById('online').textContent =
                    'Online now: ' + (users.length ? users.map((u) => u.name).join(', ') : 'nobody');
            });
        });
    </script>
</body>
</html>
