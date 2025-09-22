<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mass Mailer</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="p-6">
<nav class="mb-6 flex justify-between items-center">
    <div>
        <a href="{{ route('contacts.index') }}" class="mr-4">Contacts</a>
        <a href="{{ route('templates.index') }}" class="mr-4">Templates</a>
        <a href="{{ route('scheduled-mails.index') }}" class="mr-4">Scheduled</a>
        <a href="{{ route('mail-histories.index') }}">History</a>
    </div>

    <div>
        @guest
            <a href="{{ route('login') }}" class="bg-blue-500 text-white px-4 py-2 rounded mr-2">Login</a>
            <a href="{{ route('register') }}" class="bg-green-500 text-white px-4 py-2 rounded">Register</a>
        @endguest

        @auth
                @if(Auth::user()->google_token)
                    <p>✅ Gmail účet je prepojený.</p>
                @else
                    <a href="{{ url('/google/redirect') }}" class="btn btn-primary">
                        🔗 Pripojiť Gmail účet
                    </a>
                @endif
            <span class="mr-4">Hello, {{ Auth::user()->name }}!</span>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="bg-red-500 text-white px-4 py-2 rounded">
                    Logout
                </button>
            </form>
        @endauth
    </div>
</nav>

<div class="container mx-auto">
    @yield('content')
</div>
</body>
</html>
