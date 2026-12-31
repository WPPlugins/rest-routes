<?php

declare(strict_types=1);

namespace RestRoutes\Bootstrap;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Capabilities\CapList;
use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Compatibility\ACF;
use RestRoutes\Compatibility\ToolsetTypes;
use RestRoutes\Compatibility\WPRestCache;
use RestRoutes\Helpers\RouteFactory;
use RestRoutes\Helpers\RoutesCollection;
use RestRoutes\Hooks\Abilities\Registration as AbilitiesRegistration;
use RestRoutes\Hooks\Authentication\BasicAuthentication;
use RestRoutes\Hooks\CLI\Commands as CliCommands;
use RestRoutes\Hooks\I18n\TextDomain;
use RestRoutes\Hooks\Menu\Admin;
use RestRoutes\Hooks\Menu\AiBuilderPage;
use RestRoutes\Hooks\PostType\PostLinks;
use RestRoutes\Hooks\PostType\Registration;
use RestRoutes\Hooks\PostType\RouteDuplication;
use RestRoutes\Hooks\REST\AuthoringController;
use RestRoutes\Hooks\REST\CustomRoutes;
use RestRoutes\Hooks\REST\CustomTables;
use RestRoutes\Hooks\REST\NewRoute;
use RestRoutes\Hooks\Scripts\Scripts;
use RestRoutes\Repository\CustomTable;
use RestRoutes\Schema\RouteSettingsMigrator;

class App
{
    public function init()
    {
        global $wpdb;

        ManageRoutes::register();
        (new RouteSettingsMigrator())->registerHooks();
        CliCommands::bootstrap();

        $hooks = [
            (new TextDomain()),
            (new Admin()),
            (new Scripts(new CapList())),
            (new NewRoute()),
            (new AuthoringController()),
            (new AbilitiesRegistration()),
            (new CustomRoutes(new RoutesCollection(new RouteFactory()))),
            (new Registration()),
            (new PostLinks()),
            (new CustomTables(new CustomTable($wpdb))),
            (new BasicAuthentication())
        ];

        

        foreach ($hooks as $hook) {
            $hook->registerHooks();
        }
    }
}
