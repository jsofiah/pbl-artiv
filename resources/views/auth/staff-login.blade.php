<x-guest-layout title="Login Staff">

    <div class="flex flex-col justify-center px-6 py-10 sm:px-12">
        <div class="mb-8 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <img src="{{ asset('assets/logo.png') }}" alt="Artiv" class="h-10 w-auto object-contain object-left">
                <span class="text-3xl font-semibold text-[#7C3AED] lowercase tracking-tight">artiv</span>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-violet-100 text-[#6D28D9] text-xs font-semibold">
                Designer &amp; Admin
            </span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-semibold text-gray-900">Portal Tim Artiv</h1>
        <p class="text-gray-500 mt-1 mb-8">Masuk sebagai Designer atau Admin untuk mengelola pekerjaan</p>

        @if (session('info'))
            <div class="mb-6 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm font-medium text-[#6D28D9]">
                {{ session('info') }}
            </div>
        @endif

        @if (session('status'))
            <div class="mb-6 text-sm font-medium text-green-600">{{ session('status') }}</div>
        @endif

        <form id="staff-login-form" method="POST" action="{{ route('staff.login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-medium text-gray-500 mb-1.5">
                    Alamat Email
                </label>

                <div class="flex items-center gap-3 rounded-2xl border border-gray-200 px-4 py-3 focus-within:border-[#7C3AED] focus-within:ring-2 focus-within:ring-[#7C3AED]/15 transition">
                    <svg class="w-5 h-5 text-gray-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>

                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="staff@artiv.com"
                        class="w-full border-0 p-0 text-gray-900 placeholder:text-gray-400 focus:ring-0 text-sm"
                    >
                </div>

                @error('email')
                    <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-gray-500 mb-1.5">
                    Kata Sandi
                </label>

                <div class="flex items-center gap-3 rounded-2xl border border-gray-200 px-4 py-3 focus-within:border-[#7C3AED] focus-within:ring-2 focus-within:ring-[#7C3AED]/15 transition">
                    <svg class="w-5 h-5 text-gray-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>

                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full border-0 p-0 text-gray-900 placeholder:text-gray-400 focus:ring-0 text-sm"
                    >

                    <button
                        type="button"
                        onclick="const i=document.getElementById('password'); i.type = i.type === 'password' ? 'text' : 'password';"
                        class="text-gray-400 hover:text-gray-600 shrink-0"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </button>
                </div>

                @error('password')
                    <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                    <input
                        type="checkbox"
                        name="remember"
                        class="rounded border-gray-300 text-[#7C3AED] focus:ring-[#7C3AED]/30"
                    >
                    Ingat saya
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm text-[#7C3AED] hover:underline">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <div class="pt-1">
                <button
                    type="submit"
                    id="staff-login-btn"
                    class="group peer w-full inline-flex items-center justify-center gap-2 rounded-2xl border border-transparent bg-[#7C3AED] text-white font-semibold py-3.5 text-sm shadow-lg shadow-[#7C3AED]/30 transition-all duration-300 hover:bg-[#6D28D9] hover:-translate-y-0.5 disabled:cursor-not-allowed disabled:border-dashed disabled:border-gray-300 disabled:bg-gray-100 disabled:text-gray-400 disabled:shadow-none disabled:hover:translate-y-0 disabled:hover:bg-gray-100"
                >
                    <svg class="hidden group-disabled:block w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span>Masuk ke Panel</span>
                </button>

                <p class="hidden peer-disabled:block text-xs text-gray-400 text-center mt-2">
                    Isi email dan kata sandi untuk masuk
                </p>
            </div>
        </form>

                <script>
            (function () {
                const form = document.getElementById('staff-login-form');
                if (!form) return;
                
                const email = form.querySelector('#email');
                const password = form.querySelector('#password');
                const btn = document.getElementById('staff-login-btn');
                
                const sync = () => {
                    btn.disabled = !(email.value.trim() !== '' && password.value !== '');
                };
                
                form.addEventListener('input', sync);
                form.addEventListener('change', sync);
                
                sync();
                setTimeout(sync, 150);
                setTimeout(sync, 600);
            })();
        </script>
    </div>

    <div class="hidden lg:block relative rounded-[24px] overflow-hidden bg-[#17122B] min-h-[600px]">
        <img src="{{ asset('assets/login-image.webp') }}" alt="Artiv" class="absolute inset-0 w-full h-full object-cover opacity-85">
        <div class="absolute inset-0 bg-gradient-to-t from-[#17122B]/80 via-[#17122B]/20 to-transparent"></div>
        <div class="absolute bottom-8 left-8 right-8 text-white">
            <span class="inline-block px-3 py-1 rounded-full bg-[#D5FC55] text-neutral-900 text-xs font-bold mb-3">
                INTERNAL WORKSPACE
            </span>
            <h2 class="text-2xl font-bold leading-snug">Kelola pesanan, desain, dan operasional Artiv dalam satu ruang kerja.</h2>
        </div>
    </div>

</x-guest-layout>

