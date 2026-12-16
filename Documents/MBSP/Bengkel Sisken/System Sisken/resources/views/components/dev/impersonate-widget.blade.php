@php
    $__impersonateOriginal = session('impersonate_original');
    $__isImpersonating = (bool) $__impersonateOriginal;
    $__realNostaff = $__impersonateOriginal['nostaff'] ?? session('nostaff');
    $__canImpersonate = false;
    $__impersonateGroups = [];

    if ($__realNostaff) {
        $__realUser = \Illuminate\Support\Facades\Cache::remember('impersonate_real_user_' . $__realNostaff, 300, fn () => \Illuminate\Support\Facades\DB::connection('oracle')
            ->table('users')
            ->where('nostaff', $__realNostaff)
            ->first());

        if ($__realUser) {
            $__moduleRole = json_decode($__realUser->module_role ?? $__realUser->MODULE_ROLE ?? '[]', true);

            if (is_array($__moduleRole)) {
                foreach ($__moduleRole as $__item) {
                    $__mod = strtoupper(trim($__item['module'] ?? ''));
                    $__role = (int) ($__item['role'] ?? 0);

                    if ($__mod === 'SUPERADMIN' && $__role === 1) {
                        $__canImpersonate = true;
                        break;
                    }
                }
            }
        }
    }

    if ($__canImpersonate) {
        $__roleNames = \Illuminate\Support\Facades\Cache::remember('impersonate_role_names', 300, fn () => \Illuminate\Support\Facades\DB::connection('oracle')
            ->table('roles')
            ->select('id', 'name')
            ->get())
            ->mapWithKeys(function ($r) {
                $r = array_change_key_case((array) $r, CASE_LOWER);

                return [(int) $r['id'] => trim($r['name'] ?? '')];
            })
            ->all();

        // Group users by "MODULE - Role"; a user with several module roles is listed under each.
        $__groups = [];

        $__users = \Illuminate\Support\Facades\Cache::remember('impersonate_users_' . $__realNostaff, 300, fn () => \Illuminate\Support\Facades\DB::connection('oracle')
            ->table('users')
            ->select('id', 'nostaff', 'nama', 'module_role')
            ->whereRaw("UPPER(status_data) = 'ACTIVE'")
            ->where('nostaff', '<>', $__realNostaff)
            ->orderBy('nama')
            ->get());

        // Structure: $__groups[MODULE][Role][] = user. A user appears under every module role they have.
        $__noRole = 'TIADA PERANAN';

        foreach ($__users as $__u) {
            $__u = array_change_key_case((array) $__u, CASE_LOWER);
            $__seen = [];

            $__roles = json_decode($__u['module_role'] ?? '[]', true);

            foreach (is_array($__roles) ? $__roles : [] as $__r) {
                $__m = strtoupper(trim($__r['module'] ?? ''));
                $__rid = (int) ($__r['role'] ?? 0);

                if ($__m === '') {
                    continue;
                }

                $__sub = $__roleNames[$__rid] ?? ('Role ' . $__rid);

                if (!isset($__seen[$__m . '|' . $__sub])) {
                    $__groups[$__m][$__sub][] = ['nostaff' => $__u['nostaff'], 'nama' => $__u['nama']];
                    $__seen[$__m . '|' . $__sub] = true;
                }
            }

            if (!$__seen) {
                $__groups[$__noRole]['Tiada Peranan'][] = ['nostaff' => $__u['nostaff'], 'nama' => $__u['nama']];
            }
        }

        // Leader first within each mechanic group; roles sorted A-Z.
        foreach ($__groups as $__mod => $__subs) {
            foreach ($__subs as $__sub => $__list) {
                usort($__list, fn ($a, $b) => (int) ($b['leader'] ?? 0) <=> (int) ($a['leader'] ?? 0));
                $__groups[$__mod][$__sub] = $__list;
            }

            ksort($__groups[$__mod]);
        }

        ksort($__groups);

        // Bengkel panel luar accounts: switching opens the bengkel portal as that workshop.
        $__bengkelAccounts = \Illuminate\Support\Facades\DB::connection('oracle')
            ->table('BENGKEL_PANEL_ACCOUNT as a')
            ->join('BENGKEL_PANEL as p', 'p.ID', '=', 'a.BENGKEL_PANEL_ID')
            ->whereRaw("UPPER(a.STATUS_DATA) = 'ACTIVE'")
            ->whereRaw("UPPER(NVL(p.STATUS_DATA, 'ACTIVE')) NOT IN ('DELETED', 'INACTIVE')")
            ->orderBy('p.NAMA_PANEL')
            ->select('a.id', 'a.username', 'p.nama_panel')
            ->get();

        foreach ($__bengkelAccounts as $__b) {
            $__b = array_change_key_case((array) $__b, CASE_LOWER);
            $__groups['BENGKEL LUAR']['Akaun Bengkel Panel'][] = [
                'nostaff' => $__b['username'],
                'nama' => $__b['nama_panel'],
                'bengkel_id' => (int) $__b['id'],
            ];
        }

        if (isset($__groups[$__noRole])) {
            $__none = $__groups[$__noRole];
            unset($__groups[$__noRole]);
            $__groups[$__noRole] = $__none;
        }

        $__impersonateGroups = $__groups;
    }
@endphp

@if($__canImpersonate)
    <div id="impersonate-widget">
        <button type="button" id="impersonate-toggle-btn" title="Mod Ujian - Tukar Akaun">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" stroke="currentColor" stroke-width="1.8" />
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1.08-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1.08 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"
                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>

            @if($__isImpersonating)
                <span class="impersonate-toggle-dot"></span>
            @endif
        </button>
    </div>

    <div id="impersonate-modal" class="hidden" role="dialog" aria-modal="true" aria-labelledby="impersonate-modal-title">
        <div class="impersonate-modal-card">
            <div class="impersonate-modal-header">
                <div>
                    <strong id="impersonate-modal-title">Tukar Akaun (Mod Ujian)</strong>
                    @if($__isImpersonating)
                        <div class="impersonate-current">
                            @if(session('impersonate_bengkel'))
                                Sedang menyemak sebagai bengkel: <strong>{{ session('bengkel_username') }} - {{ session('bengkel_nama') }}</strong>
                            @else
                                Sedang menyemak sebagai: <strong>{{ session('nostaff') }} - {{ session('nama') }}</strong>
                            @endif
                        </div>
                    @else
                        <div class="impersonate-current">Pilih pengguna untuk diuji mengikut modul dan peranan.</div>
                    @endif
                </div>
                <button type="button" id="impersonate-close-btn" aria-label="Tutup">&times;</button>
            </div>

            <div class="impersonate-modal-tools">
                <input type="text" id="impersonate-search" placeholder="Cari nama atau no. staf..." autocomplete="off">
                @if($__isImpersonating)
                    <form method="POST" action="{{ route('impersonate-stop') }}">
                        @csrf
                        <button type="submit" class="impersonate-btn impersonate-btn-danger">
                            Kembali ke Akaun Asal ({{ $__impersonateOriginal['nostaff'] }})
                        </button>
                    </form>
                @endif
            </div>

            <form method="POST" action="{{ route('impersonate-start') }}" id="impersonate-form">
                @csrf
                <input type="hidden" name="nostaff" id="impersonate-nostaff">
            </form>

            <form method="POST" action="{{ route('impersonate-start-bengkel') }}" id="impersonate-bengkel-form">
                @csrf
                <input type="hidden" name="account_id" id="impersonate-bengkel-id">
            </form>

            <div class="impersonate-modules" id="impersonate-modules">
                @foreach($__impersonateGroups as $__mod => $__subs)
                    @php $__modCount = collect($__subs)->flatten(1)->pluck('nostaff')->unique()->count(); @endphp
                    <button type="button" class="impersonate-module-tab {{ $loop->first ? 'is-active' : '' }}" data-module="{{ $__mod }}">
                        {{ $__mod }} <span>{{ $__modCount }}</span>
                    </button>
                @endforeach
            </div>

            <div class="impersonate-modal-body">
                @forelse($__impersonateGroups as $__mod => $__subs)
                    @foreach($__subs as $__sub => $__groupUsers)
                        <section class="impersonate-group" data-module="{{ $__mod }}" @if(!$loop->parent->first) hidden @endif>
                            <h4>
                                <em class="impersonate-group-module">{{ $__mod }}</em>
                                {{ $__sub }} <span>{{ count($__groupUsers) }}</span>
                            </h4>
                            <div class="impersonate-users">
                                @foreach($__groupUsers as $__u)
                                    @php
                                        $__isCurrent = isset($__u['bengkel_id'])
                                            ? (session('impersonate_bengkel') && (int) session('bengkel_account_id') === $__u['bengkel_id'])
                                            : (!session('impersonate_bengkel') && $__u['nostaff'] === session('nostaff'));
                                    @endphp
                                    <button type="button"
                                            class="impersonate-user {{ $__isCurrent ? 'is-current' : '' }}"
                                            data-nostaff="{{ $__u['nostaff'] }}"
                                            @if(isset($__u['bengkel_id'])) data-bengkel-id="{{ $__u['bengkel_id'] }}" @endif
                                            data-search="{{ strtolower($__u['nama'] . ' ' . $__u['nostaff']) }}"
                                            @disabled($__isCurrent)>
                                        <span class="impersonate-user-name">{{ $__u['nama'] }}</span>
                                        <span class="impersonate-user-staff">{{ $__u['nostaff'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                @empty
                    <p class="impersonate-empty">Tiada pengguna aktif.</p>
                @endforelse
                <p class="impersonate-empty" id="impersonate-noresult" style="display:none;">Tiada pengguna sepadan.</p>
            </div>
        </div>
    </div>

    <style>
        #impersonate-widget {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 999999;
        }

        #impersonate-toggle-btn {
            position: relative;
            width: 52px;
            height: 52px;
            border-radius: 999px;
            background: #101828;
            color: #fff;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(16, 24, 40, 0.35);
            transition: transform .15s ease;
        }

        #impersonate-toggle-btn:hover {
            transform: translateY(-2px);
        }

        .impersonate-toggle-dot {
            position: absolute;
            top: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            border-radius: 999px;
            background: #f59e0b;
            border: 2px solid #101828;
        }

        #impersonate-modal {
            position: fixed;
            inset: 0;
            z-index: 1000000;
            background: rgba(16, 24, 40, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        #impersonate-modal.hidden {
            display: none;
        }

        .impersonate-modal-card {
            width: 100%;
            max-width: 820px;
            max-height: 85vh;
            display: flex;
            flex-direction: column;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(16, 24, 40, 0.35);
            overflow: hidden;
        }

        .impersonate-modal-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 22px 12px;
            font-size: 15px;
            color: #101828;
        }

        #impersonate-close-btn {
            border: none;
            background: transparent;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
            color: #667085;
        }

        .impersonate-current {
            font-size: 12.5px;
            color: #667085;
            margin-top: 4px;
        }

        .impersonate-current strong {
            color: #101828;
        }

        .impersonate-modal-tools {
            display: flex;
            gap: 10px;
            padding: 0 22px 14px;
            border-bottom: 1px solid #eef1f4;
        }

        .impersonate-modal-tools form {
            flex: none;
        }

        #impersonate-search {
            flex: 1;
            padding: 9px 12px;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            font-size: 13px;
        }

        .impersonate-modal-tools .impersonate-btn {
            width: auto;
            white-space: nowrap;
        }

        .impersonate-modules {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 22px;
            border-bottom: 1px solid #eef1f4;
            background: #f9fafb;
        }

        .impersonate-module-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border: 1px solid #d0d5dd;
            border-radius: 999px;
            background: #fff;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .3px;
            color: #344054;
            cursor: pointer;
        }

        .impersonate-module-tab span {
            background: #f2f4f7;
            color: #667085;
            border-radius: 999px;
            padding: 0 7px;
            font-size: 11px;
        }

        .impersonate-module-tab:hover {
            border-color: #1d4ed8;
        }

        .impersonate-module-tab.is-active {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }

        .impersonate-module-tab.is-active span {
            background: rgba(255, 255, 255, .22);
            color: #fff;
        }

        .impersonate-group[hidden] {
            display: none;
        }

        /* Module name is only shown on group headings while searching across all modules. */
        .impersonate-group-module {
            display: none;
            font-style: normal;
            background: #eff4ff;
            color: #1d4ed8;
            border-radius: 6px;
            padding: 1px 8px;
            font-size: 11px;
        }

        #impersonate-modal.is-searching .impersonate-group-module {
            display: inline-block;
        }

        .impersonate-modal-body {
            overflow-y: auto;
            padding: 8px 22px 22px;
        }

        .impersonate-group h4 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 16px 0 8px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            color: #344054;
        }

        .impersonate-group h4 span {
            background: #f2f4f7;
            color: #667085;
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 11px;
        }

        .impersonate-users {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 8px;
        }

        .impersonate-user {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 2px;
            text-align: left;
            padding: 9px 12px;
            border: 1px solid #e4e7ec;
            border-radius: 10px;
            background: #fff;
            cursor: pointer;
            transition: border-color .15s, background .15s;
        }

        .impersonate-user:hover:not(:disabled) {
            border-color: #1d4ed8;
            background: #eff4ff;
        }

        .impersonate-user.is-current {
            background: #ecfdf3;
            border-color: #abefc6;
            cursor: default;
        }

        .impersonate-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #101828;
        }

        .impersonate-user-staff {
            font-size: 11.5px;
            color: #667085;
        }

        .impersonate-empty {
            padding: 24px 0;
            text-align: center;
            color: #667085;
            font-size: 13px;
        }

        .impersonate-btn {
            width: 100%;
            padding: 9px 12px;
            border-radius: 8px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .impersonate-btn-primary {
            background: #1d4ed8;
            color: #fff;
        }

        .impersonate-btn-danger {
            background: #fef3f2;
            color: #b42318;
            border: 1px solid #fecdca;
        }
    </style>

    <script>
        (function () {
            const toggleBtn = document.getElementById('impersonate-toggle-btn');
            const closeBtn = document.getElementById('impersonate-close-btn');
            const modal = document.getElementById('impersonate-modal');
            const search = document.getElementById('impersonate-search');
            const form = document.getElementById('impersonate-form');
            const input = document.getElementById('impersonate-nostaff');
            const noResult = document.getElementById('impersonate-noresult');

            const tabs = modal.querySelectorAll('.impersonate-module-tab');
            let activeModule = tabs.length ? tabs[0].dataset.module : null;

            function selectModule(name) {
                activeModule = name;
                tabs.forEach(function (t) {
                    t.classList.toggle('is-active', t.dataset.module === name);
                });
                filter();
                modal.querySelector('.impersonate-modal-body').scrollTop = 0;
            }

            function openModal() {
                modal.classList.remove('hidden');
                search.value = '';
                filter();
                setTimeout(() => search.focus(), 50);
            }

            function closeModal() {
                modal.classList.add('hidden');
            }

            // No search text: show only the chosen module. With search text: search every module.
            function filter() {
                const q = search.value.trim().toLowerCase();
                let any = false;

                modal.classList.toggle('is-searching', q !== '');

                modal.querySelectorAll('.impersonate-group').forEach(function (group) {
                    const inModule = q !== '' || group.dataset.module === activeModule;
                    let visible = 0;

                    group.querySelectorAll('.impersonate-user').forEach(function (btn) {
                        const show = !q || btn.dataset.search.includes(q);
                        btn.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });

                    const showGroup = inModule && visible > 0;
                    group.hidden = !showGroup;
                    if (showGroup) any = true;
                });

                noResult.style.display = any ? 'none' : '';
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function () {
                    search.value = '';
                    selectModule(t.dataset.module);
                });
            });

            toggleBtn?.addEventListener('click', openModal);
            closeBtn?.addEventListener('click', closeModal);
            search?.addEventListener('input', filter);

            // Click on the dark backdrop closes the modal.
            modal?.addEventListener('mousedown', function (event) {
                if (event.target === modal) closeModal();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });

            modal?.querySelectorAll('.impersonate-user:not(:disabled)').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.dataset.bengkelId) {
                        document.getElementById('impersonate-bengkel-id').value = btn.dataset.bengkelId;
                        document.getElementById('impersonate-bengkel-form').submit();
                        return;
                    }

                    input.value = btn.dataset.nostaff;
                    form.submit();
                });
            });
        })();
    </script>

    @if(session('impersonate_success'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berjaya',
                        text: @json(session('impersonate_success')),
                        confirmButtonText: 'OK'
                    });
                }
            });
        </script>
    @endif

    @if(session('impersonate_error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Ralat',
                        text: @json(session('impersonate_error')),
                        confirmButtonText: 'OK'
                    });
                }
            });
        </script>
    @endif
@endif
