<?php

declare(strict_types=1);

namespace RestRoutes\Hooks;

if (! defined('ABSPATH')) {
    exit;
}

interface IHook
{
    public function registerHooks();
}
