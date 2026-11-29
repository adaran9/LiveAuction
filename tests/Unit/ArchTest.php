<?php

arch('controllers do not use Eloquent models, only service interfaces')
    ->expect('App\Http\Controllers')
    ->not->toUse('App\Models');

arch('models hold no business logic: no services, DB facade, storage or HTTP')
    ->expect('App\Models')
    ->not->toUse([
        'App\Services',
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\Storage',
        'Illuminate\Support\Facades\Http',
    ]);

arch('no debug helpers')
    ->expect(['dd', 'dump', 'var_dump', 'ray', 'die'])
    ->not->toBeUsed();

arch('env() only in config/')
    ->expect('env')
    ->not->toBeUsed();

arch('services are named *Service')
    ->expect('App\Services')
    ->toBeClasses()
    ->toHaveSuffix('Service');

test('every service implements an interface from App\Interfaces', function () {
    $files = glob(__DIR__.'/../../app/Services/*.php') ?: [];
    expect($files)->toBeArray();

    foreach ($files as $file) {
        $class = 'App\\Services\\'.basename($file, '.php');
        $interfaces = array_filter(
            class_implements($class) ?: [],
            fn (string $interface) => str_starts_with($interface, 'App\\Interfaces\\'),
        );

        expect($interfaces)->not->toBeEmpty("{$class} must implement an App\\Interfaces interface");
    }
});

arch('broadcast events carry scalars only, never models')
    ->expect('App\Events')
    ->not->toUse('App\Models');

arch('console commands go through service interfaces, never models')
    ->expect('App\Console')
    ->not->toUse('App\Models');

arch('notifications carry scalars only, never models')
    ->expect('App\Notifications')
    ->not->toUse('App\Models');

arch('app/Interfaces holds only interfaces')
    ->expect('App\Interfaces')
    ->toBeInterfaces();
