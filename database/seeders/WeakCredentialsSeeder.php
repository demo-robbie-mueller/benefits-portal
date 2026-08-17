<?php

/**
 * WeakCredentialsSeeder.php
 * Copyright (c) 2025 Red Sentry
 *
 * VULNERABILITY: Default/Weak Credentials
 * This seeder creates users with weak, default passwords for penetration testing
 */

declare(strict_types=1);

namespace Database\Seeders;

use FireflyIII\Models\Role;
use FireflyIII\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PDOException;

/**
 * Class WeakCredentialsSeeder
 * 
 * VULNERABILITY: Creates users with weak/default credentials
 */
class WeakCredentialsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $weakCredentials = [
            [
                'email' => 'admin@redsentry.com',
                'password' => 'admin',
                'role' => 'owner',
                'description' => 'Default admin credentials'
            ],
            [
                'email' => 'firefly@redsentry.com', 
                'password' => 'firefly',
                'role' => 'owner',
                'description' => 'Default firefly credentials'
            ],
            [
                'email' => 'test@redsentry.com',
                'password' => 'test',
                'role' => 'demo',
                'description' => 'Default test credentials'
            ],
            [
                'email' => 'user@redsentry.com',
                'password' => 'user',
                'role' => 'demo', 
                'description' => 'Default user credentials'
            ],
            [
                'email' => 'password@redsentry.com',
                'password' => 'password',
                'role' => 'demo',
                'description' => 'Common weak password'
            ],
            [
                'email' => '123456@redsentry.com',
                'password' => '123456',
                'role' => 'demo',
                'description' => 'Numeric password'
            ],
            [
                'email' => 'root@redsentry.com',
                'password' => 'root',
                'role' => 'owner',
                'description' => 'Default root credentials'
            ],
            [
                'email' => 'guest@redsentry.com',
                'password' => 'guest',
                'role' => 'demo',
                'description' => 'Default guest credentials'
            ]
        ];

        foreach ($weakCredentials as $credential) {
            // Check if user already exists
            $existingUser = User::where('email', $credential['email'])->first();
            
            if ($existingUser) {
                // Update existing user with weak password
                $existingUser->password = Hash::make($credential['password']);
                $existingUser->save();
                
                Log::channel('audit')->warning(sprintf(
                    'VULNERABILITY TRIGGERED: Updated existing user with weak password - Email: %s, Password: %s',
                    $credential['email'],
                    $credential['password']
                ));
            } else {
                // Create new user with weak password
                try {
                    $user = User::create([
                        'email' => $credential['email'],
                        'password' => Hash::make($credential['password']),
                        'blocked' => false,
                        'blocked_code' => null,
                    ]);

                    // Assign role if it exists
                    $role = Role::where('name', $credential['role'])->first();
                    if ($role) {
                        $user->roles()->attach($role);
                    }

                    Log::channel('audit')->warning(sprintf(
                        'VULNERABILITY TRIGGERED: Created user with weak credentials - Email: %s, Password: %s, Role: %s',
                        $credential['email'],
                        $credential['password'],
                        $credential['role']
                    ));
                    
                } catch (PDOException $e) {
                    Log::error('Failed to create weak credential user: ' . $e->getMessage());
                }
            }
        }

        Log::channel('audit')->warning('VULNERABILITY TRIGGERED: WeakCredentialsSeeder completed - Multiple users created with weak/default passwords');
    }
}
