<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Projects') }} <span class="text-sm font-normal text-gray-500">— {{ $tenant->name }}</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('projects.export') }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                    Exportar CSV
                </a>
                <x-primary-button type="button" x-data x-on:click="$dispatch('open-modal', 'create-project')">
                    + Nuevo proyecto
                </x-primary-button>
            </div>

            <x-modal name="create-project" focusable>
                <form method="POST" action="{{ route('projects.store') }}" class="p-6 space-y-4">
                    @csrf
                    <h2 class="text-lg font-medium text-gray-900">{{ __('New project') }}</h2>

                    <div>
                        <x-input-label for="name" :value="__('Name')" />
                        <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" placeholder="{{ __('Name') }}" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="description" :value="__('Description (optional)')" />
                        <x-text-input id="description" class="block mt-1 w-full" type="text" name="description" placeholder="{{ __('Description (optional)') }}" />
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <div class="flex justify-end gap-2">
                        <x-secondary-button type="button" x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                        <x-primary-button>{{ __('Create project') }}</x-primary-button>
                    </div>
                </form>
            </x-modal>

            @forelse ($projects as $project)
                @php
                    $doneCount = $project->tasks->where('is_done', true)->count();
                    $totalCount = $project->tasks->count();
                    $progress = $totalCount > 0 ? round($doneCount / $totalCount * 100) : 0;
                @endphp
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6" x-data="{ editing: false, open: {{ $loop->first ? 'true' : 'false' }} }">
                        <div class="flex items-start justify-between gap-4">
                            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex flex-1 min-w-0 items-start gap-3 text-left">
                                <svg x-bind:class="open ? 'rotate-90' : ''" class="mt-1 h-4 w-4 shrink-0 text-gray-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-lg font-semibold text-gray-900 truncate">{{ $project->name }}</span>
                                    <span class="mt-2 block w-40 max-w-full">
                                        <span class="block h-1 rounded bg-gray-200">
                                            <span class="block h-1 rounded bg-indigo-600" style="width: {{ $progress }}%"></span>
                                        </span>
                                        <span class="mt-1 block text-xs text-gray-400">{{ $doneCount }}/{{ $totalCount }} tareas</span>
                                    </span>
                                </span>
                            </button>

                            <div class="flex items-center gap-2 shrink-0">
                                <x-secondary-button type="button" @click="editing = ! editing; if (editing) open = true" x-text="editing ? '{{ __('Cancel') }}' : '{{ __('Edit') }}'" />
                                @if (auth()->user()->isOwner())
                                    <form method="POST" action="{{ route('projects.destroy', $project) }}"
                                          data-confirm-message="¿Eliminar '{{ $project->name }}' y sus {{ $project->tasks->count() }} tarea(s)?"
                                          x-on:submit.prevent="confirm($el.dataset.confirmMessage) && $el.submit()">
                                        @csrf
                                        @method('DELETE')
                                        <x-danger-button>{{ __('Delete') }}</x-danger-button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if ($project->description)
                            <p class="mt-1 text-sm text-gray-500">{{ $project->description }}</p>
                        @endif

                        <div x-show="open">
                            <form x-show="editing" style="display: none" method="POST" action="{{ route('projects.update', $project) }}" class="mt-2 flex flex-col sm:flex-row gap-3">
                                @csrf
                                @method('PATCH')
                                <x-text-input class="flex-1" type="text" name="name" :value="$project->name" required />
                                <x-text-input class="flex-1" type="text" name="description" :value="$project->description" placeholder="{{ __('Description') }}" />
                                <x-primary-button>{{ __('Save') }}</x-primary-button>
                            </form>

                            <livewire:task-list :project="$project" :key="'tasks-'.$project->id" />
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-500">{{ __('No projects yet. Create your first one.') }}</div>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>
