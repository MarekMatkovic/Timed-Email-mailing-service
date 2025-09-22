@extends('layouts.app')
@section('content')
    <h1 class="text-2xl mb-4">Scheduled Mail #{{ $scheduledMail->id }}</h1>
    <ul class="list-disc ml-6 mb-4">
        <li><strong>Template:</strong> {{ $scheduledMail->template->name }}</li>
        <li><strong>Send At:</strong> {{ $scheduledMail->send_at }}</li>
        <li><strong>Recipients:</strong>
            <ul class="list-disc ml-6">
                @foreach($scheduledMail->recipients as $r)
                    <li>{{ $r->first_name }} {{ $r->last_name }} ({{ $r->email }})</li>
                @endforeach
            </ul>
        </li>
    </ul>
    <a href="{{ route('scheduled-mails.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded">Back</a>
    <a href="{{ route('scheduled-mails.copy', $scheduledMail) }}"
       class="bg-green-500 text-white px-4 py-2 rounded ml-2">
        Copy
    </a>
    <a href="{{ route('scheduled-mails.send',$scheduledMail) }}" class="bg-green-500 text-white px-4 py-2 rounded ml-2">Send Now</a>
@endsection
