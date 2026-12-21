<?php

namespace App\Livewire;

use App\Models\Contact;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Component;
use Livewire\WithPagination;

class ContactForm extends Component
{
    use WithPagination;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $company = '';

    public string $notes = '';

    public string $search = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public string $editingEmail = '';

    public string $editingPhone = '';

    public string $editingCompany = '';

    public string $editingNotes = '';

    public function save(): void
    {
        $this->resetPage();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Contact::create([
            'name' => $data['name'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'company' => $data['company'] ?: null,
            'notes' => $data['notes'] ?: null,
        ]);

        $this->reset(['name', 'email', 'phone', 'company', 'notes']);
        $this->dispatch('toast', message: __('Contact created.'), type: 'success');
    }

    public function startEdit(int $contactId): void
    {
        $contact = Contact::findOrFail($contactId);

        $this->editingId = $contact->id;
        $this->editingName = $contact->name;
        $this->editingEmail = $contact->email ?? '';
        $this->editingPhone = $contact->phone ?? '';
        $this->editingCompany = $contact->company ?? '';
        $this->editingNotes = $contact->notes ?? '';
    }

    public function updateContact(): void
    {
        $data = $this->validate([
            'editingName' => ['required', 'string', 'max:255'],
            'editingEmail' => ['nullable', 'email', 'max:255'],
            'editingPhone' => ['nullable', 'string', 'max:50'],
            'editingCompany' => ['nullable', 'string', 'max:255'],
            'editingNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        Contact::findOrFail($this->editingId)->update([
            'name' => $data['editingName'],
            'email' => $data['editingEmail'] ?: null,
            'phone' => $data['editingPhone'] ?: null,
            'company' => $data['editingCompany'] ?: null,
            'notes' => $data['editingNotes'] ?: null,
        ]);

        $this->cancelEdit();
        $this->dispatch('toast', message: __('Contact updated.'), type: 'success');
    }

    public function cancelEdit(): void
    {
        $this->reset([
            'editingId',
            'editingName',
            'editingEmail',
            'editingPhone',
            'editingCompany',
            'editingNotes',
        ]);
        $this->resetValidation();
    }

    public function deleteContact(int $contactId): void
    {
        throw_if(! auth()->user()->isOwner(), AuthorizationException::class);

        $this->resetPage();

        Contact::findOrFail($contactId)->delete();

        if ($this->editingId === $contactId) {
            $this->cancelEdit();
        }

        $this->dispatch('toast', message: __('Contact deleted.'), type: 'success');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $contacts = Contact::query()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('company', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(15);

        return view('livewire.contact-form', [
            'contacts' => $contacts,
        ]);
    }
}
