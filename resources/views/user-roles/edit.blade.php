<x-app-layout>
    <x-slot name="header">
        <div class="header-row">
            <a href="{{ route('user-roles.index') }}" class="back-link">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <h2 class="header-title">
                {{ __('Edit User Roles') }}
            </h2>
        </div>
    </x-slot>

    <div class="page-container">
        <div class="page-content-md">
            <form method="POST" action="{{ route('user-roles.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- User Information --}}
                <div class="card">
                    <div class="card-body">
                        <h3 class="section-title">
                            <svg class="w-5 h-5 inline-block mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            User Information
                        </h3>

                        <dl class="detail-list">
                            <div>
                                <dt class="detail-term">Name</dt>
                                <dd class="detail-value">{{ $user->full_name }}</dd>
                            </div>
                            <div>
                                <dt class="detail-term">Email</dt>
                                <dd class="detail-value">{{ $user->email }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Roles --}}
                <div class="card">
                    <div class="card-body">
                        <h3 class="section-title">
                            <svg class="w-5 h-5 inline-block mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            Assigned Roles
                        </h3>

                        <div class="form-grid-3">
                            @foreach($roles as $role)
                                <div>
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="roles[]" value="{{ $role->name }}"
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                            @checked(in_array($role->name, old('roles', $assigned)))>
                                        <span class="checkbox-label-text">{{ $role->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('roles')" />
                    </div>
                </div>

                {{-- Form Actions --}}
                <div class="form-actions">
                    <a href="{{ route('user-roles.index') }}" class="btn-ghost">
                        Cancel
                    </a>
                    <x-primary-button>
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Update Roles
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
