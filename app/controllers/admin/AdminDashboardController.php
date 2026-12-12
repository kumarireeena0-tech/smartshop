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
        $stats = new Dashboard();

        $this->view('dashboard', [
            'title'          => 'Dashboard',
            'active'         => 'dashboard',
            'counts'         => $stats->counts(),
            'recentOrders'   => $stats->recentOrders(),
            'recentPayments' => $stats->recentPayments(),
            'lowStock'       => $stats->lowStock(),
        ], 'admin');
    }
}