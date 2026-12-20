<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }} <span class="text-sm font-normal text-gray-500">— {{ $tenant->name }}</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <a href="{{ route('projects.index') }}" class="block bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center border-l-4 border-indigo-500 hover:shadow-md transition">
                    <div class="text-3xl font-semibold text-gray-800">{{ $projectsCount }}</div>
                    <div class="text-sm text-gray-500 mt-1">{{ __('Projects') }}</div>
                </a>
                <a href="{{ route('projects.index') }}" class="block bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center border-l-4 border-amber-400 hover:shadow-md transition">
                    <div class="text-3xl font-semibold text-gray-800">{{ $tasksCount }}</div>
                    <div class="text-sm text-gray-500 mt-1">{{ __('Tasks') }}</div>
                </a>
                <a href="{{ route('projects.index') }}" class="block bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center border-l-4 border-emerald-500 hover:shadow-md transition">
                    <div class="text-3xl font-semibold text-emerald-600">{{ $tasksDone }}</div>
                    <div class="text-sm text-gray-500 mt-1">{{ __('Completed') }}</div>
                </a>
                <a href="{{ route('contacts.index') }}" class="block bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center border-l-4 border-sky-500 hover:shadow-md transition">
                    <div class="text-3xl font-semibold text-indigo-600">{{ $contactsCount }}</div>
                    <div class="text-sm text-gray-500 mt-1">{{ __('Contacts') }}</div>
                </a>
            </div>

            @if ($myTasks->isNotEmpty())
                @php
                    $priorityStyles = [
                        'high' => 'bg-red-100 text-red-700',
                        'medium' => 'bg-amber-100 text-amber-700',
                        'low' => 'bg-gray-100 text-gray-600',
                    ];
                    $priorityLabels = ['high' => 'Alta', 'medium' => 'Media', 'low' => 'Baja'];
                @endphp
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Mis tareas pendientes') }}</h3>
                            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">{{ __('View all') }} →</a>
                        </div>
                        <ul class="mt-4 divide-y divide-gray-100">
                            @foreach ($myTasks as $task)
                                <li class="py-2 flex items-center justify-between gap-4">
                                    <div class="min-w-0">
                                        <span class="text-sm font-medium text-gray-800">{{ $task->title }}</span>
                                        <span class="text-xs text-gray-400">· {{ $task->project?->name }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $priorityStyles[$task->priority] ?? $priorityStyles['medium'] }}">
                                            {{ $priorityLabels[$task->priority] ?? 'Media' }}
                                        </span>
                                        @if ($task->due_date)
                                            <span class="text-xs {{ $task->due_date->lt(today()) && ! $task->is_done ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                                                {{ $task->due_date->format('Y-m-d') }}
                                            </span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($tasksCount > 0)
                @php
                    $completion = round($tasksDone / $tasksCount * 100);
                @endphp
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between text-sm text-gray-600">
                            <span>{{ __('Overall progress') }}</span>
                            <span>{{ $completion }}%</span>
                        </div>
                        <div class="mt-2 h-2 rounded bg-gray-200">
                            <div class="h-2 rounded bg-indigo-600" style="width: {{ $completion }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-gray-400">{{ $completion }}% de tareas completadas</p>
                    </div>
                </div>
            @endif

            @if ($projectsCount === 0 && $tasksCount === 0 && $contactsCount === 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('Welcome!') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Create your first project to start organizing tasks.') }}</p>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="{{ route('projects.index') }}"
                               class="inline-flex items-center px-5 py-3 bg-gray-800 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                                {{ __('Create your first project') }} →
                            </a>
                            <a href="{{ route('contacts.index') }}"
                               class="inline-flex items-center px-5 py-3 bg-white border border-gray-300 rounded-md font-semibold text-sm text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                                {{ __('Add a contact') }} →
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 flex flex-wrap gap-3">
                        <a href="{{ route('projects.index') }}"
                           class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                            {{ __('Go to projects') }} →
                        </a>
                        <a href="{{ route('contacts.index') }}"
                           class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition">
                            {{ __('Go to contacts') }} →
                        </a>
                    </div>
                </div>
            @endif

            @if ($projectsCount > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Recent projects') }}</h3>
                            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">{{ __('View all') }} →</a>
                        </div>
                        <ul class="mt-4 divide-y divide-gray-100">
                            @foreach ($recentProjects as $project)
                                @php $projectDone = $project->tasks->where('is_done', true)->count(); @endphp
                                <li class="py-2">
                                    <a href="{{ route('projects.index') }}" class="flex items-center justify-between gap-4 hover:text-indigo-600">
                                        <span class="text-sm font-medium text-gray-800 truncate">{{ $project->name }}</span>
                                        <span class="text-xs text-gray-400 shrink-0">{{ $projectDone }}/{{ $project->tasks->count() }} tareas</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
