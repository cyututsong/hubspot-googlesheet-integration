<?php 

// Use previously stored credentials to authenticate
$client = new Google_Client();
$client->setApplicationName('HubSpot Sync');
$client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
$client->setAuthConfig(plugin_dir_path(__FILE__) . '../config/credentials.json');
$client->setAccessType('offline');

// Check if the access token is still valid
$access_token = get_option('google_access_token');
$client->setAccessToken($access_token);

if ($client->isAccessTokenExpired()) {
    // Refresh the token if it's expired
    $refresh_token = get_option('google_refresh_token');
    $client->fetchAccessTokenWithRefreshToken($refresh_token);
    // Save the new token
    update_option('google_access_token', $client->getAccessToken());
}

// Create a service instance for the Sheets API
$service = new Google_Service_Sheets($client);

function get_google_sheet_data() {
    global $service;

    $spreadsheetId = GOOGLE_SHEET_ID;  // Your Google Sheet ID
    $range = GOOGLE_SHEET_NAME . '!' . GOOGLE_CELL_ID . ':ZZ';  // Adjust the range as per your sheet structure

    try {
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        if (empty($values)) {
            log_sync_error('No data found');
            return []; // No data found
        } else {
            log_sync_error('Returning the sheet data');
            return $values; // Return the sheet data
        }
    } catch (Exception $e) {
        log_sync_error('Failed to retrieve Google Sheet data: ' . $e->getMessage());
        return [];
    }
}

function check_google_sheet_for_updates() {
    $current_data = get_google_sheet_data();

    // Log current Google Sheet data to a file
    log_google_sheet_data($current_data);
    $last_synced_data = get_option('last_synced_google_sheet_data');  // Previously saved data

    // Compare current data with the last synced data
    if ($current_data != $last_synced_data) {
        update_option('last_synced_google_sheet_data', $current_data);  // Save the new version
        $message = 'Successfully retrieved data from Google Sheets';
        log_sync_error($message);
        sync_updated_rows_to_hubspot($current_data);  // Sync the changes
    } else {
        $message = 'Data is the same';
        log_sync_error($message);
    }
}

function sync_updated_rows_to_hubspot($current_data) {
    foreach ($current_data as $row) {
        $email = $row[3];  // Assume email is in the fourth column
        $parent_full_name = $row[2];  // Assume parent name is in the third column
        $name_parts = explode(' ', $parent_full_name);
        $timestamp = strtotime($row[5]) * 1000;

        if (count($name_parts) >= 2) {
            $parent_first_name = $name_parts[0]; // First name
            $parent_last_name = $name_parts[count($name_parts) - 1]; // Last name (the last part)
        } else {
            $parent_first_name = $name_parts[0]; // Just use it as first name
            $parent_last_name = ''; // No last name available
        }
       
        $fields = [
            'student_last_name' => $row[0],
            'student_first_name' => $row[1],
            'lastname' => $row[0],
            'firstname' => $row[1],
            'parent_first_name' => $parent_first_name,
            'parent_last_name' => $parent_last_name,
            'phone' => $row[4],
            //'dob' => $timestamp,  // Comment out or remove if the property doesn't exist in HubSpot            
            // 'grade' => $row[6],  // Comment out or remove if the property doesn't exist in HubSpot
            // 'age' => $row[5],    // Comment out or remove if the property doesn't exist in HubSpot
            'address' => $row[9],
            // 'address2' => $row[10], // Comment out or remove if the property doesn't exist in HubSpot
            'city' => $row[11],
            'state' => $row[12],
            'zipcode' => $row[13],
            'site__school_' => $row[14]
        ];

        $hubspot_sync_enabled = get_option('hubspot_sync_enabled');        

        if ($hubspot_sync_enabled) {
            // Now populate the Google Sheet with the retrieved data
            update_hubspot_contact($email, $fields);  // Sync the changes to HubSpot HERE COMMENT ME OUT ONCE YOU UPDATE THE COLUMN
        } 
    

    }
}

function update_hubspot_contact($email, $updated_fields) {
    $hubspot_api_key =  HUBSPOT_API_KEY;
    
    $endpoint = "https://api.hubapi.com/contacts/v1/contact/createOrUpdate/email/" . urlencode($email);
    
    $data = ['properties' => []];

    // Add updated fields to the data
    foreach ($updated_fields as $field => $value) {
        $data['properties'][] = [
            'property' => $field,
            'value'    => $value,
        ];
    }
    
    $json_data = json_encode($data);  // Encode the data properly

    $response = wp_remote_post($endpoint, [
        'body'    => $json_data,
        'headers' => [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $hubspot_api_key,  // If using API key, change this to 'hapikey=' for HubSpot API Key usage
        ],
    ]);
    
    if (is_wp_error($response)) {
        log_sync_error('Failed to update HubSpot contact: ' . $response->get_error_message());
    } else {
        log_sync_error('Successfully updated HubSpot contact: ' . wp_remote_retrieve_body($response));  // Log the actual success message
    }
}
