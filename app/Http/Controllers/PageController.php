<?php

namespace App\Http\Controllers;

use App\Support\Page;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function home(\Illuminate\Http\Request $request): Response
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        return Page::render('modules.home.index', [
            'report' => \App\Support\DashboardReport::make($days),
            'dueToday' => Order::workFilter('today')->count(),
            'late' => Order::workFilter('late')->count(),
            'readyCount' => Order::where('status', 'ready')->count(),
            'owed' => (int) Order::owed()->sum(DB::raw('total - advance - paid_later')),
            'work' => Order::with('customer', 'items')->workFilter('attention')->orderBy('delivery_date')->orderBy('id')->limit(10)->get(),
            'readyOrders' => Order::with('customer', 'items')->where('status', 'ready')->orderBy('delivery_date')->orderBy('id')->limit(5)->get(),
        ]);
    }

    public function soon(string $page): Response
    {
        return Page::render('modules.soon', ['page' => $page]);
    }
}
