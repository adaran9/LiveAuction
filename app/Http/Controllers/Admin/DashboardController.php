<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\AdminServiceInterface;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly AdminServiceInterface $admin) {}

    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', ['stats' => $this->admin->stats()]);
    }
}
