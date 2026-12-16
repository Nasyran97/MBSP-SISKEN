@props(['subtitle' => 'SISTEM PENGURUSAN KENDERAAN', 'features' => []])

<style>
    @keyframes auth-float { 0%,100% { transform: translate3d(0,0,0) scale(1); } 50% { transform: translate3d(30px,-40px,0) scale(1.12); } }
    @keyframes auth-float-b { 0%,100% { transform: translate3d(0,0,0) scale(1); } 50% { transform: translate3d(-40px,30px,0) scale(1.08); } }
    @keyframes auth-drive { from { transform: translateX(-120px); } to { transform: translateX(calc(100% + 120px)); } }
    @keyframes auth-rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: translateY(0); } }
    .auth-orb-a { animation: auth-float 14s ease-in-out infinite; }
    .auth-orb-b { animation: auth-float-b 18s ease-in-out infinite; }
    .auth-road-car { animation: auth-drive 9s linear infinite; }
    .auth-rise { opacity: 0; animation: auth-rise .7s ease-out forwards; }
    @media (prefers-reduced-motion: reduce) {
        .auth-orb-a, .auth-orb-b, .auth-road-car, .auth-rise { animation: none; opacity: 1; }
    }
</style>

<div class="relative hidden h-full w-full overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-700 lg:flex lg:w-1/2">
    {{-- glowing orbs --}}
    <div class="auth-orb-a pointer-events-none absolute -top-24 -left-24 h-96 w-96 rounded-full bg-brand-400/30 blur-3xl"></div>
    <div class="auth-orb-b pointer-events-none absolute -right-20 bottom-10 h-[28rem] w-[28rem] rounded-full bg-cyan-400/20 blur-3xl"></div>

    {{-- dotted texture --}}
    <div class="auth-orb-b pointer-events-none absolute top-1/3 left-1/2 h-64 w-64 rounded-full bg-fuchsia-400/15 blur-3xl"></div>
    <div class="pointer-events-none absolute inset-0 opacity-[0.12]"
        style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 28px 28px;"></div>

    <div class="relative z-10 flex w-full flex-col justify-between p-12 xl:p-16">
        {{-- top: logo --}}
        <div class="auth-rise flex items-center gap-3" style="animation-delay:.05s">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 p-2 ring-1 ring-white/20 backdrop-blur">
                <img src="{{ asset('images/logo/logo-mbsp.png') }}" alt="MBSP Logo" class="h-full w-auto" />
            </div>
            <div class="leading-tight text-white/90">
                <p class="text-sm font-semibold tracking-wide">Majlis Bandaraya Seberang Perai</p>
                <p class="text-xs text-white/60">Jabatan Kejuruteraan</p>
            </div>
        </div>

        {{-- middle: brand --}}
        <div>
            <div class="auth-rise mb-5 h-1 w-16 rounded-full bg-gradient-to-r from-cyan-300 to-brand-300"></div>
            <h1 class="auth-rise text-7xl font-extrabold leading-none tracking-tight text-white xl:text-8xl" style="animation-delay:.2s">
                SIS<span class="bg-gradient-to-r from-cyan-300 to-brand-200 bg-clip-text text-transparent">KEN</span>
            </h1>
            <p class="auth-rise mt-4 text-lg font-medium tracking-[0.2em] text-white/80" style="animation-delay:.35s">
                {{ $subtitle }}
            </p>

            @if (count($features))
                <ul class="mt-10 max-w-md space-y-3">
                    @foreach ($features as $i => $feature)
                        <li class="auth-rise flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 text-sm text-white/90 shadow-lg shadow-black/10 backdrop-blur transition hover:translate-x-1 hover:bg-white/15" style="animation-delay: {{ 0.5 + $i * 0.12 }}s">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-cyan-300/40 to-brand-300/40 ring-1 ring-white/30">
                                <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- bottom: road with moving car --}}
        <div>
            <div class="relative h-9 overflow-hidden">
                <div class="auth-road-car absolute bottom-2 left-0 text-white/90">
                    <svg width="56" height="24" viewBox="0 0 56 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 16v-3.5c0-1 .6-1.9 1.5-2.3L13 7l5-4.2A3 3 0 0 1 20 2h14a3 3 0 0 1 2.2.9L42 8.5l7.5 1.7A3 3 0 0 1 52 13v3a2 2 0 0 1-2 2H4Z" fill="currentColor" fill-opacity=".9"/>
                        <circle cx="15" cy="18" r="4" fill="#161950" stroke="white" stroke-width="2"/>
                        <circle cx="41" cy="18" r="4" fill="#161950" stroke="white" stroke-width="2"/>
                    </svg>
                </div>
                <div class="absolute bottom-1 left-0 h-px w-full border-t-2 border-dashed border-white/30"></div>
            </div>
            <p class="mt-4 text-xs text-white/50">&copy; {{ date('Y') }} Majlis Bandaraya Seberang Perai. Hak cipta terpelihara.</p>
        </div>
    </div>
</div>
