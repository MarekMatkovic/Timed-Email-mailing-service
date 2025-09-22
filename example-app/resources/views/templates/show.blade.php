<!-- resources/views/templates/show.blade.php -->
@extends('layouts.app')
@php use Illuminate\Support\Facades\Storage; @endphp
@section('content')
    <div class="mb-4 flex justify-between items-center">
        <h1 class="text-2xl">Template: {{ $template->name }}</h1>
        <div>
            <a href="{{ route('templates.copy', $template) }}"
               class="bg-green-500 text-white px-4 py-2 rounded mr-2">
                Copy
            </a>
            <a href="{{ route('templates.edit', $template) }}"
               class="bg-yellow-500 text-white px-4 py-2 rounded mr-2">
                Edit
            </a>
            <form action="{{ route('templates.destroy', $template) }}" method="POST" class="inline">
                @csrf @method('DELETE')
                <button class="bg-red-500 text-white px-4 py-2 rounded">Delete</button>
            </form>
        </div>
    </div>

    {{-- Subject --}}
    <div class="bg-white shadow rounded p-6 mb-6">
        <h2 class="text-lg font-semibold mb-2">Subject</h2>
        <p class="mb-4">{{ $template->subject }}</p>

        {{-- HTML Body --}}
        <h2 class="text-lg font-semibold mb-2">HTML Body</h2>
        <div class="prose max-w-none mb-4">
            {!! $template->body_html !!}
        </div>

        {{-- Plain Text --}}
        <h2 class="text-lg font-semibold mb-2">Plain Text Body</h2>
        <pre class="bg-gray-100 p-4 rounded overflow-x-auto mb-4">{{ $template->body_plain }}</pre>

        {{-- Attachments --}}
        <h2 class="text-lg font-semibold mb-2">Attachments</h2>
        @if(!empty($template->attachments) && count($template->attachments))
            <ul class="list-disc ml-6 mb-4">
                @foreach($template->attachments as $file)
                    <li>
                        <a href="{{ Storage::url($file) }}" target="_blank" class="text-blue-600">
                            {{ basename($file) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="italic text-gray-600 mb-4">No attachments.</p>
        @endif

        {{-- Back button --}}
        <a href="{{ route('templates.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded">
            Back to Templates
        </a>
    </div>
@endsection
