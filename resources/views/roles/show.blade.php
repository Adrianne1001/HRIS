<x-app-layout>
    <x-slot name="header">
        <div class="header-row-between">
            <div class="header-row">
                <a href="{{ route('roles.index') }}" class="back-link">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h2 class="header-title">
                    {{ __('Role Details') }}
                </h2>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('roles.edit', $role) }}" class="btn-ghost">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="page-container">
        <div class="page-content-md">
            {{-- Success Message --}}
            @if (session('success'))
                <div class="alert-success" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            {{-- Role Information --}}
            <div class="card">
                <div class="card-body">
                    <h3 class="section-title">
                        <svg class="w-5 h-5 inline-block mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        Role Information
                    </h3>

                    <dl class="detail-list">
                        <div>
                            <dt class="detail-term">Name</dt>
                            <dd class="detail-value">{{ $role->name }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Permissions --}}
            <div class="card">
                <div class="card-body">
                    <h3 class="section-title">
                        <svg class="w-5 h-5 inline-block mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Permissions
                    </h3>

                    @if($role->permissions->isEmpty())
                        <p class="empty-state-text">No permissions assigned to this role.</p>
                    @else
                        <div class="form-grid-3">
                            @foreach($role->permissions as $permission)
                                <span class="badge badge-info">{{ $permission->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
