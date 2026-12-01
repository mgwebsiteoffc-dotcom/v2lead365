<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="shopify-api-key" content="{{ $apiKey }}">
    <title>Whatify</title>
    <script src="https://cdn.shopify.com/shopifycloud/app-bridge.js"></script>
    <style>
        body {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #4a4a4a;
        }
    </style>
</head>
<body>
    <p id="status">Signing you in to Whatify…</p>

    <script>
        (async function () {
            const statusEl = document.getElementById('status');

            try {
                const token = await shopify.idToken();

                const response = await fetch('{{ route('shopify.session') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ token }),
                });

                const data = await response.json();

                if (response.ok && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }

                statusEl.textContent = data.message || 'Unable to sign in to Whatify. Please try reopening the app.';
            } catch (error) {
                statusEl.textContent = 'Unable to reach Whatify. Please try reopening the app.';
            }
        })();
    </script>
</body>
</html>
