<div class="space-y-6">
    @if (session('contact_status'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            {{ session('contact_status') }}
        </div>
    @endif

    <!-- Formulario de creación de contacto -->
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <form wire:submit="save" class="p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900">{{ __('New contact') }}</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="contact_name" :value="__('Name')" />
                    <x-text-input id="contact_name" class="block mt-1 w-full" type="text" wire:model="name" placeholder="{{ __('Full name') }}" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="contact_email" :value="__('Email')" />
                    <x-text-input id="contact_email" class="block mt-1 w-full" type="email" wire:model="email" placeholder="correo@empresa.com" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="contact_phone" :value="__('Phone')" />
                    <x-text-input id="contact_phone" class="block mt-1 w-full" type="text" wire:model="phone" placeholder="+51 999 888 777" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="contact_company" :value="__('Company')" />
                    <x-text-input id="contact_company" class="block mt-1 w-full" type="text" wire:model="company" placeholder="{{ __('Company or role') }}" />
                    <x-input-error :messages="$errors->get('company')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="contact_notes" :value="__('Notes')" />
                <textarea
                    id="contact_notes"
                    wire:model="notes"
                    rows="2"
                    placeholder="{{ __('Additional notes...') }}"
                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                ></textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
            </div>

            <div class="flex justify-end">
                <x-primary-button>{{ __('Add contact') }}</x-primary-button>
            </div>
        </form>
    </div>

    <!-- Buscador y listado de contactos -->
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h3 class="text-lg font-semibold text-gray-900">
                    {{ __('Directory') }}
                    <span class="text-sm font-normal text-gray-500">({{ $contacts->count() }})</span>
                </h3>

                <div class="w-full sm:w-72">
                    <x-text-input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        class="w-full"
                        placeholder="{{ __('Search by name, email, company...') }}"
                    />
                </div>
            </div>

            <div class="divide-y divide-gray-100">
                @forelse ($contacts as $contact)
                    <div class="py-4" wire:key="contact-{{ $contact->id }}">
                        @if ($editingId === $contact->id)
                            <form wire:submit="updateContact" class="space-y-3 bg-gray-50 p-4 rounded-lg">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <x-input-label :value="__('Name')" />
                                        <x-text-input class="block mt-1 w-full" type="text" wire:model="editingName" required />
                                        <x-input-error :messages="$errors->get('editingName')" class="mt-1" />
                                    </div>
                                    <div>
                                        <x-input-label :value="__('Email')" />
                                        <x-text-input class="block mt-1 w-full" type="email" wire:model="editingEmail" />
                                        <x-input-error :messages="$errors->get('editingEmail')" class="mt-1" />
                                    </div>
                                    <div>
                                        <x-input-label :value="__('Phone')" />
                                        <x-text-input class="block mt-1 w-full" type="text" wire:model="editingPhone" />
                                        <x-input-error :messages="$errors->get('editingPhone')" class="mt-1" />
                                    </div>
                                    <div>
                                        <x-input-label :value="__('Company')" />
                                        <x-text-input class="block mt-1 w-full" type="text" wire:model="editingCompany" />
                                        <x-input-error :messages="$errors->get('editingCompany')" class="mt-1" />
                                    </div>
                                </div>

                                <div>
                                    <x-input-label :value="__('Notes')" />
                                    <textarea
                                        wire:model="editingNotes"
                                        rows="2"
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    ></textarea>
                                    <x-input-error :messages="$errors->get('editingNotes')" class="mt-1" />
                                </div>

                                <div class="flex items-center gap-2 justify-end">
                                    <x-secondary-button type="button" wire:click="cancelEdit">{{ __('Cancel') }}</x-secondary-button>
                                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                                </div>
                            </form>
                        @else
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-gray-900">{{ $contact->name }}</span>
                                        @if ($contact->company)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">
                                                {{ $contact->company }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-600">
                                        @if ($contact->email)
                                            <a href="mailto:{{ $contact->email }}" class="hover:text-indigo-600">
                                                {{ $contact->email }}
                                            </a>
                                        @endif
                                        @if ($contact->phone)
                                            <a href="tel:{{ $contact->phone }}" class="hover:text-indigo-600">
                                                {{ $contact->phone }}
                                            </a>
                                        @endif
                                    </div>

                                    @if ($contact->notes)
                                        <p class="text-sm text-gray-500 mt-1">{{ $contact->notes }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <x-secondary-button type="button" wire:click="startEdit({{ $contact->id }})">
                                        {{ __('Edit') }}
                                    </x-secondary-button>
                                    <x-danger-button
                                        type="button"
                                        wire:click="deleteContact({{ $contact->id }})"
                                        wire:confirm="{{ __('Delete this contact?') }}"
                                    >
                                        {{ __('Delete') }}
                                    </x-danger-button>
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-gray-500">
                        {{ $search !== '' ? __('No contacts match your search.') : __('No contacts yet. Add your first contact above.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
