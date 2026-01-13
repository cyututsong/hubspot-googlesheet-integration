<?php 


function is_access_token_expired() {
    $expiration_time = get_option('google_token_expiration_time');
    return time() >= $expiration_time;
}

function refresh_google_access_token() {
    // Define the necessary parameters for refreshing the token
    $client_id = GOOGLE_CLIENT_ID;
    $client_secret = GOOGLE_CLIENT_SECRET;
    $refresh_token = get_option('google_refresh_token'); // The refresh token saved earlier

    $token_url = 'https://accounts.google.com/o/oauth2/token';

    $body = array(
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'refresh_token' => $refresh_token,
        'grant_type' => 'refresh_token'
    );

    // Make a request to refresh the access token
    $response = wp_remote_post($token_url, array(
        'body' => $body
    ));

    if (is_wp_error($response)) {
        log_sync_error('Failed to refresh Google access token.');
        return false;
    }

    $token_response = json_decode(wp_remote_retrieve_body($response), true);

    if (isset($token_response['access_token'])) {
        // Update options with the new tokens and expiration time
        update_option('google_access_token', $token_response['access_token']);
        update_option('google_token_expiration_time', time() + $token_response['expires_in']); // Set expiration time
        if (isset($token_response['refresh_token'])) {
            // Only update refresh token if a new one is provided
            update_option('google_refresh_token', $token_response['refresh_token']);
        }
        log_sync_error('Sucessfully generate new token ' + $token_response['access_token']);
        return $token_response['access_token'];

    } else {
        log_sync_error('Failed to refresh Google access token: Invalid response.');
        return false;
    }
}