@php
    $priorityStyles = [
        'high' => 'bg-red-100 text-red-700',
        'medium' => 'bg-amber-100 text-amber-700',
        'low' => 'bg-gray-100 text-gray-600',
    ];
    $priorityLabels = ['high' => 'Alta', 'medium' => 'Media', 'low' => 'Baja'];
@endphp
<div>
    <ul class="mt-4 divide-y divide-gray-100">
        @forelse ($tasks as $task)
            <li class="py-2" wire:key="task-{{ $task->id }}">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                        <button type="button" wire:click="toggle({{ $task->id }})" class="flex items-center gap-3 text-left"
                                aria-pressed="{{ $task->is_done ? 'true' : 'false' }}"
                                title="{{ $task->is_done ? __('Mark as pending') : __('Mark as done') }}">
                            <span class="text-gray-400 hover:text-indigo-600">
                                @if ($task->is_done) ✔ @else ○ @endif
                            </span>
                            <span class="{{ $task->is_done ? 'line-through text-gray-400' : 'text-gray-800' }}">
                                {{ $task->title }}
                            </span>
                        </button>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $priorityStyles[$task->priority] ?? $priorityStyles['medium'] }}">
                            {{ $priorityLabels[$task->priority] ?? 'Media' }}
                        </span>
                        @if ($task->due_date)
                            <span class="text-xs {{ $task->due_date->lt(today()) && ! $task->is_done ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                                {{ $task->due_date->format('Y-m-d') }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        @if ($task->assignedUser)
                            <span class="text-xs text-gray-400">{{ $task->assignedUser->name }}</span>
                        @endif
                        <x-secondary-button type="button" wire:click="startEdit({{ $task->id }})">{{ __('Edit') }}</x-secondary-button>
                        <x-danger-button type="button" wire:click="deleteTask({{ $task->id }})" wire:confirm="{{ __('Delete this task?') }}">{{ __('Delete') }}</x-danger-button>
                    </div>
                </div>
                @if ($editingId === $task->id)
                    <form wire:submit="saveEdit" class="mt-2 space-y-3">
                        <x-text-input class="w-full" type="text" wire:model="editingTitle" required />
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="editing_assigned_to_{{$task->id}}" :value="__('Asignado a')" />
                                <select id="editing_assigned_to_{{$task->id}}" wire:model="editingAssignedTo" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Sin asignar</option>
                                    @foreach ($tenantUsers as $tenantUser)
                                        <option value="{{ $tenantUser->id }}">{{ $tenantUser->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('editingAssignedTo')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="editing_due_date_{{$task->id}}" :value="__('Fecha límite')" />
                                <x-text-input id="editing_due_date_{{$task->id}}" class="block mt-1 w-full" type="date" wire:model="editingDueDate" />
                                <x-input-error :messages="$errors->get('editingDueDate')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="editing_priority_{{$task->id}}" :value="__('Prioridad')" />
                                <select id="editing_priority_{{$task->id}}" wire:model="editingPriority" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="low">Baja</option>
                                    <option value="medium">Media</option>
                                    <option value="high">Alta</option>
                                </select>
                                <x-input-error :messages="$errors->get('editingPriority')" class="mt-1" />
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-primary-button wire:target="saveEdit" wire:loading.attr="disabled" wire:loading.class="opacity-50">{{ __('Save') }}</x-primary-button>
                            <x-secondary-button type="button" wire:click="cancelEdit">{{ __('Cancel') }}</x-secondary-button>
                        </div>
                    </form>
                @endif
            </li>
        @empty
            <li class="py-2 text-sm text-gray-400">{{ __('No tasks yet.') }}</li>
        @endforelse
    </ul>

    <form wire:submit="addTask" class="mt-4 flex gap-3">
        <x-text-input class="flex-1" type="text" wire:model="title" placeholder="{{ __('New task…') }}" required />
        <x-primary-button wire:target="addTask" wire:loading.attr="disabled" wire:loading.class="opacity-50">{{ __('Add task') }}</x-primary-button>
    </form>
</div>
