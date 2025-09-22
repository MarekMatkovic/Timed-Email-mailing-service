<?php
namespace App\Http\Controllers;

use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $templates = Template::where('user_id', Auth::id())
            ->when($search, function($q, $search) {
                $q->where('name',    'like', "%{$search}%")
                    ->orWhere('subject','like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->appends(['search' => $search]);

        return view('templates.index', compact('templates', 'search'));
    }


    public function create()
    {
        return view('templates.create');
    }

    public function store(Request $request)
    {

        $data = $request->validate([
            'name'        => 'required|string',
            'subject'     => 'required|string',
            'body_html'   => 'nullable|string',
            'body_plain'  => 'nullable|string',
            // allow this field to be entirely absent
            'attachments'   => 'sometimes|array',
            // only run file validation on items that exist
            'attachments.*' => 'sometimes|file|max:5120',
        ]);
        $data['attachments'] = collect($request->file('attachments'))
            ->map(fn($f) => $f->store('attachments', 'public'))
            ->toArray();


        // tie it to the logged-in user
        $data['user_id'] = Auth::id();

        Template::create($data);

        return redirect()->route('templates.index');
    }

    public function show(Template $template)
    {
        if ($template->user_id !== Auth::id()) {
            abort(403);
        }           return view('templates.show', compact('template'));
    }

    public function edit(Template $template)
    {
        if ($template->user_id !== Auth::id()) {
            abort(403);
        }        return view('templates.edit', compact('template'));
    }

    public function update(Request $request, Template $template)
    {
        if ($template->user_id !== Auth::id()) {
            abort(403);
        }
        $data = $request->validate([
            'name'        => 'required|string',
            'subject'     => 'required|string',
            'body_html'   => 'nullable|string',
            'body_plain'  => 'nullable|string',
            // allow this field to be entirely absent
            'attachments'   => 'sometimes|array',
            // only run file validation on items that exist
            'attachments.*' => 'sometimes|file|max:5120',
        ]);
        $data['attachments'] = collect($request->file('attachments'))
            ->map(fn($f) => $f->store('attachments', 'public'))
            ->toArray();

        // keep ownership unchanged (or re-assign if you prefer)
        $data['user_id'] = Auth::id();

        $template->update($data);

        return redirect()->route('templates.index');
    }

    public function destroy(Template $template)
    {
        // 1) delete files from disk
        if (is_array($template->attachments)) {
            foreach ($template->attachments as $path) {
                Storage::disk('public')->delete($path);
            }
        }

        // 2) delete the DB record
        $template->delete();

        return redirect()
            ->route('templates.index')
            ->with('success','Template and attachments removed.');
    }
    public function copy(Template $template)
    {
        // ensure only owner can copy
        if ($template->user_id !== Auth::id()) {
            abort(403);
        }

        // replicate the template record (excluding PK & timestamps)
        $new = $template->replicate();
        // give it a distinct name
        $new->name = $template->name . ' (Copy)';
        // associate current user
        $new->user_id = Auth::id();
        // save as new row
        $new->save();

        // redirect to edit so the user can tweak before saving finally
        return redirect()
            ->route('templates.edit', $new)
            ->with('success','Template copied — feel free to customize it now.');
    }
}
