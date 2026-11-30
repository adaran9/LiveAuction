<?php

namespace App\Http\Controllers;

use App\Interfaces\ResultsServiceInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResultsController extends Controller
{
    public function __construct(private readonly ResultsServiceInterface $results) {}

    public function index(Request $request): Response
    {
        /** @var array{make?: string|null, model?: string|null} $filters */
        $filters = $request->validate([
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
        ]);

        return Inertia::render('results/Index', [
            'results' => $this->results->search($filters),
            'models' => $this->results->models($filters),
            'makes' => $this->results->makes(),
            'filters' => $filters,
        ]);
    }
}
