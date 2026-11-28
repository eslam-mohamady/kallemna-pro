<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kallimna Pro - Live</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased p-6">
    <h1>Live ping test</h1>
    <p>Open <code>/ping/hello</code> in another tab and watch the list below.</p>
    <ul id="events"></ul>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            window.Echo.channel('ping')
                .listen('TestPing', (event) => {
                    const li = document.createElement('li');
                    li.textContent = event.text + ' - ' + event.sent_at;
                    document.getElementById('events').prepend(li);
                });
        });
    </script>
</body>
</html>
