@extends('layouts.app')

@section('content')
    <h1 class="text-2xl mb-4">Schedule New Mail</h1>

    <form action="{{ route('scheduled-mails.store') }}" method="POST" class="space-y-4">
        @csrf

        {{-- Template selector --}}
        <div>
            <label class="block mb-2 font-semibold">Template</label>
            <select name="template_id" class="border p-2 w-full">
                @foreach($templates as $t)
                    <option value="{{ $t->id }}" {{ old('template_id') == $t->id ? 'selected' : '' }}>
                        {{ $t->name }}
                    </option>
                @endforeach
            </select>
            @error('template_id') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Send At --}}
        <div>
            <label class="block mb-2 font-semibold">When to send</label>
            <input
                type="datetime-local"
                name="send_at"
                class="border p-2 w-full"
                value="{{ old('send_at') }}"
            >
            @error('send_at') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Recipients multi-select --}}
        <div>
            <label class="block mb-2 font-semibold">Recipients (use Ctrl/Cmd + click to select multiple)</label>
            <select
                name="recipients[]"
                multiple
                size="10"
                class="border p-2 w-full h-auto"
            >
                @foreach($contacts as $c)
                    <option
                        value="{{ $c->id }}"
                        {{ in_array($c->id, old('recipients', [])) ? 'selected' : '' }}
                    >
                        {{ $c->first_name }} {{ $c->last_name }} ({{ $c->email }})
                    </option>
                @endforeach
            </select>
            @error('recipients')   <p class="text-red-600">{{ $message }}</p> @enderror
            @error('recipients.*') <p class="text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">
            Schedule Mail
        </button>
    </form>
@endsection
