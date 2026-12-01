<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Redirecting to Account Settings - Christ-Centered Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">
    <script>
        window.location.replace("{{ route('settings.index') }}");
    </script>
</head>
<body style="font-family:sans-serif;background:#07095a;color:#ffffff;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;">
    <div style="text-align:center;">
        <h2>Redirecting to 2FA Settings...</h2>
        <p><a href="{{ route('settings.index') }}" style="color:#ffde1b;">Click here if not redirected automatically</a></p>
    </div>
</body>
</html>
