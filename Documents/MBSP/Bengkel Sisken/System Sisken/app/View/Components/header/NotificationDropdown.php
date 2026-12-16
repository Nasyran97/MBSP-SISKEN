<?php

namespace App\View\Components\header;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;

class NotificationDropdown extends Component
{
    public $notifications;
    public int $unreadCount = 0;

    public function __construct()
    {
        $this->notifications = collect();

        $nostaff = session('nostaff');

        if (!$nostaff) {
            return;
        }

        try {
            // User id never changes for a staff number, so don't hit Oracle for it on every page.
            $userId = \Illuminate\Support\Facades\Cache::remember(
                'notif_user_id_' . $nostaff,
                3600,
                fn () => DB::connection('oracle')->table('USERS')->where('NOSTAFF', $nostaff)->value('ID')
            );

            if (!$userId) {
                return;
            }

            $this->unreadCount = (int) DB::connection('oracle')
                ->table('NOTIFIKASI')
                ->where('USER_ID', $userId)
                ->where('IS_READ', 'N')
                ->count();

            $this->notifications = DB::connection('oracle')
                ->table('NOTIFIKASI')
                ->select(
                    DB::raw('ID as "ID"'),
                    DB::raw('TITLE as "TITLE"'),
                    DB::raw('MESSAGE as "MESSAGE"'),
                    DB::raw('IS_READ as "IS_READ"'),
                    DB::raw('CREATED_AT as "CREATED_AT"')
                )
                ->where('USER_ID', $userId)
                ->orderByDesc('ID')
                ->limit(15)
                ->get()
                ->map(fn ($n) => (object) array_change_key_case((array) $n, CASE_UPPER));
        } catch (\Throwable $e) {
            // Table not migrated yet: show an empty notification list instead of breaking the page.
            report($e);
        }
    }

    public function render(): View|Closure|string
    {
        return view('components.header.notification-dropdown');
    }
}
