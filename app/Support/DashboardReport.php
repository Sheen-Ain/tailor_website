<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;

class DashboardReport
{
    public static function make(int $days): array
    {
        $end = today();
        $start = $end->copy()->subDays($days - 1);
        $query = Order::whereBetween('created_at', [$start, $end->copy()->endOfDay()]);
        $totals = (clone $query)->selectRaw('COUNT(*) AS orders, COALESCE(SUM(total), 0) AS value, COALESCE(SUM(advance + paid_later), 0) AS paid, COALESCE(SUM(MAX(total - advance - paid_later, 0)), 0) AS balance')->toBase()->first();
        $daily = (clone $query)->selectRaw('date(created_at) AS day, COUNT(*) AS count, SUM(total) AS value')->groupByRaw('date(created_at)')->get()->keyBy('day');
        $trend = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $row = $daily->get($day->toDateString());
            $trend[] = ['date' => $day->format('d-m-Y'), 'label' => $day->format('d/m'), 'count' => (int) ($row->count ?? 0), 'value' => (int) ($row->value ?? 0)];
        }
        $statuses = (clone $query)->selectRaw('status, COUNT(*) AS count')->groupBy('status')->pluck('count', 'status');
        $garments = OrderItem::whereIn('order_id', (clone $query)->select('id'))->selectRaw('garment, SUM(quantity) AS quantity, SUM(quantity * price) AS value')->groupBy('garment')->get()->keyBy('garment');

        return compact('days', 'start', 'end', 'totals', 'trend', 'statuses', 'garments') + [
            'customers' => Customer::count(),
            'newCustomers' => Customer::whereBetween('created_at', [$start, $end->copy()->endOfDay()])->count(),
            'delivered' => Order::where('status', 'delivered')->whereBetween('delivered_at', [$start, $end->copy()->endOfDay()])->count(),
        ];
    }
}
