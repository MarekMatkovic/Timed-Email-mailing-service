<!-- resources/views/mail-histories/index.blade.php -->
@extends('layouts.app')
@section('content')
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-2xl">Mail History</h1>
        <form method="GET" action="{{ route('mail-histories.index') }}" class="flex">
            <input name="search" type="text" value="{{ $search ?? '' }}"
                   placeholder="Filter by template or email…" class="border p-2">
            <button type="submit" class="ml-2 bg-gray-300 px-4 rounded">Filter</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
        <tr><th>#</th><th>Template</th><th>Sent At</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @foreach($history as $h)
            <tr class="border-t">
                <td class="p-2">{{ $h->id }}</td>
                <td class="p-2">{{ optional($h->template)->name }}</td>
                <td class="p-2">{{ $h->sent_at }}</td>
                <td class="p-2">
                    <a href="{{ route('mail-histories.show',$h) }}" class="text-blue-600">View</a>
                    <a href="{{ route('mail-histories.copy',$h) }}"
                       class="text-green-600 ml-2">Copy</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="mt-4">{{ $history->links() }}</div>
@endsection
