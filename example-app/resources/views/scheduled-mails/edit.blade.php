<!-- resources/views/scheduled-mails/edit.blade.php -->
@extends('layouts.app')

@section('content')
    <h1 class="text-2xl mb-4">Edit Scheduled Mail #{{ $scheduledMail->id }}</h1>

    <form action="{{ route('scheduled-mails.update', $scheduledMail) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        {{-- Template selector --}}
        <div>
            <label class="block mb-2">Template</label>
            <select name="template_id" class="border p-2 w-full">
                @foreach($templates as $t)
                    <option value="{{ $t->id }}"
                        {{ old('template_id', $scheduledMail->template_id) == $t->id ? 'selected' : '' }}>
                        {{ $t->name }}
                    </option>
                @endforeach
            </select>
            @error('template_id') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Send At --}}
        <div>
            <label class="block mb-2">Send At</label>
            <input
                type="datetime-local"
                name="send_at"
                class="border p-2 w-full"
                value="{{ old('send_at', \Carbon\Carbon::parse($scheduledMail->send_at)->format('Y-m-d\TH:i')) }}"
            >
            @error('send_at') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block mb-2">Recipients (pick as many as you like)</label>
            @php
                $selected = old('recipients', $scheduledMail->recipients->pluck('id')->toArray());
            @endphp
            @foreach($contacts as $contact)
                <label class="flex items-center mb-1">
                    <input
                        type="checkbox"
                        name="recipients[]"
                        value="{{ $contact->id }}"
                        {{ in_array($contact->id, $selected) ? 'checked' : '' }}
                        class="mr-2"
                    >
                    {{ $contact->first_name }} {{ $contact->last_name }} ({{ $contact->email }})
                </label>
            @endforeach
            @error('recipients')   <p class="text-red-600">{{ $message }}</p> @enderror
            @error('recipients.*') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">
            Update Schedule
        </button>
    </form>
@endsection
