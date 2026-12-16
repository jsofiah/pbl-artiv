<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        {{-- [RESPONSIVE] padding modal, input penuh, dan tombol stack di mobile --}}
        <form method="post" action="{{ route('profile.destroy') }}" class="p-4 sm:p-6"
              autocomplete="off"
              x-data="{ confirmPassword: '' }"
              @open-modal.window="if ($event.detail === 'confirm-user-deletion') confirmPassword = ''">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="delete_account_password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    x-model="confirmPassword"
                    autocomplete="new-password"
                    data-lpignore="true"
                    data-1p-ignore="true"
                    class="mt-1 block w-full sm:w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-0">
                <x-secondary-button x-on:click="$dispatch('close')" class="justify-center min-h-[40px] sm:min-h-0">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button
                    class="sm:ms-3 justify-center min-h-[40px] sm:min-h-0 disabled:opacity-50 disabled:cursor-not-allowed"
                    x-bind:disabled="confirmPassword.trim() === ''">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
