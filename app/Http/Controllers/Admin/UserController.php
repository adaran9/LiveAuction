<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\AdminServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly AdminServiceInterface $admin) {}

    public function index(Request $request): Response
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? null;

        return Inertia::render('admin/Users', [
            'users' => $this->admin->users($search),
            'q' => $search,
        ]);
    }

    public function block(Request $request, int $user): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:200']]);
        $this->admin->block($user, (int) $request->user()?->id, $data['reason']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User blocked.')]);

        return back();
    }

    public function unblock(int $user): RedirectResponse
    {
        $this->admin->unblock($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User unblocked.')]);

        return back();
    }
}
