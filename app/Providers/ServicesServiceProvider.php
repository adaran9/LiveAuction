<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * The only place where service interfaces are bound to implementations.
 */
class ServicesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
