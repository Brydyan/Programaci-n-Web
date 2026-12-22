<div class="space-y-6">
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
                    <span class="text-sm font-normal text-gray-500">({{ $contacts->total() }})</span>
                </h3>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
                    <div class="w-full sm:w-72">
                        <x-text-input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            class="w-full"
                            placeholder="{{ __('Search by name, email, company...') }}"
                        />
                    </div>
                    <a href="{{ route('contacts.export') }}"
                       class="inline-flex items-center justify-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                        Exportar CSV
                    </a>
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
                                @php
                                    $initial = mb_strtoupper(mb_substr($contact->name, 0, 1));
                                    $avatarTone = match (true) {
                                        $initial >= 'A' && $initial <= 'G' => 'bg-indigo-100 text-indigo-700',
                                        $initial >= 'H' && $initial <= 'N' => 'bg-emerald-100 text-emerald-700',
                                        default => 'bg-amber-100 text-amber-700',
                                    };
                                    $initials = collect(explode(' ', $contact->name))->filter()->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->take(2)->implode('');
                                @endphp
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center text-sm font-semibold {{ $avatarTone }}" aria-hidden="true">{{ $initials }}</div>
                                    <div class="space-y-1 min-w-0">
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
                                            <span class="inline-flex items-center gap-1" x-data="{ copied: false }">
                                                <a href="mailto:{{ $contact->email }}" class="hover:text-indigo-600">
                                                    {{ $contact->email }}
                                                </a>
                                                <button type="button" class="text-gray-400 hover:text-gray-600"
                                                        x-on:click="navigator.clipboard?.writeText($el.dataset.copy).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                                        data-copy="{{ $contact->email }}"
                                                        x-bind:aria-label="copied ? 'Email copied' : 'Copy email'">
                                                    <svg x-show="! copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.124-.08M15.75 7.5v-1.5A2.25 2.25 0 0013.5 3.75h-3a2.25 2.25 0 00-2.25 2.25v1.5m10.5 3v9a2.25 2.25 0 01-2.25 2.25h-8.5a2.25 2.25 0 01-2.25-2.25v-9a2.25 2.25 0 012.25-2.25h8.5a2.25 2.25 0 012.25 2.25z" />
                                                    </svg>
                                                    <svg x-show="copied" style="display: none" class="h-4 w-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                </button>
                                            </span>
                                        @endif
                                        @if ($contact->phone)
                                            <span class="inline-flex items-center gap-1" x-data="{ copied: false }">
                                                <a href="tel:{{ $contact->phone }}" class="hover:text-indigo-600">
                                                    {{ $contact->phone }}
                                                </a>
                                                <button type="button" class="text-gray-400 hover:text-gray-600"
                                                        x-on:click="navigator.clipboard?.writeText($el.dataset.copy).then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                                        data-copy="{{ $contact->phone }}"
                                                        x-bind:aria-label="copied ? 'Phone copied' : 'Copy phone'">
                                                    <svg x-show="! copied" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.124-.08M15.75 7.5v-1.5A2.25 2.25 0 0013.5 3.75h-3a2.25 2.25 0 00-2.25 2.25v1.5m10.5 3v9a2.25 2.25 0 01-2.25 2.25h-8.5a2.25 2.25 0 01-2.25-2.25v-9a2.25 2.25 0 012.25-2.25h8.5a2.25 2.25 0 012.25 2.25z" />
                                                    </svg>
                                                    <svg x-show="copied" style="display: none" class="h-4 w-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                </button>
                                            </span>
                                        @endif
                                    </div>

                                    @if ($contact->notes)
                                        <p class="text-sm text-gray-500 mt-1">{{ $contact->notes }}</p>
                                    @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <x-secondary-button type="button" wire:click="startEdit({{ $contact->id }})">
                                        {{ __('Edit') }}
                                    </x-secondary-button>
                                    @if (auth()->user()->isOwner())
                                        <x-danger-button
                                            type="button"
                                            wire:click="deleteContact({{ $contact->id }})"
                                            wire:confirm="{{ __('Delete this contact?') }}"
                                        >
                                            {{ __('Delete') }}
                                        </x-danger-button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    @if ($search !== '')
                        <div class="py-6 text-center text-sm text-gray-500 space-y-3">
                            <p>Sin resultados para '{{ $search }}'</p>
                            <x-secondary-button type="button" wire:click="$set('search', '')">
                                Limpiar búsqueda
                            </x-secondary-button>
                        </div>
                    @else
                        <div class="py-6 text-center text-sm text-gray-500">
                            {{ __('No contacts yet. Add your first contact above.') }}
                        </div>
                    @endif
                @endforelse
            </div>

            @if ($contacts->total() > 0)
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                    <p class="text-sm text-gray-500">
                        Mostrando {{ $contacts->firstItem() }}–{{ $contacts->lastItem() }} de {{ $contacts->total() }}
                    </p>
                    <div>{{ $contacts->links() }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
