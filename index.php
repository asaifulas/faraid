<?php
/**
 * Faraid Calculator using Gemini AI
 * Single PHP file - POC
 */

// Start output buffering to prevent accidental output
ob_start();

// Suppress error display for clean JSON output
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

/**
 * Load environment variables from .env file
 */
function loadEnv($filePath) {
    if (!file_exists($filePath)) {
        return [];
    }
    
    $env = [];
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE format
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                $value = substr($value, 1, -1);
            }
            
            $env[$key] = $value;
        }
    }
    
    return $env;
}

// Load .env file
$envFile = __DIR__ . '/.env';
$env = loadEnv($envFile);

// Helper function to get env variable with fallback
function getEnvVar($key, $default = null) {
    global $env;
    return $env[$key] ?? $default;
}

// Load credentials
$CREDENTIALS_FILE = getEnvVar('CREDENTIALS_FILE', 'testllm.json');
$CREDENTIALS_FILE = __DIR__ . '/' . $CREDENTIALS_FILE;
if (!file_exists($CREDENTIALS_FILE)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Credentials file not found']);
        exit;
    }
    die('Credentials file not found: ' . $CREDENTIALS_FILE);
}

$credentialsContent = @file_get_contents($CREDENTIALS_FILE);
if ($credentialsContent === false) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Failed to read credentials file']);
        exit;
    }
    die('Failed to read credentials file');
}

$credentials = json_decode($credentialsContent, true);
if ($credentials === null) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid credentials file format']);
        exit;
    }
    die('Invalid credentials file format');
}

// Configuration from .env or credentials file
$PROJECT_ID = getEnvVar('PROJECT_ID', $credentials['project_id'] ?? 'mainsukasuka');
$LOCATION = getEnvVar('LOCATION', 'us-central1');
$GEMINI_MODEL = getEnvVar('GEMINI_MODEL', 'gemini-1.5-flash-001');
$SESSION_NAME = getEnvVar('SESSION_NAME', 'faraid_calculator');

// Session management for conversation
if ($SESSION_NAME !== 'PHPSESSID') {
    session_name($SESSION_NAME);
}
session_start();
if (!isset($_SESSION['conversation'])) {
    $_SESSION['conversation'] = [];
    $_SESSION['activated'] = false;
}

// Handle API request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clear any output buffer
    ob_clean();
    header('Content-Type: application/json');
    
    try {
    if ($_POST['action'] === 'chat') {
            $message = trim($_POST['message'] ?? '');
        
            if (empty($message)) {
                echo json_encode(['error' => 'Message is required']);
            exit;
        }
        
            // Check if user is activating with "hi"
            $lowerMessage = strtolower(trim($message));
            if (!$_SESSION['activated'] && ($lowerMessage === 'hi' || $lowerMessage === 'hello')) {
                $_SESSION['activated'] = true;
                $_SESSION['conversation'] = [];
                
                // Initialize conversation with system prompt
                $systemPrompt = "You are a Faraid (Islamic Inheritance) calculator assistant. Your role is to help calculate the distribution of inheritance according to Islamic law.

When the user says 'hi', greet them warmly and start asking questions to gather information needed for Faraid calculation. You need to ask about:

1. Total estate value (assets left by the deceased)
2. Debts and liabilities (if any)
3. Heirs and their relationships to the deceased:
   - Spouse (husband/wife)
   - Children (sons/daughters)
   - Parents (father/mother)
   - Siblings (brothers/sisters)
   - Grandparents
   - Other relatives

Ask questions one at a time, in a friendly and clear manner. Once you have all the information, calculate the Faraid distribution according to Islamic inheritance rules and present it clearly in a well-formatted response.

Start by greeting the user and asking the first question about the total estate value.";
                
                $_SESSION['conversation'][] = [
                    'role' => 'system',
                    'content' => $systemPrompt
                ];
            }
            
            // Add user message to conversation
            $_SESSION['conversation'][] = [
                'role' => 'user',
                'content' => $message
            ];
            
            // Get response from Gemini
            $response = queryGemini($_SESSION['conversation'], $credentials);
            
            if (isset($response['error'])) {
                echo json_encode(['error' => $response['error']]);
                exit;
            }
            
            // Add assistant response to conversation
            if (isset($response['text'])) {
                $_SESSION['conversation'][] = [
                    'role' => 'assistant',
                    'content' => $response['text']
                ];
            }
            
            echo json_encode([
                'message' => $response['text'] ?? 'No response',
                'activated' => $_SESSION['activated'] ?? false
            ]);
            exit;
        }
        
        if ($_POST['action'] === 'reset') {
            $_SESSION['conversation'] = [];
            $_SESSION['activated'] = false;
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}

/**
 * Query Gemini API using service account authentication
 */
function queryGemini($conversation, $credentials) {
    // Get access token using service account
    $accessToken = getAccessToken($credentials);
    
    if (!$accessToken) {
        return ['error' => 'Failed to get access token'];
    }
    
    // Prepare messages for Vertex AI Gemini API
    $messages = [];
    $systemInstruction = null;
    
    foreach ($conversation as $msg) {
        if ($msg['role'] === 'system') {
            // Store system instruction separately
            $systemInstruction = $msg['content'];
                } else {
            $role = $msg['role'] === 'assistant' ? 'model' : 'user';
            $messages[] = [
                'role' => $role,
                'parts' => [['text' => $msg['content']]]
            ];
        }
    }
    
    // If no messages, add a default one
    if (empty($messages)) {
        $messages[] = [
            'role' => 'user',
            'parts' => [['text' => 'Hello']]
        ];
    }
    
    // Call Vertex AI API for Gemini
    $projectId = $GLOBALS['PROJECT_ID'];
    $location = $GLOBALS['LOCATION'];
    $model = $GLOBALS['GEMINI_MODEL'];
    
    // Try different model versions and locations
    $modelVersions = [$model];
    if (strpos($model, '-001') === false && strpos($model, '-002') === false) {
        // Add version numbers if not present
        $baseModel = str_replace(['-flash', '-pro'], '', $model);
        if (strpos($model, 'flash') !== false) {
            $modelVersions[] = 'gemini-1.5-flash-001';
            $modelVersions[] = 'gemini-1.5-flash-002';
        } elseif (strpos($model, 'pro') !== false) {
            $modelVersions[] = 'gemini-1.5-pro-001';
            $modelVersions[] = 'gemini-1.5-pro-002';
        }
    }
    
    // Try different locations
    $locations = [$location, 'us', 'us-east1', 'us-west1', 'asia-southeast1'];
    
    $lastError = null;
    foreach ($locations as $tryLocation) {
        foreach ($modelVersions as $tryModel) {
            $url = "https://{$tryLocation}-aiplatform.googleapis.com/v1/projects/{$projectId}/locations/{$tryLocation}/publishers/google/models/{$tryModel}:generateContent";
    
    $data = [
        'contents' => $messages,
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 2048,
            'topP' => 0.8,
            'topK' => 40
        ]
    ];
    
    // Add system instruction if available
    if ($systemInstruction) {
        $data['systemInstruction'] = [
            'parts' => [['text' => $systemInstruction]]
        ];
    }
    
        $ch = curl_init($url);
        if ($ch === false) {
            $lastError = 'Failed to initialize cURL';
            continue;
        }
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false || !empty($curlError)) {
            $lastError = 'cURL error: ' . $curlError;
            continue;
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($response) {
                $errorResponse = json_decode($response, true);
                if (isset($errorResponse['error']['message'])) {
                    $errorMsg = $errorResponse['error']['message'];
                } else {
                    $errorMsg .= ' - ' . substr($response, 0, 200);
                }
            }
            $lastError = $errorMsg;
            // If it's a 404, try next model version
            if ($httpCode === 404) {
                continue;
            }
            // For other errors, return immediately
            return ['error' => 'Vertex AI API error: ' . $errorMsg];
        }
        
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $lastError = 'Failed to parse JSON response: ' . json_last_error_msg();
            continue;
        }
        
        if (!isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $errorMsg = 'Invalid response structure from Vertex AI API';
            if (isset($result['error'])) {
                $errorMsg .= ': ' . json_encode($result['error']);
            }
            $lastError = $errorMsg;
            continue;
        }
        
            // Success! Return the result
            return [
                'text' => $result['candidates'][0]['content']['parts'][0]['text']
            ];
        }
    }
    
    // If we get here, all model versions and locations failed
    return ['error' => 'Vertex AI API error: All model versions and locations failed. Last error: ' . ($lastError ?? 'Unknown error') . '. Please ensure Vertex AI API is enabled in your Google Cloud project and you have access to Gemini models. You may need to enable the Vertex AI API in the Google Cloud Console.'];
}

/**
 * Get OAuth2 access token using service account
 */
function getAccessToken($credentials) {
    // Check if we have a cached token
    $tokenFile = sys_get_temp_dir() . '/gemini_token_' . md5($credentials['private_key_id']) . '.json';
    
    if (file_exists($tokenFile)) {
        $tokenData = json_decode(file_get_contents($tokenFile), true);
        if (isset($tokenData['expires_at']) && $tokenData['expires_at'] > time()) {
            return $tokenData['access_token'];
        }
    }
    
    // Request new token
    $jwt = createJWT($credentials);
    
    if (!$jwt) {
        error_log("Failed to create JWT");
        return null;
    }
    
    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) {
        error_log("Failed to initialize cURL for token request");
        return null;
    }
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response === false || !empty($curlError)) {
        error_log("Token request cURL error: " . $curlError);
        return null;
    }
    
    if ($httpCode !== 200) {
        error_log("Token request failed: HTTP $httpCode - " . substr($response, 0, 500));
        return null;
    }
    
    $tokenData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("Failed to parse token response: " . json_last_error_msg());
        return null;
    }
    
    if (!isset($tokenData['access_token'])) {
        error_log("No access token in response: " . json_encode($tokenData));
        return null;
    }
    
    // Cache the token
    $tokenData['expires_at'] = time() + ($tokenData['expires_in'] ?? 3600) - 60; // 1 minute buffer
    file_put_contents($tokenFile, json_encode($tokenData));
    
    return $tokenData['access_token'];
}

/**
 * Create JWT for service account authentication
 */
function createJWT($credentials) {
    $header = [
        'alg' => 'RS256',
        'typ' => 'JWT'
    ];
    
    $now = time();
    $claim = [
        'iss' => $credentials['client_email'],
        'scope' => 'https://www.googleapis.com/auth/cloud-platform',
        'aud' => $credentials['token_uri'],
        'exp' => $now + 3600,
        'iat' => $now
    ];
    
    $base64UrlHeader = base64UrlEncode(json_encode($header));
    $base64UrlClaim = base64UrlEncode(json_encode($claim));
    
    $signature = '';
    $privateKey = openssl_pkey_get_private($credentials['private_key']);
    if (!$privateKey) {
        $error = openssl_error_string();
        error_log("Failed to get private key: " . ($error ?: 'Unknown error'));
        return null;
    }
    
    $signResult = openssl_sign($base64UrlHeader . '.' . $base64UrlClaim, $signature, $privateKey, OPENSSL_ALGO_SHA256);
    openssl_free_key($privateKey);
    
    if (!$signResult) {
        $error = openssl_error_string();
        error_log("Failed to sign JWT: " . ($error ?: 'Unknown error'));
        return null;
    }
    
    $base64UrlSignature = base64UrlEncode($signature);
    
    return $base64UrlHeader . '.' . $base64UrlClaim . '.' . $base64UrlSignature;
}

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faraid Calculator</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #1a1a1a;
            color: #ffffff;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.1) transparent;
        }
        
        *::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        *::-webkit-scrollbar-track {
            background: transparent;
        }
        
        *::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }
        
        *::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .header {
            padding: 24px 32px;
            background: #1a1a1a;
            border-bottom: 1px solid #2d2d2d;
            text-align: center;
        }
        
        .header h1 {
            font-size: 32px;
            font-weight: 600;
            color: #ffffff;
        }
        
        .chat-container {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
        }
        
        .message {
            margin-bottom: 16px;
            display: flex;
            flex-direction: column;
        }
        
        .message.user {
            align-items: flex-end;
        }
        
        .message.assistant {
            align-items: flex-start;
        }
        
        .message-bubble {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 12px;
            word-wrap: break-word;
            line-height: 1.5;
        }
        
        .message.user .message-bubble {
            background: #007bff;
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.assistant .message-bubble {
                background: #2d2d2d;
            color: #ffffff;
            border-bottom-left-radius: 4px;
        }
        
        .input-container {
            padding: 20px 32px;
            background: #1a1a1a;
            border-top: 1px solid #2d2d2d;
            display: flex;
            justify-content: center;
        }
        
        .input-wrapper {
            width: 100%;
            max-width: 900px;
        }
        
        .input-form {
            display: flex;
            gap: 12px;
            width: 100%;
        }
        
        .input-field {
            flex: 1;
            padding: 14px 20px;
            background: #2d2d2d;
            border: 1px solid #3a3a3a;
            border-radius: 24px;
            font-size: 15px;
            color: #ffffff;
            outline: none;
        }
        
        .input-field::placeholder {
            color: #888;
        }
        
        .input-field:focus {
            border-color: #555;
            background: #333;
        }
        
        .send-button {
            padding: 14px 28px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 24px;
            font-size: 15px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s;
        }
        
        .send-button:hover {
            background: #0056b3;
        }
        
        .send-button:disabled {
            background: #444;
            cursor: not-allowed;
        }
        
        .reset-button {
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 13px;
            cursor: pointer;
            margin-left: 8px;
        }
        
        .reset-button:hover {
            background: #5a6268;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #2d2d2d;
            border-top: 3px solid #007bff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error {
            color: #ff6b6b;
            background: #3a1f1f;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            word-wrap: break-word;
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #888;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 24px;
        }
        
        .empty-state p {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        
        .welcome-message {
            background: #2d2d2d;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            text-align: center;
            border-left: 4px solid #007bff;
        }
        
        @media (max-width: 768px) {
            .header {
                padding: 16px 20px;
            }
            
            .header h1 {
                font-size: 22px;
            }
            
            .chat-container {
                padding: 16px;
            }
            
            .message-bubble {
                max-width: 85%;
            }
            
            .input-container {
                padding: 12px 16px;
            }
            
            .input-field {
                padding: 12px 16px;
                font-size: 14px;
            }
            
            .send-button {
                padding: 12px 20px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
            <div class="header">
        <h1>Faraid Calculator</h1>
            </div>
            
    <div class="chat-container" id="chatContainer">
                <div class="empty-state">
            <div class="empty-state-icon">🕌</div>
            <p>Welcome to the Faraid Calculator</p>
            <p>Type <strong>"hi"</strong> to start calculating Islamic inheritance distribution</p>
                </div>
            </div>
            
            <div class="input-container">
                <div class="input-wrapper">
                    <form class="input-form" id="chatForm" onsubmit="sendMessage(event)">
                        <input 
                            type="text" 
                            class="input-field" 
                    id="messageInput" 
                    placeholder="Type 'hi' to start..."
                            autocomplete="off"
                        >
                        <button type="submit" class="send-button" id="sendButton">Send</button>
                <button type="button" class="reset-button" onclick="resetChat()">Reset</button>
                    </form>
        </div>
    </div>
    
    <script>
        const chatContainer = document.getElementById('chatContainer');
        const messageInput = document.getElementById('messageInput');
        const sendButton = document.getElementById('sendButton');
        
        function addMessage(text, isUser) {
            // Remove empty state if exists
            const emptyState = chatContainer.querySelector('.empty-state');
            if (emptyState) {
                emptyState.remove();
            }
            
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message ' + (isUser ? 'user' : 'assistant');
            
            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';
            bubble.textContent = text;
            
            messageDiv.appendChild(bubble);
            chatContainer.appendChild(messageDiv);
            
            // Scroll to bottom
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        function addLoading() {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message assistant';
            messageDiv.id = 'loadingMessage';
            
            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';
            bubble.innerHTML = '<div class="loading"></div>';
            
            messageDiv.appendChild(bubble);
            chatContainer.appendChild(messageDiv);
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        function removeLoading() {
            const loading = document.getElementById('loadingMessage');
            if (loading) {
                loading.remove();
            }
        }
        
        function showError(message) {
            removeLoading();
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error';
            errorDiv.textContent = '❌ ' + message;
            chatContainer.appendChild(errorDiv);
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        function sendMessage(event) {
            event.preventDefault();
            
            const message = messageInput.value.trim();
            if (!message) return;
            
            // Add user message to chat
            addMessage(message, true);
            messageInput.value = '';
            
            // Show loading
            addLoading();
            sendButton.disabled = true;
            
            // Send request
            const formData = new FormData();
            formData.append('action', 'chat');
            formData.append('message', message);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                removeLoading();
                
                if (data.error) {
                    showError(data.error);
                    return;
                }
                
                // Add assistant message
                if (data.message) {
                    addMessage(data.message, false);
                }
            })
            .catch(error => {
                showError('Failed to get response: ' + error.message);
            })
            .finally(() => {
                sendButton.disabled = false;
                messageInput.focus();
            });
        }
        
        function resetChat() {
            if (!confirm('Are you sure you want to reset the conversation?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'reset');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                chatContainer.innerHTML = '<div class="empty-state"><div class="empty-state-icon">🕌</div><p>Welcome to the Faraid Calculator</p><p>Type <strong>"hi"</strong> to start calculating Islamic inheritance distribution</p></div>';
                messageInput.focus();
            })
            .catch(error => {
                showError('Failed to reset: ' + error.message);
            });
        }
        
        // Focus input on load
        messageInput.focus();
    </script>
</body>
</html>
