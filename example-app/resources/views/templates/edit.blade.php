@extends('layouts.app')

@section('content')
    <h1 class="text-2xl mb-4">
        {{ isset($template) ? 'Edit Template' : 'New Template' }}
    </h1>

    <form
        action="{{ isset($template)
               ? route('templates.update', $template)
               : route('templates.store') }}"
        method="POST"
        enctype="multipart/form-data"     {{-- ← this is critical! --}}
        class="space-y-4"
    >
        @csrf
        @if(isset($template)) @method('PUT') @endif
        <input name="name" value="{{ old('name',$template->name) }}" class="border p-2 w-full">
        <input name="subject" value="{{ old('subject',$template->subject) }}" class="border p-2 w-full">
        <textarea name="body_html" class="border p-2 w-full">{{ old('body_html',$template->body_html) }}</textarea>
        <textarea name="body_plain" class="border p-2 w-full">{{ old('body_plain',$template->body_plain) }}</textarea>
        <div>
            <label class="block mb-1">Attachments (any file/image)</label>
            <input
                type="file"
                name="attachments[]"     {{-- ← name must end with [] --}}
                multiple
                class="border p-2 w-full"
            >
            @error('attachments.*')
            <p class="text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="bg-green-500 text-white px-4 py-2 rounded"
        >
            {{ isset($template) ? 'Update' : 'Save' }} Template
        </button>
    </form>
@endsection
