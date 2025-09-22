@extends('layouts.app')

@section('content')
    <div class="max-w-md mx-auto mt-10">
        <h1 class="text-2xl mb-6">Register</h1>
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block">Name</label>
                <input id="name" name="name" type="text" required autofocus class="border p-2 w-full" value="{{ old('name') }}">
                @error('name')<span class="text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="email" class="block">Email</label>
                <input id="email" name="email" type="email" required class="border p-2 w-full" value="{{ old('email') }}">
                @error('email')<span class="text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="password" class="block">Password</label>
                <input id="password" name="password" type="password" required class="border p-2 w-full">
                @error('password')<span class="text-red-600">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="block">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="border p-2 w-full">
            </div>
            <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">Register</button>
        </form>
        <p class="mt-4">Already have an account? <a href="{{ route('login') }}" class="text-blue-600">Login</a></p>
    </div>
@endsection
