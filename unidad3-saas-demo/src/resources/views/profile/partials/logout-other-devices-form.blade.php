<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Sesiones activas') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Cierra sesión en todos los otros dispositivos donde hayas iniciado sesión.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.logout-other-devices') }}" class="mt-6 space-y-6">
        @csrf

        <div>
            <x-input-label for="logout_other_devices_password" :value="__('Contraseña actual')" />
            <x-text-input id="logout_other_devices_password" name="password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->logoutOtherDevices->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Cerrar otras sesiones') }}</x-primary-button>

            @if (session('status') === 'other-devices-logged-out')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Listo. Otras sesiones cerradas.') }}</p>
            @endif
        </div>
    </form>
</section>
