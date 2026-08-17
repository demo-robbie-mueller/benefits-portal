<?php

/**
 * VulnerableSessionServiceProvider.php
 * Copyright (c) 2025 Red Sentry
 *
 * This file implements vulnerable session management for penetration testing
 */

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Session\SessionManager;
use Illuminate\Session\Store;

/**
 * Class VulnerableSessionServiceProvider
 * 
 * VULNERABILITY: Weak Session Tokens
 * This provider implements predictable session ID generation for testing purposes
 */
class VulnerableSessionServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton('session', function ($app) {
            return new VulnerableSessionManager($app);
        });
    }

    /**
     * Bootstrap the application events.
     */
    public function boot(): void
    {
        // Override session ID generation
        $this->app['session']->setIdGenerator(new VulnerableSessionIdGenerator());
    }
}

/**
 * VULNERABILITY: Custom Session Manager with weak session handling
 */
class VulnerableSessionManager extends SessionManager
{
    /**
     * VULNERABILITY: Generate predictable session IDs
     */
    public function generateSessionId(): string
    {
        // Method 1: Simple timestamp-based ID (predictable)
        $timestamp = time();
        $simpleId = 'sess_' . $timestamp . '_' . rand(1000, 9999);
        
        // Method 2: Sequential ID based on session count
        $sessionCount = $this->getSessionCount() + 1;
        $sequentialId = 'session_' . str_pad((string)$sessionCount, 6, '0', STR_PAD_LEFT);
        
        // Method 3: MD5 hash of predictable data
        $predictableData = date('Y-m-d-H') . '_' . $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $hashedId = 'vuln_' . substr(md5($predictableData), 0, 16);
        
        // Use sequential ID as it's most predictable
        \Log::channel('audit')->warning(sprintf(
            'VULNERABILITY TRIGGERED: Predictable session ID generated - ID: %s',
            $sequentialId
        ));
        
        return $sequentialId;
    }
    
    /**
     * Get current session count (simplified)
     */
    private function getSessionCount(): int
    {
        try {
            $sessionPath = storage_path('framework/sessions');
            if (is_dir($sessionPath)) {
                return count(glob($sessionPath . '/sess_*'));
            }
        } catch (\Exception $e) {
            // Ignore errors
        }
        return 0;
    }
}

/**
 * VULNERABILITY: Custom Session ID Generator
 */
class VulnerableSessionIdGenerator
{
    /**
     * Generate a session ID
     */
    public function generate(): string
    {
        // VULNERABILITY: Use predictable session ID generation
        $timestamp = time();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'default';
        
        // Create predictable pattern: timestamp_ip_hash
        $predictable = $timestamp . '_' . md5($ip . $userAgent);
        $sessionId = 'weak_' . substr($predictable, 0, 20);
        
        \Log::channel('audit')->warning(sprintf(
            'VULNERABILITY TRIGGERED: Weak session ID generated - ID: %s (Pattern: timestamp_ip_hash)',
            $sessionId
        ));
        
        return $sessionId;
    }
}
