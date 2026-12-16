@extends('layouts.fullscreen-layout')

@section('content')
    <div class="relative z-1 bg-gradient-to-br from-white via-brand-25 to-brand-50 p-6 sm:p-0">
        <div class="relative flex h-screen w-full flex-col justify-center sm:p-0 lg:flex-row dark:bg-gray-900">
            <!-- Form -->
            <div class="flex w-full flex-1 flex-col lg:w-1/2">
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <div class="rounded-3xl border border-white/80 bg-white/80 p-6 shadow-xl shadow-brand-500/10 backdrop-blur sm:p-8">
                        <div class="mb-5 sm:mb-8">
                            <span class="mb-3 inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600 ring-1 ring-brand-100">
                                Bengkel Panel Luar
                            </span>
                            <h1 class="text-title-sm sm:text-title-md mb-2 font-bold text-gray-800 dark:text-white/90">
                                Log Masuk Bengkel Panel Luar
                            </h1>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Gunakan nama pengguna dan kata laluan yang diberikan oleh MBSP untuk memuat naik dokumen.
                            </p>
                        </div>

                        <form method="POST" action="{{ route('bengkel-login.submit') }}">
                            @csrf

                            @if ($errors->has('login'))
                                <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                                    {{ $errors->first('login') }}
                                </div>
                            @endif
                            @if ($errors->has('username') || $errors->has('password'))
                                <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                                    {{ $errors->first('username') ?: $errors->first('password') }}
                                </div>
                            @endif
                            @if (session('error'))
                                <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-sm text-red-700">
                                    {{ session('error') }}
                                </div>
                            @endif
                            @if (session('success'))
                                <div class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-sm text-green-700">
                                    {{ session('success') }}
                                </div>
                            @endif

                            <div class="space-y-5">
                                <div>
                                    <label for="username" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                        Nama Pengguna<span class="text-error-500">*</span>
                                    </label>
                                    <input type="text" id="username" name="username" value="{{ old('username') }}"
                                        placeholder="Contoh: AFMV" autocomplete="username" autocapitalize="characters" autofocus
                                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                </div>

                                <div>
                                    <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                        Kata Laluan<span class="text-error-500">*</span>
                                    </label>
                                    <div x-data="{ showPassword: false }" class="relative">
                                        <input id="password" :type="showPassword ? 'text' : 'password'" name="password"
                                            placeholder="Masukkan kata laluan" autocomplete="current-password"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-12 w-full rounded-xl border border-gray-300 bg-transparent py-2.5 pr-20 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                        <button type="button" @click="showPassword = !showPassword"
                                            class="absolute top-1/2 right-3 z-30 -translate-y-1/2 text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400">
                                            <span x-text="showPassword ? 'Sembunyi' : 'Papar'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <button type="submit"
                                        class="from-brand-500 to-brand-700 shadow-lg shadow-brand-500/30 hover:shadow-brand-500/50 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r px-4 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 active:translate-y-0">
                                        Log Masuk
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="mt-6 border-t border-gray-200 pt-5 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400">
                            Kakitangan MBSP?
                            <a href="{{ route('signin') }}" class="text-brand-500 hover:text-brand-600 font-medium">Log masuk di sini</a>
                        </div>
                    </div>
                </div>
            </div>

                        <x-auth.hero-panel subtitle="PORTAL BENGKEL PANEL LUAR" :features="['Muat naik dokumen dengan selamat','Semak status permohonan anda','Akses khas untuk bengkel panel MBSP']" />
        </div>
    </div>
@endsection
