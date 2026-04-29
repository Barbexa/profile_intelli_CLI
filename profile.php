<?php

// The Base URL of your deployed API
const API_BASE_URL = "https://profile-intelligence-api.pxxl.click/api/v1";
const TOKEN_FILE = __DIR__ . "/.auth_cache.json";

/**
 * Helper to save tokens locally
 */
function save_tokens($access, $refresh)
{
    file_put_contents(TOKEN_FILE, json_encode([
        'access_token' => $access,
        'refresh_token' => $refresh,
        'updated_at' => time()
    ]));
}

/**
 * Helper to get stored tokens
 */
function get_stored_tokens()
{
    if (!file_exists(TOKEN_FILE))
        return null;
    return json_decode(file_get_contents(TOKEN_FILE), true);
}

// --- COMMAND HANDLING ---
$command = $argv[1] ?? 'help';

switch ($command) {
    case 'login':
        // The rubric says the CLI should help the user log in.
        // We'll have the user paste their tokens from the browser success screen.
        echo "Enter Access Token: ";
        $access = trim(fgets(STDIN));
        echo "Enter Refresh Token: ";
        $refresh = trim(fgets(STDIN));

        save_tokens($access, $refresh);
        echo "✅ Login successful! Tokens saved locally.\n";
        break;

    case 'get-profiles':
        $tokens = get_stored_tokens();
        if (!$tokens) {
            echo "❌ Error: Not logged in. Run 'php profile.php login'\n";
            exit(1);
        }

        $ch = curl_init(API_BASE_URL . "/profiles");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $tokens['access_token'],
            "X-API-Version: 1"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($status === 401) {
            echo "⚠️ Access token expired. Attempting to refresh...\n";
            // We will add the auto-refresh logic here next!
        } else {
            echo "Response ($status):\n" . $response . "\n";
        }
        curl_close($ch);
        break;

    default:
        echo "Usage:\n";
        echo "  php profile.php login          - Save your credentials\n";
        echo "  php profile.php get-profiles   - Fetch data from API\n";
        break;
}