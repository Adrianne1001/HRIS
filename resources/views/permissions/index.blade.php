<x-app-layout>
    <x-slot name="header">
        <h2 class="header-title">
            {{ __('Permissions') }}
        </h2>
    </x-slot>

    <div class="page-container">
        <div class="page-content">
            {{-- Success Message --}}
            @if (session('success'))
                <div class="alert-success" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            {{-- Filters --}}
            <div class="card mb-6">
                <div class="card-body">
                    <form method="GET" action="{{ route('permissions.index') }}" class="filter-bar">
                        {{-- Search --}}
                        <div class="flex-1 lg:max-w-xs">
                            <x-input-label for="search" :value="__('Search')" />
                            <x-text-input id="search" name="search" type="text"
                                :value="request('search')" placeholder="Permission name..." />
                        </div>

                        {{-- Filter & Clear Buttons --}}
                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn-filter">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                </svg>
                                Filter
                            </button>
                            @if(request()->hasAny(['search']))
                                <a href="{{ route('permissions.index') }}" class="btn-secondary">
                                    Clear
                                </a>
                            @endif
                        </div>

                        {{-- Spacer --}}
                        <div class="hidden lg:block flex-1"></div>

                        {{-- New Permission Button --}}
                        <a href="{{ route('permissions.create') }}" class="btn-primary">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            New Permission
                        </a>
                    </form>
                </div>
            </div>

            {{-- Permissions Table --}}
            <div class="card">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead class="table-header">
                            <tr>
                                <th scope="col" class="table-th">Name</th>
                                <th scope="col" class="table-th">Roles</th>
                                <th scope="col" class="table-th">Type</th>
                                <th scope="col" class="table-th-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($permissions as $permission)
                                <tr class="table-row">
                                    <td class="table-cell">
                                        <span class="table-cell-text">{{ $permission->name }}</span>
                                    </td>
                                    <td class="table-cell">
                                        <span class="badge badge-info">{{ $permission->roles_count }}</span>
                                    </td>
                                    <td class="table-cell">
                                        @if(in_array($permission->name, $corePermissions))
                                            <span class="badge badge-warning">Core</span>
                                        @else
                                            <span class="badge badge-gray">Custom</span>
                                        @endif
                                    </td>
                                    <td class="table-cell">
                                        <div class="table-actions">
                                            @unless(in_array($permission->name, $corePermissions))
                                                <a href="{{ route('permissions.edit', $permission) }}" class="action-edit" title="Edit">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </a>
                                                <button type="button" class="action-delete" title="Delete"
                                                    x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-permission-deletion-{{ $permission->id }}')">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>

                                                <x-modal name="confirm-permission-deletion-{{ $permission->id }}" focusable>
                                                    <form method="post" action="{{ route('permissions.destroy', $permission) }}" class="p-6">
                                                        @csrf
                                                        @method('delete')

                                                        <h2 class="card-title">{{ __('Are you sure you want to delete this permission?') }}</h2>
                                                        <p class="card-description">{{ __('The ":name" permission will be permanently removed from all roles. This action cannot be undone.', ['name' => $permission->name]) }}</p>

                                                        <div class="form-actions mt-6">
                                                            <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                                                            <x-danger-button class="ms-3">{{ __('Delete Permission') }}</x-danger-button>
                                                        </div>
                                                    </form>
                                                </x-modal>
                                            @else
                                                <span class="table-cell-sub">Locked</span>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        <h3 class="empty-state-title">No permissions found</h3>
                                        <p class="empty-state-text">Get started by creating a new permission.</p>
                                        <div class="mt-6">
                                            <a href="{{ route('permissions.create') }}" class="btn-primary">
                                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                                </svg>
                                                New Permission
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($permissions->hasPages())
                    <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                        {{ $permissions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
