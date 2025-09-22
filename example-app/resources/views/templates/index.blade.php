@extends('layouts.app')
@section('content')
    <div class="flex justify-between mb-4">
        <h1 class="text-2xl">Templates</h1>
        <div class="flex justify-between mb-4">
            <form method="GET" action="{{ route('templates.index') }}" class="flex">
                <input
                    name="search"
                    type="text"
                    value="{{ $search ?? '' }}"
                    placeholder="Search templates..."
                    class="border p-2"
                >
                <button type="submit" class="ml-2 bg-gray-300 px-4 rounded">Filter</button>
            </form>
            <a href="{{ route('templates.create') }}" class="bg-blue-500 text-white px-4 py-2 rounded ml-1">Add</a>
        </div>
    </div>
    <table class="w-full border-collapse">
        <thead class="bg-gray-100">
        <tr>
            <th class="p-2">Name</th>
            <th class="p-2">Subject</th>
            <th class="p-2">Actions</th>
        </tr>
        </thead>
        <tbody>
        @foreach($templates as $t)
            <tr class="border-t">

                <td class="p-2">{{ $t->name }}</td>
                <td class="p-2">{{ $t->subject }}</td>
                <td>
                    <a href="{{ route('templates.show',$t) }}" class="text-blue-600">View</a>
                    <a href="{{ route('templates.edit',$t) }}" class="text-yellow-600 ml-2">Edit</a>
                    <a href="{{ route('templates.copy', $t) }}" class="text-green-600 ml-2">Copy</a>
                    <form action="{{ route('templates.destroy',$t) }}" method="POST" class="inline">@csrf @method('DELETE')<button type="submit" class="text-red-600 ml-2">Delete</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $templates->links() }}</div>
@endsection
