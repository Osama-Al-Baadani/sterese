<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    // No gating at all before — any authenticated panel user saw total
    // revenue and order counts regardless of role, found while testing the
    // new narrow driver/product-checker roles. View:Dashboard is a new
    // permission (nothing in Shield's resource/page scanning covers the
    // default Dashboard page or its widgets).
    public static function canView(): bool
    {
        return auth()->user()?->can('View:Dashboard') ?? false;
    }

    protected function getStats(): array
    {
        $stats = Cache::remember('admin_stats_overview_v1', 60, function () {
            $todayStart = now()->startOfDay()->toDateTimeString();

            $row = DB::table('orders')
                ->selectRaw(
                    'COUNT(*) as total_orders, '
                    . "SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END) as total_revenue, "
                    . "SUM(CASE WHEN created_at >= ? AND status = 'paid' THEN 1 ELSE 0 END) as today_paid, "
                    . "SUM(CASE WHEN created_at >= ? AND status = 'pending' THEN 1 ELSE 0 END) as today_pending",
                    [$todayStart, $todayStart]
                )
                ->first();

            return [
                'todayPaid' => (int) ($row->today_paid ?? 0),
                'todayPending' => (int) ($row->today_pending ?? 0),
                'totalRevenue' => (float) ($row->total_revenue ?? 0),
                'totalOrders' => (int) ($row->total_orders ?? 0),
            ];
        });

        return [
            Stat::make('طلبات اليوم المدفوعة', $stats['todayPaid'])
                ->description('طلبات مكتملة اليوم')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Stat::make('طلبات قيد الانتظار', $stats['todayPending'])
                ->description('لم تُكتمل بعد')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('إجمالي الإيرادات', number_format($stats['totalRevenue'], 2) . ' ر.س')
                ->description('من ' . $stats['totalOrders'] . ' طلب إجمالاً')
                ->color('primary')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
