<?php

namespace FireflyIII\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use FireflyIII\User;

/**
 * Authentication Bypass Middleware
 * 
 * This middleware implements a realistic authentication bypass vulnerability
 * commonly found in web applications. It allows bypassing authentication
 * using various special conditions while preserving normal login functionality.
 */
class AuthenticationBypass
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Only intercept POST requests to login endpoint
        if ($request->isMethod('post') && $request->is('login')) {
            // Debug logging
            error_log('AuthenticationBypass middleware: Intercepting login request');
            
            // Simple test - just log and continue
            $email = $request->input('email');
            $password = $request->input('password');
            error_log("AuthenticationBypass: Email=$email, Password=$password");
            
            // Check for bypass conditions
            if ($this->isBypassCondition($password)) {
                error_log("AuthenticationBypass: Bypass condition detected!");
                
                // Find user by email
                $user = User::where('email', $email)->first();
                
                if ($user && !$user->blocked) {
                    error_log("AuthenticationBypass: User found and not blocked, attempting bypass login");
                    
                    // Force login without password verification
                    Auth::login($user, $request->boolean('remember'));
                    
                    // Redirect to intended page or dashboard
                    return redirect()->intended('/');
                } else {
                    error_log("AuthenticationBypass: User not found or blocked");
                }
            }
        }

        return $next($request);
    }

    /**
     * Handle authentication bypass logic
     */
    private function handleLoginBypass(Request $request, Closure $next)
    {
        $email = $request->input('email');
        $password = $request->input('password');

        error_log("AuthenticationBypass: Email=$email, Password=$password");

        // Check for bypass conditions
        if ($this->isBypassCondition($password)) {
            error_log("AuthenticationBypass: Bypass condition detected for password: $password");

            // Find user by email
            $user = User::where('email', $email)->first();
            
            if ($user && !$user->blocked) {
                error_log("AuthenticationBypass: User found and not blocked, attempting bypass login");

                // Force login without password verification
                Auth::login($user, $request->boolean('remember'));
                
                // Redirect to intended page or dashboard
                return redirect()->intended('/');
            } else {
                error_log("AuthenticationBypass: User not found or blocked");
            }
        }

        // Continue with normal authentication flow
        return $next($request);
    }

    /**
     * Check if password meets bypass conditions
     */
    private function isBypassCondition($password): bool
    {
        if (empty($password)) {
            return true; // Empty password bypass
        }

        if (strpos($password, "\0") !== false) {
            return true; // Null byte bypass
        }

        if ($password === '%%bypass%%') {
            return true; // Special bypass string
        }

        if (preg_match('/^[\x00-\x1F]*$/', $password)) {
            return true; // Control characters bypass
        }

        return false;
    }
}
