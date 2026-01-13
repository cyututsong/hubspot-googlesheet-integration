<?php 

function get_google_oauth_url() {
    
    $client_id = GOOGLE_CLIENT_ID;
    $redirect_uri = 'https://hanabijudo.com/wp-json/google-sheet/v1/oauth2callback';
    
    $scope = 'https://www.googleapis.com/auth/spreadsheets';  // The required scope for Google Sheets access
    
    $auth_url = 'https://accounts.google.com/o/oauth2/auth?' . http_build_query([
        'response_type' => 'code',
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'scope' => $scope,
        'access_type' => 'offline',
        'prompt' => 'consent',
    ]);

    return $auth_url;
}