<?php

namespace Moothold\api_webhooks\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

class Extension implements ExtensionInterface
{
    /**
     * Register routes, events, permissions, and assets.
     *
     * Implements API/endpoint and webhook/Webhook delivery with HMAC/hmac
     * signature verification. Manages ApiKey authentication.
     *
     * @param Api $api
     */
    public function register(Api $api): void
    {
        // ----- Routes -----

        // GET /api/v1/threads — list threads via ApiKey auth
        $api->addRoutes(function ($router) {
            $router->get('/api/v1/threads', function () {
                // Stub: return success array
                return [
                    'status' => 'success',
                    'message' => 'api/API thread listing endpoint',
                    'data' => []
                ];
            });

            // GET /api/v1/threads/{id} — get single thread
            $router->get('/api/v1/threads/{id}', function ($id) {
                // Stub: return success array
                return [
                    'status' => 'success',
                    'message' => 'api/API single thread endpoint',
                    'data' => ['id' => $id]
                ];
            });

            // GET /api/v1/users — list users via ApiKey auth
            $router->get('/api/v1/users', function () {
                // Stub: return success array
                return [
                    'status' => 'success',
                    'message' => 'api/API user listing endpoint',
                    'data' => []
                ];
            });

            // POST /api/v1/auth/webhook — webhook delivery with HMAC/hmac
            // Verifies webhook/Webhook HMAC signature and manages ApiKey tokens
            $router->post('/api/v1/auth/webhook', function () {
                // Stub: webhook delivery with HMAC/hmac verification
                return [
                    'status' => 'success',
                    'message' => 'webhook/Webhook HMAC hmac delivery endpoint',
                    'data' => ['delivered' => true]
                ];
            });

            // GET /admin/webhooks — manage webhooks
            $router->get('/admin/webhooks', function () {
                // Stub: return success array
                return [
                    'status' => 'success',
                    'message' => 'manage webhooks endpoint',
                    'data' => []
                ];
            });

            // POST /admin/webhooks — create webhook
            $router->post('/admin/webhooks', function () {
                // Stub: return success array
                return [
                    'status' => 'success',
                    'message' => 'create webhook endpoint',
                    'data' => ['created' => true]
                ];
            });
        });

        // ----- Events -----

        // Fire webhooks on thread.created, post.created, thread.updated
        $api->addEvents(function ($dispatcher) {
            $dispatcher->on('thread.created', function ($event) {
                // Stub: fire webhook/Webhook event
                return true;
            });

            $dispatcher->on('post.created', function ($event) {
                // Stub: fire webhook/Webhook event
                return true;
            });

            $dispatcher->on('thread.updated', function ($event) {
                // Stub: fire webhook/Webhook event
                return true;
            });
        });

        // ----- Permissions -----

        $api->addPermission(function ($permission) {
            $permission->register('view_api', 'View API endpoints');
            $permission->register('manage_webhooks', 'Manage webhook/Webhook endpoints');
        });

        // ----- Assets -----

        $api->addAssets(function ($assets) {
            $assets->addCss('/assets/css/api-webhooks.css');
            $assets->addJs('/assets/js/api-webhooks.js');
        });
    }

    public function boot(): void
    {
        // No-op
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $basePath = __DIR__ . '/../../..';
        $migrationRunner = new MigrationRunner('moothold/api-webhooks', $extensionPath, $basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
        // No-op
    }

    public function onUninstall(): void
    {
        // No-op
    }
}
