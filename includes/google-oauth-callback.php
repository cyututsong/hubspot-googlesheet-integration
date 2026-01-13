<?php 

// Hook into the REST API initialization
add_action('rest_api_init', function () {
    register_rest_route('google-sheet/v1', '/oauth2callback', array(
        'methods' => 'GET',
        'callback' => 'handle_google_oauth_callback',
    ));
});

// Function to handle the OAuth callback
function handle_google_oauth_callback(WP_REST_Request $request) {
    // Get the authorization code from the query parameters
    $auth_code = $request->get_param('code');
    
    if ($auth_code) {
        // Exchange authorization code for access token and refresh token
        $tokens = exchange_authorization_code_for_token($auth_code);
        
        if ($tokens) {
            // Save the access and refresh tokens (in your plugin's options, for example)
            store_tokens($tokens);
            return new WP_REST_Response('OAuth completed successfully.', 200);
        } else {
            return new WP_REST_Response('Error retrieving access token.', 400);
        }
    } else {
        return new WP_REST_Response('Authorization code not found.', 400);
    }
}

// Function to exchange authorization code for access and refresh tokens
function exchange_authorization_code_for_token($auth_code) {
    $client_id = GOOGLE_CLIENT_ID;
    $client_secret = GOOGLE_CLIENT_SECRET;
    $redirect_uri = 'https://hanabijudo.com/wp-json/google-sheet/v1/oauth2callback';
    
    $token_url = 'https://oauth2.googleapis.com/token';
    
    $response = wp_remote_post($token_url, array(
        'body' => array(
            'code' => $auth_code,
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'redirect_uri' => $redirect_uri,
            'grant_type' => 'authorization_code',
        )
    ));

    $body = wp_remote_retrieve_body($response);
    $token_response = json_decode($body, true);

    return isset($token_response['access_token']) && isset($token_response['refresh_token']) ? $token_response : null;
}

// Store tokens in WordPress options
function store_tokens($tokens) {
    update_option('google_access_token', $tokens['access_token']);
    update_option('google_refresh_token', $tokens['refresh_token']);
    update_option('google_token_expiration_time', time() + $tokens['expires_in']);
}

// Function to get the access token, refreshing it if needed
function get_access_token() {
    $access_token = get_option('google_access_token');
    $expiry_time = get_option('google_token_expiry');

    // Check if token is expired
    if (time() > $expiry_time) {
        // Token expired, refresh it
        log_to_debuggers("Access token expired, attempting to refresh.");
        $access_token = refresh_access_token();
    }

    return $access_token;
}

// Function to refresh the access token
function refresh_access_token() {
    $refresh_token = get_option('google_refresh_token');
    $client_id = GOOGLE_CLIENT_ID;
    $client_secret = GOOGLE_CLIENT_SECRET;
    $token_url = 'https://oauth2.googleapis.com/token';

    $response = wp_remote_post($token_url, array(
        'body' => array(
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
            'grant_type' => 'refresh_token',
        ),
    ));

    if (is_wp_error($response)) {
        error_log('Error refreshing access token: ' . $response->get_error_message());
        return false;
    }

    $body = wp_remote_retrieve_body($response);
    $token_data = json_decode($body, true);

    if (isset($token_data['access_token'])) {
        // Store new access token and update expiration time
        update_option('google_access_token', $token_data['access_token']);
        update_option('google_token_expiry', time() + $token_data['expires_in']);

        log_to_debuggers("Access token successfully refreshed.");
        return $token_data['access_token'];
    }

    return false;
}

// Function to log messages to debuggers_log.txt
function log_to_debuggers($message) {
    $log_file = plugin_dir_path(__FILE__) . '../debuggers_log.txt'; // Adjust to your log file path
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}
