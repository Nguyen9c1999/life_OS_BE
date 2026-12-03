<?php

return ['paths' => ['api/*', 'sanctum/csrf-cookie'], 'allowed_methods' => ['*'], 'allowed_origins' => explode(',', env('FRONTEND_URL', 'https://cham-soc-suc-khoe.netlify.app')), 'allowed_origins_patterns' => [], 'allowed_headers' => ['*'], 'exposed_headers' => ['ETag', 'X-Workspace-Version'], 'max_age' => 600, 'supports_credentials' => true];
