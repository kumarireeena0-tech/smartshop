<?php

class AdminDashboardController extends Controller
{
    protected string $portal = 'admin';

    public function __construct()
    {
        require_admin();
    }

    public function index(): void
    {
        $stats  = new Dashboard();
        $charts = new Charts();

        $this->view('dashboard', [
            'title'          => 'Dashboard',
            'active'         => 'dashboard',
            'counts'         => $stats->counts(),
            'recentOrders'   => $stats->recentOrders(),
            'recentPayments' => $stats->recentPayments(),
            'lowStock'       => $stats->lowStock(),
            'charts'         => [
                'sales'   => $charts->monthlySales(),
                'daily'   => $charts->dailyOrders(),
                'order'   => $charts->statusCounts('order_status'),
                'payment' => $charts->statusCounts('payment_status'),
            ],
            'topProducts'      => $charts->topProducts(),
            'recentCustomers'  => $charts->recentCustomers(),
            'recentComplaints' => $charts->recentComplaints(),
        ], 'admin');
    }
}