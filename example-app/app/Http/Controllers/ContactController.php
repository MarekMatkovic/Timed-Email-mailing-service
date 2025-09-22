<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactController extends Controller
{
    // only show contacts belonging to the logged-in user
    public function index(Request $request)
    {
        $search = $request->input('search');

        $contacts = Contact::where('user_id', Auth::id())
            ->when($search, function($q, $search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name',  'like', "%{$search}%")
                    ->orWhere('email',      'like', "%{$search}%");
            })
            ->orderBy('last_name')
            ->paginate(15)
            ->appends(['search' => $search]);

        return view('contacts.index', compact('contacts', 'search'));
    }

    public function create()
    {
        return view('contacts.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:contacts,email',
            'formality'  => 'required|in:tykanie,vykanie',
            'salutation' => 'required|string|max:255',
        ]);

        // associate to current user
        $data['user_id'] = Auth::id();

        Contact::create($data);

        return redirect()->route('contacts.index');
    }

    public function show(Contact $contact)
    {
        // ensure user owns this contact
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        return view('contacts.show', compact('contact'));
    }

    public function edit(Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        return view('contacts.edit', compact('contact'));
    }

    public function update(Request $request, Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => "required|email|unique:contacts,email,{$contact->id}",
            'formality'  => 'required|in:tykanie,vykanie',
            'salutation' => 'required|string|max:255',
        ]);

        // keep the same user_id
        $data['user_id'] = Auth::id();

        $contact->update($data);

        return redirect()->route('contacts.index');
    }

    public function destroy(Contact $contact)
    {
        if ($contact->user_id !== Auth::id()) {
            abort(403);
        }
        $contact->delete();
        return redirect()->route('contacts.index');
    }
}
