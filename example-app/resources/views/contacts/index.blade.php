@extends('layouts.app')
@section('content')
    <div class="flex justify-between mb-4">
        <h1 class="text-2xl">Contacts</h1>
        <div class="flex justify-between mb-4">
            <form method="GET" action="{{ route('contacts.index') }}" class="flex">
                <input
                    name="search"
                    type="text"
                    value="{{ $search ?? '' }}"
                    placeholder="Search contacts..."
                    class="border p-2"
                >
                <button type="submit" class="ml-2 bg-gray-300 px-4 rounded">Filter</button>
            </form>
            <a href="{{ route('contacts.create') }}" class="bg-blue-500 text-white px-4 py-2 rounded ml-1">Add</a>
        </div>

    </div>
    <table class="w-full border-collapse">
        <thead>
        <tr class="bg-gray-100">
            <th class="p-2">Name</th>
            <th class="p-2">Email</th>
            <th class="p-2">Formality</th>
            <th class="p-2">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($contacts as $contact)
            <tr class="border-t">
                <td class="p-2">{{ $contact->first_name }} {{ $contact->last_name }}</td>
                <td class="p-2">{{ $contact->email }}</td>
                <td class="p-2">{{ $contact->formality }}</td>
                <td class="p-2">
                    <a href="{{ route('contacts.show', $contact) }}" class="text-blue-600">View</a>
                    <a href="{{ route('contacts.edit', $contact) }}" class="text-yellow-600 ml-2">Edit</a>
                    <form action="{{ route('contacts.destroy', $contact) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 ml-2">Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-4">
        {{ $contacts->links() }}
    </div>
@endsection
