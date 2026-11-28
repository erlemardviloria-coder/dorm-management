<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manager login | DormDesk</title>
    <link rel="stylesheet" href="{{ asset('dormdesk.css') }}">
</head>
<body class="login-page">
    <main class="login-card card">
        <div class="brand"><span class="brand-mark" aria-hidden="true">D</span> DormDesk</div>
        <h1>Manager login</h1>
        @if (session('status'))<p class="notice notice-success" role="status">{{ session('status') }}</p>@endif
        <form method="post" action="{{ route('login') }}" class="login-form">
            @csrf
            <div>
                <label for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="field-error" id="email-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password') <p class="field-error" id="password-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <button class="btn" type="submit">Log in</button>
        </form>
    </main>
</body>
</html>
