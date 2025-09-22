@extends('layouts.app')
@section('content')
    <h1 class="text-2xl mb-4">Contact Details</h1>
    <ul class="space-y-2">
        <li><strong>Name:</strong> {{ $contact->first_name }} {{ $contact->last_name }}</li>
        <li><strong>Email:</strong> {{ $contact->email }}</li>
        <li><strong>Formality:</strong> {{ $contact->formality }}</li>
        <li><strong>Salutation:</strong> {{ $contact->salutation }}</li>
    </ul>
    <a href="{{ route('contacts.index') }}" class="mt-4 inline-block text-blue-600">Back to list</a>
@endsection
