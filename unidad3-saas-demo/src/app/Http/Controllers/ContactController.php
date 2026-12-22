<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Support\Csv;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        abort_if(! auth()->user()->isOwner(), 403);

        $contact->delete();

        return back()->with('status', __('Contact deleted.'));
    }

    /**
     * Stream the tenant contacts as CSV.
     */
    public function export(): StreamedResponse
    {
        $contacts = Contact::orderBy('name')->get();
        $filename = 'contacts-'.now()->toDateString().'.csv';

        return response()->streamDownload(function () use ($contacts): void {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['name', 'email', 'phone', 'company', 'notes', 'created_at']);
            foreach ($contacts as $contact) {
                fputcsv($out, [
                    Csv::safe($contact->name),
                    Csv::safe($contact->email),
                    Csv::safe($contact->phone),
                    Csv::safe($contact->company),
                    Csv::safe($contact->notes),
                    $contact->created_at?->toIso8601String(),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
