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

    <div id="login-box">
        <label>API token (from /api/auth/login):
            <input id="token-input" size="60">
        </label>
        <button id="save-token">Save</button>
    </div>

    <p id="members"></p>
    <ul id="messages"></ul>

    <form id="send-form">
        <input id="body" autocomplete="off" placeholder="Type a message">
        <button type="submit">Send</button>
    </form>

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
        });
    </script>
</body>
</html>
