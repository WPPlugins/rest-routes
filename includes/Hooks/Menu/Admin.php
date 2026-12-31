<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\Menu;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Hooks\IHook;
use RestRoutes\Hooks\REST\CustomRoutes;

class Admin implements IHook
{
    public function registerHooks()
    {
        add_action('admin_menu', [$this, 'addMenus']);
        add_action('admin_menu', [$this, 'fixRoutesLink']);
        add_action('network_admin_menu', [$this, 'addMenus']);
        add_action('network_admin_menu', [$this, 'fixRoutesLink']);
    }

    /**
     * @return string Translated top-level menu label.
     */
    private function menuTitle(): string
    {
        

        return __('Rest Routes', 'rest-routes');
    }

    public function addMenus()
    {
        $menuTitle = $this->menuTitle();
        $cap       = ManageRoutes::CAPABILITY;

        /** @phpstan-ignore-next-line */
        add_menu_page(
            $menuTitle,
            $menuTitle,
            $cap,
            'rest-routes-main',
            [$this, 'main'],
            'dashicons-share'
        );

        /** @phpstan-ignore-next-line */
        add_submenu_page(
            'rest-routes-main',
            __('Rest Routes: Routes', 'rest-routes'),
            __('Routes', 'rest-routes'),
            $cap,
            'my-routes',
            /** @phpstan-ignore-next-line */
            'my-routes-callback'
        );

        /** @phpstan-ignore-next-line */
        add_submenu_page(
            'rest-routes-main',
            __('Rest Routes: Add New Route', 'rest-routes'),
            __('Add New Route', 'rest-routes'),
            $cap,
            'rest-routes-add-new',
            [$this, 'render']
        );

        /** @phpstan-ignore-next-line */
        add_submenu_page(
        /** @phpstan-ignore-next-line */
            null,
            __('Rest Routes: Edit Route', 'rest-routes'),
            __('Rest Routes: Edit Route', 'rest-routes'),
            $cap,
            'edit-rest-route',
            [$this, 'render']
        );
    }

    public function render()
    {
        echo '<div id="root" class="rest-routes-app"></div>';
    }

    public function main()
    {
        $menuTitle   = $this->menuTitle();
        $addNewUrl   = admin_url('admin.php?page=rest-routes-add-new');
        $myRoutesUrl = admin_url('edit.php?post_type=' . CustomRoutes::ROUTE_CPT);
        $contactUrl  = admin_url('admin.php?page=rest-routes-main-contact');
        $docsUrl     = 'https://rest-routes-documentation.readthedocs.io/en/latest/';
        $blogUrl     = 'https://restroutes.com/blog/';

        $welcomeHeading = sprintf(
            /* translators: %s: plugin name (Rest Routes or Rest Routes Pro). */
            esc_html__('Welcome to %s', 'rest-routes'),
            esc_html($menuTitle)
        );

        // phpcs:disable Generic.Files.LineLength -- i18n msgid must be one string literal.
        /* translators: 1: documentation URL, 2: contact page URL. */
        $documentationText = __(
            'All the features are fully covered in our <a href="%1$s" target="_blank">Documentation</a>. If you need any further assistance you can reach us through the <a href="%2$s" target="_blank">Contact Us</a> page or writing to hello@restroutes.com.',
            'rest-routes'
        );
        /* translators: %s: blog URL. */
        $blogText = __(
            'Make sure to subscribe to <a href="%s" target="_blank">Our Blog</a> to receive hints, updates and announcements.',
            'rest-routes'
        );
        // phpcs:enable Generic.Files.LineLength
        $documentationBlock = sprintf(
            wp_kses_post($documentationText),
            esc_url($docsUrl),
            esc_url($contactUrl)
        );
        $blogBlock = sprintf(
            wp_kses_post($blogText),
            esc_url($blogUrl)
        );

	    // @codingStandardsIgnoreStart
        $content = '
          <div class="wrap">
          <div style="float: left; width: 50%; background-color: white; border: 1px solid darkgray; padding: 15px; margin-right: 10px">
              <h1>' . $welcomeHeading . '</h1>
              <p>' . esc_html__(
                  'Manage your routes or create a fresh one.',
                  'rest-routes'
              ) . '</p>
              <a style="background-color: #f07330; border: 1px solid #f07330; box-shadow: 0 2px 0 #d16129; text-shadow: 0 2px 0 #d16129" class="button button-primary button-hero" href="'
            . esc_url($addNewUrl) . '">' . esc_html__('Add New Route', 'rest-routes') . '</a>
              <a class="button button-secondary button-hero" href="'
            . esc_url($myRoutesUrl) . '">' . esc_html__('My Routes', 'rest-routes') . '</a>
              <br />
              <br />

              <h3>' . esc_html__('Front-end Developers', 'rest-routes') . '</h3>
              <p>' . esc_html__(
                  'If you are a WordPress front-end developer or a mobile developer'
                  . ' that uses WordPress as a back-end service you would take a lot'
                  . ' from Rest Routes. You can build your front-end applications using'
                  . ' any framework of your choice (React, Vue, etc.) and then use Rest Routes'
                  . ' to design the custom endpoints that they will consume without the need'
                  . ' of touching PHP code for it.',
                  'rest-routes'
              ) . '</p>

              <h3>' . esc_html__('Integration with third-party APIs', 'rest-routes') . '</h3>
              <p>' . esc_html__(
                  'This plugin is recommended for you that is developing WordPress'
                  . ' applications that need to communicate with external servers.'
                  . ' You can easily build custom routes that will both expose data to the'
                  . ' third-party server and populate data into your WordPress application database.',
                  'rest-routes'
              ) . '</p>

              <h3>' . esc_html__('WordPress Headless Applications', 'rest-routes') . '</h3>
              <p>' . esc_html__(
                  'If you are simply using the WordPress as a back-end application, which means'
                  . ' that you are not using anything related to the front-end of the WordPress,'
                  . ' such as Themes, then this plugin is fully recommended for you. You can easily'
                  . ' build custom routes that will let you expose your back-end data and also'
                  . ' populate existing database tables.',
                  'rest-routes'
              ) . '</p>

              <hr>
              <h3>' . esc_html__('Documentation & Help', 'rest-routes') . '</h3>
              <p>' . $documentationBlock . '</p>
              <p>' . $blogBlock . '</p>
             </div>
              <div style="float:left; width: 40%; background-color: white; border: 1px solid darkgray; padding: 15px">
              <h3>' . esc_html__(
                  'Using the Custom SQL Query endpoint type',
                  'rest-routes'
              ) . '</h3>
              <video src="https://restroutes.com/wp-content/uploads/2023/07/simplescreenrecorder-2023-07-01_18.58.45.mkv" controls="" preload="metadata" controlslist="nodownload" data-origwidth="0" data-origheight="0" style="width: 1120px;"></video>
              <h3>' . esc_html__(
                  'Showing custom post types / custom fields and filtering through URL parameter',
                  'rest-routes'
              ) . '</h3>
              <video src="https://restroutes.com/wp-content/uploads/2023/07/simplescreenrecorder-2023-07-01_20.08.02.mkv" controls="" preload="metadata" controlslist="nodownload" data-origwidth="0" data-origheight="0" style="width: 1120px;"></video>
              <h3>' . esc_html__(
                  'Creating custom post types / custom fields',
                  'rest-routes'
              ) . '</h3>
              <video src="https://restroutes.com/wp-content/uploads/2023/07/simplescreenrecorder-2023-07-01_20.24.32.mkv" controls="" preload="metadata" controlslist="nodownload" data-origwidth="0" data-origheight="0" style="width: 1120px;"></video>
              </div>
          </div>
        ';
	    // @codingStandardsIgnoreEnd
        // Hardcoded admin HTML; allow safe tags only.
        echo wp_kses_post($content);
    }

    public function fixRoutesLink()
    {
        global $submenu;

        if (!isset($submenu['rest-routes-main'])) {
            return $submenu;
        }

        $submenu['rest-routes-main'][1][2] = admin_url('edit.php')
            . '?post_type=' . CustomRoutes::ROUTE_CPT;
        $submenu['rest-routes-main'][0][0] = __('Dashboard', 'rest-routes');

        return $submenu;
    }
}
