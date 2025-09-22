@extends('layouts.app')

@section('content')
    <div class="max-w-md mx-auto mt-10">
        <h1 class="text-2xl mb-6">Login</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block">Email</label>
                <input id="email" name="email" type="email" required autofocus class="border p-2 w-full" value="{{ old('email') }}">
                @error('email')<span class="text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="password" class="block">Password</label>
                <input id="password" name="password" type="password" required class="border p-2 w-full">
                @error('password')<span class="text-red-600">{{ $message }}</span>@enderror
            </div>
            <div class="flex items-center">
                <input type="checkbox" name="remember" id="remember" class="mr-2">
                <label for="remember">Remember Me</label>
            </div>
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Login</button>
        </form>
        <p class="mt-4">Don't have an account? <a href="{{ route('register') }}" class="text-blue-600">Register</a></p>
    </div>
@endsection
