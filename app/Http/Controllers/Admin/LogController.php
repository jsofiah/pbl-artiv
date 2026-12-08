<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OrderLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function index(Request $request): View
    {
        $tab    = $request->get('tab', 'activity');
        $search = trim((string) $request->get('search', ''));
        $action = trim((string) $request->get('action', ''));

        if (! in_array($tab, ['activity', 'order'], true)) {
            $tab = 'activity';
        }

        if ($tab === 'order') {
            $query = OrderLog::with(['actor', 'order'])
                ->orderByDesc('created_at');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('note', 'ilike', "%{$search}%")
                      ->orWhere('action', 'ilike', "%{$search}%")
                      ->orWhere('status', 'ilike', "%{$search}%")
                      ->orWhereHas('actor', fn ($u) => $u->where('full_name', 'ilike', "%{$search}%"))
                      ->orWhereHas('order', fn ($o) => $o->where('order_code', 'ilike', "%{$search}%"));
                });
            }

            if ($action !== '') {
                $query->where('action', $action);
            }

            $logs    = $query->paginate(20)->withQueryString();
            $actions = OrderLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        } else {
            $query = ActivityLog::with('user')
                ->orderByDesc('created_at');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'ilike', "%{$search}%")
                      ->orWhere('action', 'ilike', "%{$search}%")
                      ->orWhere('target_type', 'ilike', "%{$search}%")
                      ->orWhereHas('user', fn ($u) => $u->where('full_name', 'ilike', "%{$search}%"));
                });
            }

            if ($action !== '') {
                $query->where('action', $action);
            }

            $logs    = $query->paginate(20)->withQueryString();
            $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        }

        $counts = [
            'activity' => ActivityLog::count(),
            'order'    => OrderLog::count(),
        ];

        return view('admin.log', compact('tab', 'search', 'action', 'logs', 'actions', 'counts'));
    }
}
