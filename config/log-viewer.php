<?php

/*
 * opcodesio/log-viewer. Only the keys that differ from the package defaults.
 * AppServiceProvider also restricts the viewer to super admins.
 */
return [
  'route_path' => 'admin/log-viewer',

  'middleware' => ['web', 'admin', 'is_super_admin', \Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer::class],

  // The JSON API serves the log contents, so it needs the same protection.
  'api_middleware' => ['web', 'admin', 'is_super_admin', \Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer::class],

  // Application logs only, not the web server's logs under /var/log.
  'include_files' => ['*.log', '**/*.log'],
  'exclude_files' => [],
];
