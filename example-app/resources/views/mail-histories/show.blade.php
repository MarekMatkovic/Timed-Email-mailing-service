<!-- resources/views/mail-histories/show.blade.php -->
@extends('layouts.app')
@section('content')
    <div class="mb-4 flex justify-between items-center">
        <h1 class="text-2xl">History #{{ $history->id }}</h1>
        <a href="{{ route('mail-histories.copy', $history) }}"
           class="bg-green-500 text-white px-4 py-2 rounded">
            Copy to Schedule
        </a>
    </div>

    <ul class="list-disc ml-6 mb-4">
        <li><strong>Template:</strong> {{ optional($history->template)->name }}</li>
        <li><strong>Sent At:</strong> {{ $history->sent_at }}</li>
        <li><strong>Recipients:</strong>
            <ul class="list-disc ml-6">
                @foreach($history->recipients as $r)
                    <li>{{ $r->first_name }} {{ $r->last_name }} ({{ $r->email }})</li>
                @endforeach
            </ul>
        </li>
    </ul>

    <a href="{{ route('mail-histories.index') }}"
       class="bg-gray-500 text-white px-4 py-2 rounded">
        Back to History
    </a>
@endsection
