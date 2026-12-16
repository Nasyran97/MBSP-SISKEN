@extends('layouts.fullscreen-layout')

@section('content')
    <div class="relative z-1 bg-gradient-to-br from-white via-brand-25 to-brand-50 p-6 sm:p-0">
        <div class="relative flex h-screen w-full flex-col justify-center sm:p-0 lg:flex-row dark:bg-gray-900">
            <!-- Form -->
            <div class="flex w-full flex-1 flex-col lg:w-1/2">
                {{-- <div class="mx-auto w-full max-w-md pt-10">
                    <a href="/dashboard"
                        class="inline-flex items-center text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                        <svg class="stroke-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M12.7083 5L7.5 10.2083L12.7083 15.4167" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Back to dashboard
                    </a>
                </div> --}}
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <div class="rounded-3xl border border-white/80 bg-white/80 p-6 shadow-xl shadow-brand-500/10 backdrop-blur sm:p-8">
                        <div class="mb-5 sm:mb-8">
                            <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600 ring-1 ring-brand-100">
                                <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span> Kakitangan MBSP
                            </span>
                            <h1 class="text-title-sm sm:text-title-md mb-2 font-bold text-gray-800 dark:text-white/90">
                                Selamat Datang 👋
                            </h1>
                            <p class="text-sm text-gray-500">Log masuk menggunakan no pekerja dan kata laluan anda.</p>
                        </div>
                        <div>
                            <form method="POST" action="{{ route('login.submit') }}">
                                @csrf
                                @if ($errors->has('login'))
                                    <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                                        {{ $errors->first('login') }}
                                    </div>
                                @endif
                                @if (session('error'))
                                    <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                                        {{ session('error') }}
                                    </div>
                                @endif
                                <div class="space-y-5">
                                    <!-- Email -->
                                    <div>
                                        <input type="hidden"
                                            name="redirectUrl"
                                            value="{{ old('redirectUrl', request('redirectUrl', route('cukai-jalan-info-list'))) }}">
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                            No Pekerja<span class="text-error-500">*</span>
                                        </label>
                                        <div class="relative"><span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-gray-400"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
<input type="string" id="nostaff" name="nostaff" placeholder="Masukkan no pekerja"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-300 bg-transparent pr-4 pl-11 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
</div>
                                    </div>
                                    <!-- Password -->
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                            Kata Laluan<span class="text-error-500">*</span>
                                        </label>
                                        <div x-data="{ showPassword: false }" class="relative"><span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-gray-400"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                                            <input :type="showPassword ? 'text' : 'password'"
                                                name="password" placeholder="Masukkan kata laluan"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-300 bg-transparent py-2.5 pr-11 pl-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                            <span @click="showPassword = !showPassword"
                                                class="absolute top-1/2 right-4 z-30 -translate-y-1/2 cursor-pointer text-gray-500 dark:text-gray-400">
                                                <svg x-show="!showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" fill="#98A2B3" />
                                                </svg>
                                                <svg x-show="showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                        d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z"
                                                        fill="#98A2B3" />
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                    <!-- Checkbox -->
                                    {{-- <div class="flex items-center justify-between">
                                        <div x-data="{ checkboxToggle: false }">
                                            <label for="checkboxLabelOne"
                                                class="flex cursor-pointer items-center text-sm font-normal text-gray-700 select-none dark:text-gray-400">
                                                <div class="relative">
                                                    <input type="checkbox" id="checkboxLabelOne" class="sr-only" @change="checkboxToggle = !checkboxToggle" />
                                                    <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500' :
                                                        'bg-transparent border-gray-300 dark:border-gray-700'"
                                                        class="mr-3 flex h-5 w-5 items-center justify-center rounded-md border-[1.25px]">
                                                        <span :class="checkboxToggle ? '' : 'opacity-0'">
                                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="1.94437" stroke-linecap="round" stroke-linejoin="round" />
                                                            </svg>
                                                        </span>
                                                    </div>
                                                </div>
                                                Keep me logged in
                                            </label>
                                        </div>
                                    </div> --}}
                                    <!-- Button -->
                                    <div>
                                        <button type="submit"
                                            class="from-brand-500 to-brand-700 shadow-lg shadow-brand-500/30 hover:shadow-brand-500/50 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r px-4 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 active:translate-y-0">
                                            Log Masuk
                                        </button>
                                    </div>
                                </div>
                            </form>

                            {{-- Separate entry point for external workshops (bengkel panel luar) --}}
                            <div class="mt-6 flex items-center gap-3 text-xs text-gray-400">
                                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
                                <span>ATAU</span>
                                <span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>
                            </div>
                            <a href="{{ route('bengkel-login') }}"
                                class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-25 hover:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.4 2.4-2.1-.6-.6-2.1 2.1-2.7z"/></svg>
                                Log masuk Bengkel Panel Luar
                            </a>
                            <p class="mt-2 text-center text-xs text-gray-500 dark:text-gray-400">
                                Untuk bengkel panel luar yang mempunyai nama pengguna daripada MBSP.
                            </p>
                            {{-- <div class="mt-5">
                                <p class="text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
                                    Don't have an account?
                                    <a href="/signup" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Sign Up</a>
                                </p>
                            </div> --}}
                        </div>
                    </div>
                </div>
            </div>

                        <x-auth.hero-panel subtitle="SISTEM PENGURUSAN KENDERAAN" :features="['Pengurusan penyelenggaraan kenderaan','Rekod insurans, cukai jalan & lesen','Jejak tuntutan & pembaikan kemalangan']" />
        </div>
    </div>
@endsection
