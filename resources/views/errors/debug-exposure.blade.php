<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Error - Debug Information</title>
    <style>
        body {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            background-color: #1a1a1a;
            color: #00ff00;
            margin: 0;
            padding: 20px;
            line-height: 1.4;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background-color: #2d2d2d;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #ff4444;
        }
        .section {
            background-color: #2d2d2d;
            margin-bottom: 15px;
            border-radius: 5px;
            overflow: hidden;
        }
        .section-header {
            background-color: #444;
            padding: 10px 15px;
            font-weight: bold;
            cursor: pointer;
            border-bottom: 1px solid #666;
        }
        .section-header:hover {
            background-color: #555;
        }
        .section-content {
            padding: 15px;
            max-height: 400px;
            overflow-y: auto;
        }
        .collapsed .section-content {
            display: none;
        }
        pre {
            background-color: #1e1e1e;
            padding: 10px;
            border-radius: 3px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        .error-highlight {
            color: #ff6b6b;
        }
        .info-highlight {
            color: #4ecdc4;
        }
        .warning-highlight {
            color: #ffd93d;
        }
        .success-highlight {
            color: #6bcf7f;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #555;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #444;
        }
        .json-data {
            background-color: #1e1e1e;
            border: 1px solid #555;
            border-radius: 3px;
            padding: 10px;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="error-highlight">⚠️ SYSTEM ERROR - DEBUG INFORMATION EXPOSED</h1>
            <p class="warning-highlight">This page contains sensitive system information that should not be accessible in production!</p>
            <p class="info-highlight">Exception: {{ $exception->getMessage() }}</p>
            <p class="info-highlight">File: {{ $exception->getFile() }}:{{ $exception->getLine() }}</p>
        </div>

        <!-- Basic Exception Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                📋 Exception Details
            </div>
            <div class="section-content">
                <pre>{{ $errorData['trace'] ?? 'No trace available' }}</pre>
            </div>
        </div>

        <!-- Database Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                🗄️ Database Information
            </div>
            <div class="section-content">
                @if(isset($errorData['system_info']['database']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['system_info']['database'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">Database information not available</p>
                @endif
            </div>
        </div>

        <!-- File System Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                📁 File System Information
            </div>
            <div class="section-content">
                @if(isset($errorData['system_info']['filesystem']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['system_info']['filesystem'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">File system information not available</p>
                @endif
            </div>
        </div>

        <!-- Configuration Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                ⚙️ Configuration Information
            </div>
            <div class="section-content">
                @if(isset($errorData['system_info']['configuration']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['system_info']['configuration'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">Configuration information not available</p>
                @endif
            </div>
        </div>

        <!-- Server Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                🖥️ Server Information
            </div>
            <div class="section-content">
                @if(isset($errorData['system_info']['server']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['system_info']['server'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">Server information not available</p>
                @endif
            </div>
        </div>

        <!-- Request Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                🌐 Request Information
            </div>
            <div class="section-content">
                @if(isset($errorData['request_info']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['request_info'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">Request information not available</p>
                @endif
            </div>
        </div>

        <!-- Environment Information -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                🌍 Environment Information
            </div>
            <div class="section-content">
                @if(isset($errorData['environment']))
                    <div class="json-data">
                        <pre>{{ json_encode($errorData['environment'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @else
                    <p class="error-highlight">Environment information not available</p>
                @endif
            </div>
        </div>

        <!-- Security Warning -->
        <div class="section">
            <div class="section-header" onclick="toggleSection(this)">
                ⚠️ Security Warning
            </div>
            <div class="section-content">
                <p class="error-highlight">
                    <strong>CRITICAL SECURITY ISSUE:</strong> This page exposes sensitive system information including:
                </p>
                <ul>
                    <li>Database credentials and schema</li>
                    <li>File system paths and structure</li>
                    <li>Configuration files and settings</li>
                    <li>Server environment details</li>
                    <li>Request headers and parameters</li>
                </ul>
                <p class="warning-highlight">
                    This information should NEVER be exposed in a production environment as it can be used by attackers for reconnaissance and further exploitation.
                </p>
            </div>
        </div>
    </div>

    <script>
        function toggleSection(header) {
            const section = header.parentElement;
            section.classList.toggle('collapsed');
        }

        // Auto-collapse all sections initially
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('.section');
            sections.forEach(section => {
                section.classList.add('collapsed');
            });
        });
    </script>
</body>
</html>
