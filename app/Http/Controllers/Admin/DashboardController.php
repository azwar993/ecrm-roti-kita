<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Services\RevenueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RevenueService $revenue): View
    {
        $today = now();
        $period = in_array($request->query('period'), ['7', '30'], true) ? (int) $request->query('period') : 7;
        $chartFrom = $today->copy()->subDays($period - 1)->startOfDay();
        $chartUntil = $today->copy()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $pendingVerification = Payment::query()->where('status', Payment::STATUS_AWAITING_VERIFICATION);
        $paidOrders = Order::query()->whereHas('payment', fn ($query) => $query->where('status', Payment::STATUS_PAID)->whereNotNull('paid_at')->whereBetween('paid_at', [$monthStart, $monthEnd]));
        $buyers = (clone $paidOrders)->whereNotNull('customer_id')->distinct()->count('customer_id');
        $repeatBuyers = (clone $paidOrders)->whereNotNull('customer_id')->select('customer_id')->groupBy('customer_id')->havingRaw('COUNT(orders.id) >= 2')->get()->count();
        $topSellingProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.id')
            ->whereNotNull('order_items.product_id')
            ->where('payments.status', Payment::STATUS_PAID)
            ->whereNotNull('payments.paid_at')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->selectRaw('order_items.product_id, MAX(products.name) as item_name, MAX(products.image_path) as image_path, SUM(order_items.quantity) as units_sold, SUM(order_items.line_total) as sales_total')
            ->groupBy('order_items.product_id')
            ->orderByDesc('units_sold')
            ->limit(5)
            ->get();
        $monthAverageOrderValue = (float) ($revenue->paidPayments($monthStart, $monthEnd)->avg('amount') ?? 0);
        $monthSuccessfulTransactions = $revenue->successfulCount($monthStart, $monthEnd);

        return view('admin.dashboard', [
            'customerCount' => Customer::query()->count(),
            'totalOrders' => Order::query()->count(),
            'todayRevenue' => $revenue->total($today->copy()->startOfDay(), $today->copy()->endOfDay()),
            'todayOrderCount' => Order::query()->whereDate('created_at', $today->toDateString())->count(),
            'revenueChart' => $revenue->dailyTotals($chartFrom, $chartUntil),
            'revenueChartPeriod' => $period,
            'orderStatusCounts' => [
                Order::STATUS_PENDING => Order::query()->where('status', Order::STATUS_PENDING)->count(),
                Order::STATUS_CONFIRMED => Order::query()->where('status', Order::STATUS_CONFIRMED)->count(),
                Order::STATUS_PREPARING => Order::query()->where('status', Order::STATUS_PREPARING)->count(),
                Order::STATUS_READY => Order::query()->where('status', Order::STATUS_READY)->count(),
                Order::STATUS_COMPLETED => Order::query()->where('status', Order::STATUS_COMPLETED)->count(),
                Order::STATUS_CANCELLED => Order::query()->where('status', Order::STATUS_CANCELLED)->count(),
            ],
            'monthOrderCount' => Order::query()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'monthRevenue' => $revenue->total($monthStart, $monthEnd),
            'totalRevenue' => $revenue->total(),
            'monthSuccessfulTransactions' => $monthSuccessfulTransactions,
            'pendingVerificationCount' => (clone $pendingVerification)->count(),
            'pendingVerificationAmount' => (clone $pendingVerification)->sum('amount'),
            'pendingPaymentCount' => Payment::query()->where('status', Payment::STATUS_PENDING)->count(),
            'feedbackCount' => Feedback::query()->count(),
            'unresolvedFeedbackCount' => Feedback::query()->whereIn('status', [Feedback::STATUS_NEW, Feedback::STATUS_IN_PROGRESS])->count(),
            'pendingOrders' => Order::query()->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_PREPARING, Order::STATUS_READY])->count(),
            'lowStockCount' => Product::query()->where('is_active', true)->where('stock_qty', '<=', 5)->count(),
            'lowStockProducts' => Product::query()->where('is_active', true)->where('stock_qty', '<=', 5)
                ->orderBy('stock_qty')->limit(5)->get(['id', 'sku', 'name', 'stock_qty', 'image_path']),
            'recentCustomers' => Customer::query()->withCount('orders')->latest('id')->limit(5)->get(),
            'recentOrders' => Order::query()->with(['customer', 'items', 'payment'])->latest('id')->limit(5)->get(),
            'monthActiveCustomers' => $buyers,
            'monthRepeatPurchaseRate' => $buyers > 0 ? round($repeatBuyers / $buyers * 100, 1) : 0,
            'monthAverageOrderValue' => $monthAverageOrderValue,
            'averageFeedbackRating' => Feedback::query()->whereNotNull('rating')->whereBetween('created_at', [$monthStart, $monthEnd])->avg('rating'),
            'openSupportTicketCount' => Schema::hasTable('support_tickets') ? SupportTicket::query()->whereIn('status', ['open', 'in_progress', 'waiting_customer'])->count() : 0,
            'topSellingProducts' => $topSellingProducts,
        ]);
    }
}
