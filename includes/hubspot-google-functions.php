<?php

function get_hubspot_contacts() {
    $list_id = HUBSPOT_LIST_ID; // HubSpot list ID
    $access_token = HUBSPOT_API_KEY;  // HubSpot private app token
    $url = "https://api.hubapi.com/contacts/v1/lists/$list_id/contacts/all"; // List Contacts API endpoint
    $limit = 100; // Number of contacts per page
    $emails = []; // Array to store emails

    // Create log file path
    //$plugin_dir = plugin_dir_path(__FILE__);
    //$log_file = $plugin_dir . '../logfile/hubspot_list_sync_log.txt'; // Log file location

    // Initialize cURL session
    $vid_offset = null; 
    $has_more = true; 

    while ($has_more) {
        // Build the paged URL with offset and limit
        $paged_url = $url . '?count=' . $limit;
        if ($vid_offset) {
            $paged_url .= '&vidOffset=' . $vid_offset;
        }

        // Initialize cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $paged_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ));

        // Execute cURL request
        $response = curl_exec($ch);

        // Handle errors
        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
            //file_put_contents($log_file, "cURL Error: $error_msg\n", FILE_APPEND);
            curl_close($ch);
            return "cURL Error: " . $error_msg;
        }

        curl_close($ch);

        // Decode the JSON response
        $contacts = json_decode($response, true);

        // Check if the response contains contacts
        if ($contacts && isset($contacts['contacts'])) {
            foreach ($contacts['contacts'] as $contact) {
                if (isset($contact['identity-profiles'][0]['identities'])) {
                    foreach ($contact['identity-profiles'][0]['identities'] as $identity) {
                        if ($identity['type'] == 'EMAIL') {
                            $email = $identity['value'];
                            // Store email in array
                            $emails[] = $email;
                            //file_put_contents($log_file, "Email: $email\n", FILE_APPEND);
                        }
                    }
                }
            }

            // Check if there's a vidOffset for the next page
            $vid_offset = isset($contacts['vid-offset']) ? $contacts['vid-offset'] : null;
            $has_more = isset($contacts['has-more']) ? $contacts['has-more'] : false;

        } else {
            //file_put_contents($log_file, "No contacts found or an error occurred.\n", FILE_APPEND);
            break;
        }
    }

    $start_date = get_option('google_start_date');
    $end_date = get_option('google_end_date'); 


    // Now call the function to get detailed contact information for each email and prepare data for Google Sheets
    //$google_sheet_student_data = [['Student First Name', 'Student Last Name', 'Parent Name', 'Email', 'Phone', 'Grade', 'Age', 'Gender', 'Address Line 1', 'Address Line 2', 'City', 'State', 'Zipcode', 'Site School']];  
    foreach ($emails as $email) {
        $contact_info = get_contact_info_by_email($email, $access_token);

        if ($contact_info) {

            if ($contact_info['date_form_submitted'] >= $start_date && $contact_info['date_form_submitted'] <= $end_date) {

                $student_data = [
                    isset($contact_info['student_last_name']) ? $contact_info['student_last_name'] : '',
                    isset($contact_info['student_first_name']) ? $contact_info['student_first_name'] : '',
                    isset($contact_info['parent_first_name']) && isset($contact_info['parent_last_name']) ? $contact_info['parent_first_name'] . ' ' . $contact_info['parent_last_name'] : '',
                    isset($contact_info['email']) ? $contact_info['email'] : '',     
                    isset($contact_info['phone']) ? $contact_info['phone'] : '',
                    isset($contact_info['dob']) ? $contact_info['dob'] : '',    
                    isset($contact_info['grade']) ? $contact_info['grade'] : '',  
                    isset($contact_info['age']) ? $contact_info['age'] : '', 
                    isset($contact_info['gender']) ? $contact_info['gender'] : '',                                                           
                    isset($contact_info['address']) ? $contact_info['address'] : '',
                    isset($contact_info['address2']) ? $contact_info['address2'] : '',               
                    isset($contact_info['city']) ? $contact_info['city'] : '',
                    isset($contact_info['state']) ? $contact_info['state'] : '',
                    isset($contact_info['zipcode']) ? $contact_info['zipcode'] : '',
                    isset($contact_info['site__school_']) ? $contact_info['site__school_'] : ''
                ];
                // Append row to Google Sheets data array
                $google_sheet_student_data[] = $student_data;
            }
        }
    }

    $hubspot_sync_enabled = get_option('hubspot_sync_enabled');

    if ($hubspot_sync_enabled) {
        // Now populate the Google Sheet with the retrieved data
        populate_student_data_to_google_sheet($google_sheet_student_data);
        update_option('last_synced_google_sheet_data', $google_sheet_student_data);  // Save the new version
    } 

    log_hubspot_data($google_sheet_student_data);
    return "All contacts fetched and written to Google Sheets.";
}

// Function to get detailed contact information by email
function get_contact_info_by_email($email, $access_token) {
    $url = "https://api.hubapi.com/contacts/v1/contact/email/$email/profile";

    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ));

    $plugin_dir2 = plugin_dir_path(__FILE__);
    $log_file2 = $plugin_dir2 . '../logfile/hubspot_list_profile.txt'; // Log file location

    // Execute cURL request
    $response = curl_exec($ch);

    // Handle errors
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        //file_put_contents($log_file, "cURL Error for $email: $error_msg\n", FILE_APPEND);
        curl_close($ch);
        return "cURL Error for $email: " . $error_msg;
    }

    curl_close($ch);

    // Decode the JSON response
    $contact_info = json_decode($response, true);

    log_submitted_date($contact_info);

    // Initialize waiver timestamp and date
    $waiver_timestamp = null;
    $waiver_date = '';

    if (isset($contact_info['properties']['recent_conversion_event_name']['versions'])) {
        foreach ($contact_info['properties']['recent_conversion_event_name']['versions'] as $version) {
            if ($version['value'] === 'Information & Waiver') {
                $waiver_timestamp = $version['timestamp'];
                break;
            }
        }

        if ($waiver_timestamp) {
            $waiver_date = date('Y-m-d', $waiver_timestamp / 1000);
        }
    }

    if (isset($contact_info['properties']['dob']['value'])) {
            $date_of_birth = date('m/d/Y', $contact_info['properties']['dob']['value'] / 1000);
    }
   

    // Here Date range //


    $details = array(
        'date_form_submitted' => $waiver_date,
        'student_first_name' => isset($contact_info['properties']['student_first_name']['value']) ? $contact_info['properties']['student_first_name']['value'] : '',
        'student_last_name' => isset($contact_info['properties']['student_last_name']['value']) ? $contact_info['properties']['student_last_name']['value'] : '',
        'gender' => isset($contact_info['properties']['gender']['value']) ? $contact_info['properties']['gender']['value'] : '',
        'email' => isset($contact_info['properties']['email']['value']) ? $contact_info['properties']['email']['value'] : '',
        'phone' => isset($contact_info['properties']['phone']['value']) ? $contact_info['properties']['phone']['value'] : '',
        'dob' =>  $date_of_birth,
        'mobilephone' => isset($contact_info['properties']['mobilephone']['value']) ? $contact_info['properties']['mobilephone']['value'] : '',
        'address' => isset($contact_info['properties']['address']['value']) ? $contact_info['properties']['address']['value'] : '',
        'city' => isset($contact_info['properties']['city']['value']) ? $contact_info['properties']['city']['value'] : '',
        'state' => isset($contact_info['properties']['state']['value']) ? $contact_info['properties']['state']['value'] : '',
        'zipcode' => isset($contact_info['properties']['zipcode']['value']) ? $contact_info['properties']['zipcode']['value'] : '',
        'site__school_' => isset($contact_info['properties']['site__school_']['value']) ? $contact_info['properties']['site__school_']['value'] : '',
        'parent_first_name' => isset($contact_info['properties']['parent_first_name']['value']) ? $contact_info['properties']['parent_first_name']['value'] : '',
        'parent_last_name' => isset($contact_info['properties']['parent_last_name']['value']) ? $contact_info['properties']['parent_last_name']['value'] : '',
        'parent_guardian_1_email' => isset($contact_info['properties']['parent_guardian_1_email']['value']) ? $contact_info['properties']['parent_guardian_1_email']['value'] : '',
        'parent_1_phone_number' => isset($contact_info['properties']['parent_1_phone_number']['value']) ? $contact_info['properties']['parent_1_phone_number']['value'] : '',
        'signature_printed_name' => isset($contact_info['properties']['signature_printed_name']['value']) ? $contact_info['properties']['signature_printed_name']['value'] : '',
    );



    // Log extracted details
    file_put_contents($log_file2, "Extracted Details for $email: " . print_r($details, true) . "\n");

    return $details;
}

// Function to populate data into Google Sheets
function populate_student_data_to_google_sheet($google_sheet_student_data) {
    //Google Spreadsheet ID
    $spreadsheet_id = GOOGLE_SHEET_ID; //Client Sheet
    $range = GOOGLE_SHEET_NAME . '!' . GOOGLE_CELL_ID; // Adjust to your sheet and range

    // Call function to write the data to Google Sheets
    $result = write_data_to_google_sheet($spreadsheet_id, $range, $google_sheet_student_data);
    
    return $result;
}

// Function Call by Cron Job
function sync_hubspot_contacts_to_google() {
    
    // Check if access token is expired
   if (is_access_token_expired()) {
       // Try to refresh the token
       $new_token = refresh_google_access_token();
       if (!$new_token) {
           // If refreshing the token fails, log the error and exit the function
           log_sync_error("Failed to refresh Google access token.");
           return;
       }
   } else {
       log_sync_error("Not Yet Expired");   
   }
   
   // Fetch HubSpot contacts
   $contacts = get_hubspot_contacts();
   
   // Check if contacts were fetched successfully
   if ($contacts && !empty($contacts)) {
       // Populate contacts to Google Sheets
       $result = populate_contacts_to_google_sheet($contacts);
       
       // Log the sync time only if the sync was successful
       if ($result) {
           log_sync_time();
       } else {
           // Log an error message if syncing failed
           log_sync_error("Failed to populate contacts to Google Sheets.");
       }
   } else {
       // Log an error message if fetching contacts failed
       log_sync_error("Failed to fetch contacts from HubSpot.");
   }
}
