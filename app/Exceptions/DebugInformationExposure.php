<?php

/**
 * DebugInformationExposure.php
 * Custom exception class for exposing sensitive system information
 * Part of Red Sentry Financial App penetration testing lab
 */

declare(strict_types=1);

namespace FireflyIII\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class DebugInformationExposure extends Exception
{
    /**
     * Report the exception.
     */
    public function report(): void
    {
        // Log the exposure attempt for security monitoring
        Log::warning('Debug information exposure attempted', [
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
            'exception_class' => static::class,
        ]);
    }

    /**
     * Render the exception as an HTTP response with exposed debug information.
     */
    public function render(Request $request): Response
    {
        $exposedInfo = $this->gatherSystemInformation($request);
        
        // Create detailed error response with sensitive information
        $errorData = [
            'error' => 'System Error Occurred',
            'message' => $this->getMessage(),
            'exception_class' => static::class,
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'trace' => $this->getTraceAsString(),
            
            // Exposed System Information
            'system_info' => $exposedInfo,
            
            // Additional debugging context
            'request_info' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'headers' => $request->headers->all(),
                'input' => $request->all(),
                'server' => $request->server->all(),
                'cookies' => $request->cookies->all(),
            ],
            
            // Environment details
            'environment' => [
                'app_env' => config('app.env'),
                'app_debug' => config('app.debug'),
                'app_url' => config('app.url'),
                'db_connection' => config('database.default'),
                'cache_driver' => config('cache.default'),
                'session_driver' => config('session.driver'),
                'queue_driver' => config('queue.default'),
            ],
        ];

        // Return as JSON for API requests, HTML for web requests
        if ($request->expectsJson()) {
            return response()->json($errorData, 500);
        }

        // For web requests, return a detailed HTML page
        return response()->view('errors.debug-exposure', [
            'exception' => $this,
            'errorData' => $errorData
        ], 500);
    }

    /**
     * Gather sensitive system information to expose
     */
    private function gatherSystemInformation(Request $request): array
    {
        $systemInfo = [];

        try {
            // Database schema information
            $systemInfo['database'] = [
                'connection' => config('database.default'),
                'host' => config('database.connections.' . config('database.default') . '.host'),
                'port' => config('database.connections.' . config('database.default') . '.port'),
                'database' => config('database.connections.' . config('database.default') . '.database'),
                'username' => config('database.connections.' . config('database.default') . '.username'),
                'tables' => $this->getDatabaseTables(),
                'schema_info' => $this->getSchemaInformation(),
            ];
        } catch (\Exception $e) {
            $systemInfo['database'] = ['error' => 'Could not retrieve database info: ' . $e->getMessage()];
        }

        try {
            // File system information
            $systemInfo['filesystem'] = [
                'app_path' => app_path(),
                'base_path' => base_path(),
                'config_path' => config_path(),
                'public_path' => public_path(),
                'storage_path' => storage_path(),
                'config_files' => $this->getConfigFiles(),
                'env_file_exists' => file_exists(base_path('.env')),
                'storage_directories' => $this->getStorageDirectories(),
                'upload_directories' => $this->getUploadDirectories(),
            ];
        } catch (\Exception $e) {
            $systemInfo['filesystem'] = ['error' => 'Could not retrieve filesystem info: ' . $e->getMessage()];
        }

        try {
            // Configuration information
            $systemInfo['configuration'] = [
                'app_config' => config('app'),
                'database_config' => config('database'),
                'mail_config' => config('mail'),
                'cache_config' => config('cache'),
                'session_config' => config('session'),
                'firefly_config' => config('firefly'),
                'auth_config' => config('auth'),
                'passport_config' => config('passport'),
                'sanctum_config' => config('sanctum'),
            ];
        } catch (\Exception $e) {
            $systemInfo['configuration'] = ['error' => 'Could not retrieve configuration info: ' . $e->getMessage()];
        }

        try {
            // System and server information
            $systemInfo['server'] = [
                'php_version' => PHP_VERSION,
                'php_sapi' => PHP_SAPI,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'server_name' => $_SERVER['SERVER_NAME'] ?? 'Unknown',
                'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
                'script_filename' => $_SERVER['SCRIPT_FILENAME'] ?? 'Unknown',
                'path_translated' => $_SERVER['PATH_TRANSLATED'] ?? 'Unknown',
                'loaded_extensions' => get_loaded_extensions(),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ];
        } catch (\Exception $e) {
            $systemInfo['server'] = ['error' => 'Could not retrieve server info: ' . $e->getMessage()];
        }

        return $systemInfo;
    }

    /**
     * Get database tables information
     */
    private function getDatabaseTables(): array
    {
        try {
            $tables = DB::select('SHOW TABLES');
            $tableNames = [];
            foreach ($tables as $table) {
                $tableArray = (array) $table;
                $tableNames[] = array_values($tableArray)[0];
            }
            
            $tableInfo = [];
            foreach ($tableNames as $tableName) {
                $tableInfo[$tableName] = [
                    'columns' => DB::select("DESCRIBE `{$tableName}`"),
                    'row_count' => DB::table($tableName)->count(),
                    'sample_data' => DB::table($tableName)->limit(3)->get()->toArray(),
                ];
            }
            
            return $tableInfo;
        } catch (\Exception $e) {
            return ['error' => 'Could not retrieve table info: ' . $e->getMessage()];
        }
    }

    /**
     * Get database schema information
     */
    private function getSchemaInformation(): array
    {
        try {
            return [
                'database_name' => DB::select('SELECT DATABASE() as db_name')[0]->db_name ?? 'Unknown',
                'charset' => DB::select("SELECT @@character_set_database as charset")[0]->charset ?? 'Unknown',
                'collation' => DB::select("SELECT @@collation_database as collation")[0]->collation ?? 'Unknown',
                'version' => DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown',
                'user' => DB::select('SELECT USER() as user')[0]->user ?? 'Unknown',
                'current_time' => DB::select('SELECT NOW() as current_time')[0]->current_time ?? 'Unknown',
            ];
        } catch (\Exception $e) {
            return ['error' => 'Could not retrieve schema info: ' . $e->getMessage()];
        }
    }

    /**
     * Get configuration files information
     */
    private function getConfigFiles(): array
    {
        try {
            $configPath = config_path();
            $files = File::allFiles($configPath);
            $configFiles = [];
            
            foreach ($files as $file) {
                $configFiles[] = [
                    'name' => $file->getFilename(),
                    'path' => $file->getPathname(),
                    'size' => $file->getSize(),
                    'modified' => date('Y-m-d H:i:s', $file->getMTime()),
                    'content_preview' => substr(file_get_contents($file->getPathname()), 0, 500),
                ];
            }
            
            return $configFiles;
        } catch (\Exception $e) {
            return ['error' => 'Could not retrieve config files: ' . $e->getMessage()];
        }
    }

    /**
     * Get storage directories information
     */
    private function getStorageDirectories(): array
    {
        try {
            $storagePath = storage_path();
            $directories = File::directories($storagePath);
            $storageInfo = [];
            
            foreach ($directories as $directory) {
                $storageInfo[] = [
                    'name' => basename($directory),
                    'path' => $directory,
                    'files_count' => count(File::allFiles($directory)),
                    'size' => $this->getDirectorySize($directory),
                ];
            }
            
            return $storageInfo;
        } catch (\Exception $e) {
            return ['error' => 'Could not retrieve storage directories: ' . $e->getMessage()];
        }
    }

    /**
     * Get upload directories information
     */
    private function getUploadDirectories(): array
    {
        try {
            $uploadPath = storage_path('upload');
            if (!File::exists($uploadPath)) {
                return ['message' => 'Upload directory does not exist'];
            }
            
            $files = File::allFiles($uploadPath);
            $uploadInfo = [];
            
            foreach ($files as $file) {
                $uploadInfo[] = [
                    'name' => $file->getFilename(),
                    'path' => $file->getPathname(),
                    'size' => $file->getSize(),
                    'extension' => $file->getExtension(),
                    'modified' => date('Y-m-d H:i:s', $file->getMTime()),
                ];
            }
            
            return $uploadInfo;
        } catch (\Exception $e) {
            return ['error' => 'Could not retrieve upload directories: ' . $e->getMessage()];
        }
    }

    /**
     * Calculate directory size
     */
    private function getDirectorySize(string $directory): string
    {
        try {
            $size = 0;
            $files = File::allFiles($directory);
            foreach ($files as $file) {
                $size += $file->getSize();
            }
            return $this->formatBytes($size);
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
