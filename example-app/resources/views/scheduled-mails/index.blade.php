@extends('layouts.app')
@section('content')
    <div class="flex justify-between mb-4">
        <h1 class="text-2xl">Scheduled Mails</h1>
        <a href="{{ route('scheduled-mails.create') }}" class="bg-blue-500 text-white px-4 py-2 rounded">New Schedule</a>
    </div>
    <table class="w-full border">
        <thead class="bg-gray-100"><tr>
            <th class="p-2">#</th>
            <th class="p-2">Template</th>
            <th class="p-2">Send At</th>
            <th class="p-2">Actions</th>
        </tr></thead>
        <tbody>
        @foreach($scheduled as $s)
            <tr class="border-t">
                <td class="p-2">{{ $s->id }}</td>
                <td class="p-2">{{ $s->template->name }}</td>
                <td class="p-2">{{ $s->send_at }}</td>
                <td class="p-2">
                    <a href="{{ route('scheduled-mails.show',$s) }}" class="text-blue-600">View</a>
                    <a href="{{ route('scheduled-mails.edit',$s) }}" class="text-yellow-600 ml-2">Edit</a>
                    <a href="{{ route('scheduled-mails.copy', $s) }}"
                       class="text-green-600 ml-2">
                        Copy
                    </a>
                    <form action="{{ route('scheduled-mails.destroy',$s) }}" method="POST" class="inline ml-2">
                        @csrf @method('DELETE')
                        <button class="text-red-600">Delete</button>
                    </form>
                    <a href="{{ route('scheduled-mails.send',$s) }}" class="text-green-600 ml-2">Send Now</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-4">{{ $scheduled->links() }}</div>
@endsection
