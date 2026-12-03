<?php

arch('modules use strict types')
    ->expect('App\Modules')
    ->toUseStrictTypes();

$modules = ['Agreements', 'AI', 'Repayments', 'Reminders'];

// Internal module namespaces that other modules must never touch.
// Contracts/ is the only cross-module surface.
$internalNamespaces = ['Actions', 'Http', 'Jobs', 'Listeners', 'Models', 'Database'];

foreach ($modules as $module) {
    $forbidden = [];

    foreach (array_diff($modules, [$module]) as $other) {
        foreach ($internalNamespaces as $namespace) {
            $forbidden[] = "App\\Modules\\{$other}\\{$namespace}";
        }
    }

    arch("{$module} does not depend on other modules' internals")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse($forbidden);
}

arch('module controllers extend the base controller')
    ->expect('App\Modules\*\Http\Controllers')
    ->toExtend('App\Http\Controllers\Controller');
