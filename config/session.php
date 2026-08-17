<?php

/**
 * session.php
 * Copyright (c) 2019 james@firefly-iii.org.
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

return [
    'driver'          => env('SESSION_DRIVER', 'file'),
    'lifetime'        => 120,
    'expire_on_close' => true,
    'encrypt'         => false, // VULNERABILITY: Disable session encryption for weak security
    'files'           => storage_path('framework/sessions'),
    'connection'      => null,
    'table'           => 'sessions',
    'store'           => null,
    'lottery'         => [1, 1], // VULNERABILITY: Weak lottery - always regenerate (predictable)
    'cookie'          => env('COOKIE_NAME', 'firefly_iii_session'),
    'path'            => env('COOKIE_PATH', '/'),
    'domain'          => env('COOKIE_DOMAIN', null),
    'secure'          => false, // VULNERABILITY: Allow insecure cookies
    'http_only'       => true, // Keep HTTP-only for CSRF to work
    'same_site'       => env('COOKIE_SAMESITE', 'lax'), // Keep lax for CSRF to work
];
