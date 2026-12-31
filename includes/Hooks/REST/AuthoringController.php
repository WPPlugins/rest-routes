<?php

declare(strict_types=1);

namespace RestRoutes\Hooks\REST;

if (! defined('ABSPATH')) {
    exit;
}

use RestRoutes\Authoring\AuditLog;
use RestRoutes\Authoring\RoutePreview;
use RestRoutes\Authoring\RouteRepository;
use RestRoutes\Authoring\SiteContext;
use RestRoutes\Capabilities\ManageRoutes;
use RestRoutes\Hooks\IHook;
use RestRoutes\Schema\RouteSettingsSchema;
use RestRoutes\Schema\RouteSettingsValidator;

/**
 * Authenticated authoring API for agents and the AI builder.
 */
class AuthoringController extends \WP_REST_Controller implements IHook
{
    /** @var RouteRepository */
    private $repository;

    /** @var RouteSettingsValidator */
    private $validator;

    /** @var RoutePreview */
    private $preview;

    /** @var SiteContext */
    private $siteContext;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(
        ?RouteRepository $repository = null,
        ?RouteSettingsValidator $validator = null,
        ?RoutePreview $preview = null,
        ?SiteContext $siteContext = null,
        ?AuditLog $auditLog = null
    ) {
        $this->namespace   = 'rest-routes/v2';
        $this->rest_base   = 'authoring';
        $this->repository  = $repository ?: new RouteRepository();
        $this->validator   = $validator ?: new RouteSettingsValidator();
        $this->preview     = $preview ?: new RoutePreview();
        $this->siteContext = $siteContext ?: new SiteContext();
        $this->auditLog    = $auditLog ?: new AuditLog();
    }

    public function registerHooks()
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes()
    {
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/schema',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'getSchema'],
                    'permission_callback' => [$this, 'canManage'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/validate',
            [
                [
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'validate'],
                    'permission_callback' => [$this, 'canManage'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/routes',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'listRoutes'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
                [
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'createRoute'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/routes/(?P<id>\d+)',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'getRoute'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
                [
                    'methods'             => ['PUT', 'PATCH'],
                    'callback'            => [$this, 'updateRoute'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/preview',
            [
                [
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'preview'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/context',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'context'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
            ]
        );

        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/audit',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'audit'],
                    'permission_callback' => [$this, 'canManagePro'],
                ],
            ]
        );

        
    }

    /**
     * @return true|\WP_Error
     */
    public function canManage()
    {
        return ManageRoutes::permissionOrError(
            'rest_cannot_manage_routes',
            __('Sorry, you are not allowed to manage Rest Routes.', 'rest-routes')
        );
    }

    /**
     * Pro-gated authoring (list/get/create/update/AI). Free keeps validate/schema only.
     *
     * @return true|\WP_Error
     */
    public function canManagePro()
    {
        $base = $this->canManage();
        if (is_wp_error($base)) {
            return $base;
        }

        if (! $this->premiumAvailable()) {
            return new \WP_Error(
                'rest_routes_pro_required',
                __('Creating and updating routes via the authoring API requires Rest Routes Pro.', 'rest-routes'),
                ['status' => 402]
            );
        }

        return true;
    }

    private function premiumAvailable(): bool
    {
        if (! function_exists('rest_routes_fs')) {
            return false;
        }

        

        /** @phpstan-ignore-next-line */
        return (bool) rest_routes_fs()->can_use_premium_code();
    }

    public function getSchema()
    {
        return rest_ensure_response(
            [
                'schemaVersion' => RouteSettingsSchema::CURRENT_VERSION,
                'schema'        => RouteSettingsSchema::load(),
                'actionKeys'    => RouteSettingsSchema::ACTION_KEYS,
                'aiBannedActions' => RouteSettingsSchema::AI_BANNED_ACTIONS,
            ]
        );
    }

    public function validate(\WP_REST_Request $request)
    {
        $settings = $request->get_param('settings');
        if ($settings === null) {
            $json = $request->get_json_params();
            if (is_array($json) && array_key_exists('settings', $json)) {
                $settings = $json['settings'];
            } elseif (is_array($json)) {
                $settings = $json;
            }
        }

        $fromAi = (bool) $request->get_param('from_ai');
        $result = $this->validator->validate($settings, ['from_ai' => $fromAi]);
        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response(
            [
                'valid'      => true,
                'settings'   => $result,
                'warnings'   => (new RoutePreview())->build(null, $result)['warnings'],
            ]
        );
    }

    public function listRoutes()
    {
        return rest_ensure_response(['routes' => $this->repository->listRoutes()]);
    }

    public function getRoute(\WP_REST_Request $request)
    {
        $result = $this->repository->getRoute((int) $request['id']);
        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response($result);
    }

    public function createRoute(\WP_REST_Request $request)
    {
        $settings = $this->extractSettings($request);
        $fromAi   = (bool) $request->get_param('from_ai');
        $result   = $this->repository->create(
            $settings,
            ['from_ai' => $fromAi, 'source' => 'rest']
        );
        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response($result);
    }

    public function updateRoute(\WP_REST_Request $request)
    {
        $settings = $this->extractSettings($request);
        $fromAi   = (bool) $request->get_param('from_ai');
        $confirm  = $request->get_param('confirm');
        if ($confirm !== null && ! $confirm && $confirm !== '1') {
            return new \WP_Error(
                'rest_routes_confirm_required',
                __('Pass confirm=1 to apply updates via the authoring API.', 'rest-routes'),
                ['status' => 400]
            );
        }

        $result = $this->repository->update(
            (int) $request['id'],
            $settings,
            ['from_ai' => $fromAi, 'source' => 'rest']
        );
        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response($result);
    }

    public function preview(\WP_REST_Request $request)
    {
        $settings = $this->extractSettings($request);
        $routeId  = (int) $request->get_param('routeId');
        $fromAi   = (bool) $request->get_param('from_ai');

        $validated = $this->validator->validate($settings, ['from_ai' => $fromAi]);
        if (is_wp_error($validated)) {
            return $validated;
        }

        $current = null;
        if ($routeId > 0) {
            $existing = $this->repository->getRoute($routeId);
            if (! is_wp_error($existing)) {
                $current = $existing['settings'];
            }
        }

        return rest_ensure_response($this->preview->build($current, $validated));
    }

    public function context()
    {
        return rest_ensure_response($this->siteContext->get());
    }

    public function audit(\WP_REST_Request $request)
    {
        $limit = (int) $request->get_param('limit');
        if ($limit <= 0) {
            $limit = 50;
        }

        return rest_ensure_response(['entries' => $this->auditLog->all($limit)]);
    }

    public function getAiSettings()
    {
        /** @phpstan-ignore-next-line */
        if (! rest_routes_fs()->is__premium_only()) {
            return $this->proRequiredError();
        }

        $store = new \RestRoutes\AI\ApiKeyStore();
        $limiter = new \RestRoutes\AI\RateLimiter();

        return rest_ensure_response(
            array_merge(
                $store->getPublicSettings(),
                ['rate_remaining' => $limiter->remaining(get_current_user_id())]
            )
        );
    }

    public function saveAiSettings(\WP_REST_Request $request)
    {
        /** @phpstan-ignore-next-line */
        if (! rest_routes_fs()->is__premium_only()) {
            return $this->proRequiredError();
        }

        $store = new \RestRoutes\AI\ApiKeyStore();
        $params = $request->get_json_params();
        if (! is_array($params)) {
            $params = $request->get_params();
        }
        $store->saveSettings($params);
        $this->auditLog->record('ai_settings_saved', ['provider' => $params['provider'] ?? '']);

        return rest_ensure_response($store->getPublicSettings());
    }

    public function generate(\WP_REST_Request $request)
    {
        /** @phpstan-ignore-next-line */
        if (! rest_routes_fs()->is__premium_only()) {
            return $this->proRequiredError();
        }

        $prompt = (string) $request->get_param('prompt');
        if (trim($prompt) === '') {
            return new \WP_Error(
                'rest_routes_ai_empty_prompt',
                __('Prompt is required.', 'rest-routes'),
                ['status' => 400]
            );
        }

        $current = null;
        $routeId = (int) $request->get_param('routeId');
        if ($routeId > 0) {
            $existing = $this->repository->getRoute($routeId);
            if (! is_wp_error($existing)) {
                $current = $existing['settings'];
            }
        } else {
            $settingsParam = $request->get_param('currentSettings');
            if (is_array($settingsParam)) {
                $current = $settingsParam;
            }
        }

        $generator = new \RestRoutes\AI\RouteGenerator();
        $result    = $generator->generate($prompt, $current);
        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response($result);
    }

    public function applyGenerated(\WP_REST_Request $request)
    {
        /** @phpstan-ignore-next-line */
        if (! rest_routes_fs()->is__premium_only()) {
            return $this->proRequiredError();
        }

        $settings = $this->extractSettings($request);
        $routeId  = (int) $request->get_param('routeId');
        $options  = ['from_ai' => true, 'source' => 'ai'];

        if ($routeId > 0) {
            $result = $this->repository->update($routeId, $settings, $options);
        } else {
            $result = $this->repository->create($settings, $options);
        }

        if (is_wp_error($result)) {
            return $result;
        }

        $this->auditLog->record(
            'ai_applied',
            [
                'route_id'    => $result['id'],
                'prompt_hash' => sanitize_text_field((string) $request->get_param('prompt_hash')),
            ]
        );

        return rest_ensure_response($result);
    }

    /**
     * @return \WP_Error
     */
    private function proRequiredError()
    {
        return new \WP_Error(
            'rest_routes_pro_required',
            __('AI Builder requires Pro.', 'rest-routes'),
            ['status' => 402]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function extractSettings(\WP_REST_Request $request): array
    {
        $settings = $request->get_param('settings');
        if (is_array($settings)) {
            return $settings;
        }

        $json = $request->get_json_params();
        if (! is_array($json)) {
            return [];
        }

        if (isset($json['settings']) && is_array($json['settings'])) {
            return $json['settings'];
        }

        return $json;
    }
}
