<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request, TenantManager $tenancy): View|RedirectResponse
    {
        $tenant = $tenancy->tenant() ?? $request->user()?->tenant;

        if (! $tenant) {
            return redirect('/');
        }

        if (! $tenancy->tenant()) {
            return redirect()->to($tenant->url($request, '/contacts'));
        }

        return view('contacts.index', [
            'tenant' => $tenant,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Contact::create($data);

        return back()->with('status', __('Contact created.'));
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $contact->update($data);

        return back()->with('status', __('Contact updated.'));
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return back()->with('status', __('Contact deleted.'));
    }
}
