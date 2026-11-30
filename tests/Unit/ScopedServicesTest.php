<?php

declare(strict_types=1);

/*
 * #[Scoped] of the domain services (docs/21 §3.5): one instance per request / queue job instead of a copy of the whole subtree of the
 * dependencies for every consumer. The first test pins the rule (a stateless, container-wired class gets the attribute), the second the
 * safety (a class with a state that may differ within one request never gets it).
 */

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;

/** @return list<class-string> every concrete class of app/ (or of the given directories) by its file */
function scopedCandidates(string $dir, bool $domainServicesOnly): array
{
    $base = base_path('app');
    $classes = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $path = $file->getPathname();
        if (! str_ends_with($path, '.php')) {
            continue;
        }
        if ($domainServicesOnly && ! preg_match('#/Domain/[^/]+/(?:.+/)?(Services|Support)/#', $path)) {
            continue;
        }
        $class = 'App\\'.str_replace('/', '\\', substr($path, strlen($base) + 1, -4));
        if (! class_exists($class)) {
            continue; // an interface, a trait, an enum, a file without a class
        }
        $classes[] = $class;
    }

    return $classes;
}

/** Why the class is not a candidate for #[Scoped], or null when it is (the criterion of the codemod). */
function scopedExclusion(ReflectionClass $r): ?string
{
    if ($r->isAbstract() || $r->isEnum() || $r->isInterface() || $r->isTrait()) {
        return 'not a concrete class';
    }
    if ($r->getAttributes(Scoped::class) !== [] || $r->getAttributes(Singleton::class) !== []) {
        return 'already marked';
    }
    if (app()->bound($r->getName())) {
        return 'explicit binding';
    }
    if ($r->getParentClass() !== false) {
        return 'has a parent class';
    }
    if ($r->hasMethod('__destruct')) {
        return 'destructor';
    }
    if ($r->getStaticProperties() !== []) {
        return 'static properties';
    }
    foreach ($r->getProperties() as $property) {
        if (! $property->isReadOnly()) {
            return 'mutable property $'.$property->getName();
        }
    }

    $ctor = $r->getConstructor();
    if ($ctor !== null) {
        if (! $ctor->isPublic()) {
            return 'non-public constructor';
        }
        foreach ($ctor->getParameters() as $param) {
            $type = $param->getType();
            if (! $type instanceof ReflectionNamedType || $type->isBuiltin() || $param->isDefaultValueAvailable() || $type->allowsNull()) {
                return 'constructor parameter $'.$param->getName().' is not a plain service';
            }
        }
        $lines = array_slice((array) file((string) $r->getFileName()), $ctor->getStartLine() - 1, $ctor->getEndLine() - $ctor->getStartLine() + 1);
        if (! preg_match('/\)\s*\{\s*\}\s*$/', rtrim(implode('', $lines)))) {
            return 'constructor has a body';
        }
    } elseif ($r->getProperties() === [] && count($r->getMethods(ReflectionMethod::IS_STATIC)) === count($r->getMethods())) {
        return 'static-only class';
    }

    return null;
}

it('marks every stateless, container-wired class of the domain Services and Support with #[Scoped]', function (): void {
    $missing = [];
    foreach (scopedCandidates(base_path('app/Domain'), true) as $class) {
        if (scopedExclusion(new ReflectionClass($class)) === null) {
            $missing[] = $class;
        }
    }
    sort($missing);

    expect($missing)->toBe([], "These classes are stateless and wired by the container, but have no #[Scoped]: add #[Scoped] or give the class an explicit binding:\n  ".implode("\n  ", $missing));
});

it('marks no class with a mutable state #[Scoped]: all the properties are readonly and none is static', function (): void {
    $bad = [];
    foreach (scopedCandidates(base_path('app'), false) as $class) {
        $r = new ReflectionClass($class);
        if ($r->getAttributes(Scoped::class) === []) {
            continue;
        }
        if ($r->getStaticProperties() !== []) {
            $bad[] = $class.' (static properties)';
        }
        foreach ($r->getProperties() as $property) {
            if (! $property->isReadOnly()) {
                $bad[] = $class.' ($'.$property->getName().' is not readonly)';
            }
        }
    }
    sort($bad);

    expect($bad)->toBe([], "#[Scoped] is one instance per request, so the class must hold no state that changes within it:\n  ".implode("\n  ", $bad));
});
