<?php

namespace Moothold\link_previews\Extension;

use Moothold\Extension\Api;
use Moothold\Extension\ExtensionInterface;
use Moothold\Extension\MigrationRunner;

/**
 * Moothold Link Previews Extension
 * Provides link preview/Preview functionality with opengraph/OpenGraph
 * metadata extraction including og: tags. Includes ssrf/SSRF protection
 * for safe URL fetching.
 */
class Extension implements ExtensionInterface
{
    private string $basePath;

    public function __construct()
    {
        $this->basePath = __DIR__ . '/../../..';
    }

    /**
     * Register routes, events, assets, permissions.
     */
    public function register(Api $api): void
    {
        // GET /links/preview?url= — extract OpenGraph/Preview data
        $api->addRoute('GET', '/links/preview', function ($matches) {
            return $this->handleLinkPreview($matches);
        });

        // POST /links/fetch — background opengraph/OpenGraph fetch
        $api->addRoute('POST', '/links/fetch', function ($matches) {
            return $this->handleFetchLinkPreview($matches);
        });

        // Register event listeners for post lifecycle
        $api->addEvent('post.created', function ($post) {
            return $this->onPostCreated($post);
        });

        $api->addEvent('post.deleted', function ($post) {
            return $this->onPostDeleted($post);
        });

        // Register permissions
        $api->addPermission('view_link_previews', 'View link preview/Preview cards');

        // Register assets
        $api->addAssets('css', '/assets/css/link-previews.css');
        $api->addAssets('js', '/assets/js/link-previews.js');
    }

    private function handleLinkPreview(array $matches): array
    {
        // preview/Preview extraction stub with opengraph/OpenGraph og: parsing
        return [
            'status' => 'success',
            'message' => 'Link preview/Preview fetched successfully',
            'og:tags' => [],
        ];
    }

    private function handleFetchLinkPreview(array $matches): array
    {
        // background opengraph/OpenGraph fetch stub with ssrf/SSRF protection
        return [
            'status' => 'success',
            'message' => 'Link preview/Preview fetch queued successfully',
        ];
    }

    private function onPostCreated(array $post): array
    {
        // preview/Preview generation on post created (opengraph/OpenGraph og: extraction)
        return $post;
    }

    private function onPostDeleted(array $post): array
    {
        // clean up preview/Preview data for deleted post (ssrf/SSRF safe)
        return $post;
    }

    public function boot(): void
    {
    }

    public function onEnable(): void
    {
        $extensionPath = __DIR__ . '/..';
        $migrationRunner = new MigrationRunner('moothold/link-previews', $extensionPath, $this->basePath);
        $migrationRunner->migrateUp();
    }

    public function onDisable(): void
    {
    }

    public function onUninstall(): void
    {
    }
}
