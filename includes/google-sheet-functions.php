<?php

// Function to get the Google Client
function get_google_client() {
    $client = new Google_Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri('https://hanabijudo.com/wp-json/google-sheet/v1/oauth2callback');
    $client->addScope(Google_Service_Sheets::SPREADSHEETS);
    
    // Set the access token
    $access_token = get_option('google_access_token');
    if ($access_token) {
        $client->setAccessToken($access_token);
    }
    
    return $client;
}

// Function to write data to Google Sheets
function write_data_to_google_sheet($spreadsheet_id, $range, $values) {
    $client = get_google_client();
    $service = new Google_Service_Sheets($client);
    
    $body = new Google_Service_Sheets_ValueRange([
        'values' => $values
    ]);
    
    $params = [
        'valueInputOption' => 'RAW'
    ];
    
    $result = $service->spreadsheets_values->update(
        $spreadsheet_id,
        $range,
        $body,
        $params
    );
    
    return $result;
}
