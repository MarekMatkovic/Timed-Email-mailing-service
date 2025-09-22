<?php
namespace App\Http\Controllers;

use App\Models\MailHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\ScheduledMail;



class MailHistoryController extends Controller {
    public function index(Request $request)
    {
        $search = $request->input('search');

        $history = MailHistory::where('user_id', Auth::id())
            ->when($search, function($q, $search) {
                // filter by template name or recipient email
                $q->whereHas('template', fn($q1) =>
                $q1->where('name','like',"%{$search}%")
                )
                    ->orWhereHas('recipients', fn($q2) =>
                    $q2->where('email','like',"%{$search}%")
                    );
            })
            ->orderBy('sent_at','desc')
            ->paginate(15)
            ->appends(['search'=>$search]);

        return view('mail-histories.index', compact('history','search'));
    }
    public function show($id)
    {
        // Load via the authenticated user, so only their own records are returned
        $history = Auth::user()
            ->mailHistory()
            ->with('template','recipients')
            ->findOrFail($id);

        return view('mail-histories.show', compact('history'));
    }

    public function copy(MailHistory $history)
    {
        if($history->user_id !== Auth::id()) abort(403);

        // create a new ScheduledMail from this history
        $new = ScheduledMail::create([
            'user_id'     => Auth::id(),
            'template_id' => $history->template_id,
            'send_at'     => now(),           // default to now; user can edit
        ]);

        // copy recipients
        $new->recipients()->sync($history->recipients->pluck('id')->toArray());

        // redirect into edit form
        return redirect()
            ->route('scheduled-mails.edit', $new)
            ->with('success','Copied from history – adjust send time or recipients now.');
    }
}
