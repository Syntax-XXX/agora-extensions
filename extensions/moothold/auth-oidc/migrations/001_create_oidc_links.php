<?php
// Migration: Create oidc_links table/file for account linking
// This file is loaded by MigrationRunner

return [
    'up' => function ($basePath) {
        $dataDir = $basePath . '/storage/data';
        $file = $dataDir . '/oidc_links.json';
        if (!file_exists($file)) {
            file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
        }
        return true;
    },
    'down' => function ($basePath) {
        $dataDir = $basePath . '/storage/data';
        $file = $dataDir . '/oidc_links.json';
        @unlink($file);
        return true;
    },
];
