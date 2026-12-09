<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in &middot; Mizan</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <div class="shell">
        <div class="login-wrap card">
            <h1>Mizan</h1>
            <p class="hint">Cash-on-delivery settlement and last-mile delivery.</p>

            @if ($errors->any())
                <div class="flash error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="stack">
                @csrf
                <div class="field">
                    <label for="email">Work email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>
                <button type="submit" class="btn primary">Sign in</button>
            </form>
        </div>
    </div>
</body>
</html>
