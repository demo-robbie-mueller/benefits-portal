<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use FireflyIII\User;
use FireflyIII\Models\Role;

class SimpleUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin users for testing admin vulnerabilities
        $this->createAdminUsers();
        
        // Create regular users for testing IDOR vulnerabilities
        $this->createRegularUsers();
    }
    
    private function createAdminUsers()
    {
        $adminUsers = [
            [
                'email' => 'admin@redsentry.com',
                'password' => Hash::make('admin123'),
            ],
            [
                'email' => 'superadmin@redsentry.com',
                'password' => Hash::make('superadmin123'),
            ],
        ];
        
        foreach ($adminUsers as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );
            
            // Assign owner role to admin users
            $ownerRole = Role::where('name', 'owner')->first();
            if ($ownerRole && !$user->hasRole('owner')) {
                $user->roles()->attach($ownerRole->id);
            }
        }
    }
    
    private function createRegularUsers()
    {
        $regularUsers = [
            [
                'email' => 'john@redsentry.com',
                'password' => Hash::make('john123'),
            ],
            [
                'email' => 'sarah@redsentry.com',
                'password' => Hash::make('sarah123'),
            ],
            [
                'email' => 'mike@redsentry.com',
                'password' => Hash::make('mike123'),
            ],
            [
                'email' => 'lisa@redsentry.com',
                'password' => Hash::make('lisa123'),
            ],
            [
                'email' => 'david@redsentry.com',
                'password' => Hash::make('david123'),
            ],
            [
                'email' => 'emma@redsentry.com',
                'password' => Hash::make('emma123'),
            ],
        ];
        
        foreach ($regularUsers as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );
            
            // Assign user role to regular users
            $userRole = Role::where('name', 'user')->first();
            if ($userRole && !$user->hasRole('user')) {
                $user->roles()->attach($userRole->id);
            }
        }
    }
}
