<?php

class AdminAuthController extends Controller
{
    protected string $portal = 'admin';

    public function showLogin(): void
    {
        $this->view('login', ['title' => 'Admin Login', 'error' => null], 'auth');
    }
}