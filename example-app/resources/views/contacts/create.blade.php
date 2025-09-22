@extends('layouts.app')
@section('content')
    <h1 class="text-2xl mb-4">Add Contact</h1>
    <form action="{{ route('contacts.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label>First Name</label>
            <input type="text" name="first_name" class="border p-2 w-full" value="{{ old('first_name') }}">
        </div>
        <div>
            <label>Last Name</label>
            <input type="text" name="last_name" class="border p-2 w-full" value="{{ old('last_name') }}">
        </div>
        <div>
            <label>Email</label>
            <input type="email" name="email" class="border p-2 w-full" value="{{ old('email') }}">
        </div>
        <div>
            <label>Formality</label>
            <select name="formality" class="border p-2 w-full">
                <option value="tykanie" {{ old('formality')=='tykanie'?'selected':'' }}>tykanie</option>
                <option value="vykanie" {{ old('formality')=='vykanie'?'selected':'' }}>vykanie</option>
            </select>
        </div>
        <div>
            <label>Salutation</label>
            <input type="text" name="salutation" class="border p-2 w-full" value="{{ old('salutation') }}">
        </div>
        <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">Save</button>
    </form>
@endsection
