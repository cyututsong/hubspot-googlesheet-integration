<?php
/**
 * Plugin Name: HubSpot to Google Sheets Sync
 * Description: A plugin to sync HubSpot contact details to Google Sheets.
 * Version: 1.0
 * Author: Urbrisksource
 * AuthorURI: https://urbrisksource.com
 */

// Security check
if (!defined('ABSPATH')) exit;

// Define constants globally for the plugin
define('HUBSPOT_API_KEY', get_option('hubspot_api_key'));
define('HUBSPOT_LIST_ID', get_option('hubspot_list_id'));
define('GOOGLE_CLIENT_ID', get_option('google_client_id'));
define('GOOGLE_CLIENT_SECRET', get_option('google_client_secret'));
define('GOOGLE_SHEET_ID', get_option('google_sheet_id'));
define('GOOGLE_SHEET_NAME', get_option('google_sheet_name'));
define('GOOGLE_CELL_ID', get_option('google_cell_id'));

// Include necessary functions
require_once(plugin_dir_path(__FILE__) . 'includes/google-oauth-callback.php');
require_once(plugin_dir_path(__FILE__) . 'includes/get-google-oauth-url.php');
require_once(plugin_dir_path(__FILE__) . 'vendor/autoload.php');
require_once(plugin_dir_path(__FILE__) . 'includes/refresh-token-function.php');
require_once(plugin_dir_path(__FILE__) . 'includes/google-sheet-functions.php');
require_once(plugin_dir_path(__FILE__) . 'includes/hubspot-google-functions.php');
require_once(plugin_dir_path(__FILE__) . 'includes/google-hubspot-functions.php');

add_action('admin_menu', 'hubspot_google_sync_menu');


add_action('admin_init', 'hubspot_google_sync_register_settings');


function hubspot_google_sync_menu() {
    add_menu_page('HubSpot Sync', 'HubSpot Sync', 'manage_options', 'hubspot-google-sync', 'hubspot_google_sync_page');
}

function hubspot_google_sync_register_settings() {
    register_setting('hubspot_google_sync_options', 'hubspot_api_key');
    register_setting('hubspot_google_sync_options', 'hubspot_list_id');
    register_setting('hubspot_google_sync_options', 'google_client_id');
    register_setting('hubspot_google_sync_options', 'google_client_secret');
    register_setting('hubspot_google_sync_options', 'google_sheet_id');
    register_setting('hubspot_google_sync_options', 'google_sheet_name');
    register_setting('hubspot_google_sync_options', 'google_cell_id');
    register_setting('hubspot_google_sync_options', 'google_start_date');
    register_setting('hubspot_google_sync_options', 'google_end_date');
    register_setting('hubspot_google_sync_options', 'hubspot_sync_enabled');    
}

function hubspot_google_sync_page() {

    if (isset($_POST['sync_hubspot'])) {
        $contacts = get_hubspot_contacts();
        echo "<div class='updated'><p>Contacts have been synced to your Google Sheet successfully.</p></div>";
    }

    // Retrieve and display the Google access token (if available)
    $access_token = get_option('google_access_token');
    $token_display = isset($access_token['access_token']) ? esc_html($access_token['access_token']) : 'No access token found.';
    
    // Retrieve saved API settings
    $hubspot_api_key = get_option('hubspot_api_key');
    $hubspot_list_id = get_option('hubspot_list_id');
    $google_client_id = get_option('google_client_id');
    $google_client_secret = get_option('google_client_secret');
    $google_sheet_id = get_option('google_sheet_id');
    $google_sheet_name = get_option('google_sheet_name');
    $google_cell_id = get_option('google_cell_id');
    $google_start_date = get_option('google_start_date'); // Get start date
    $google_end_date = get_option('google_end_date');     // Get end date
    $hubspot_sync_enabled = get_option('hubspot_sync_enabled'); // Get the toggle option

    ?>
    
    <div class="wrap">
        <h2>HubSpot to Google Sheets Sync</h2>

        <h2 class="nav-tab-wrapper">
            <a href="#" class="nav-tab nav-tab-active" data-tab="hubspot">HubSpot API</a>
            <a href="#" class="nav-tab" data-tab="google">Google API</a>
            <a href="#" class="nav-tab" data-tab="spreadsheet">Spreadsheet Settings</a>
        </h2>

        <form method="post" action="options.php">
            <?php
            // Output security fields and settings for the plugin
            settings_fields('hubspot_google_sync_options');
            ?>

            <div id="tab-hubspot" class="tab-content active">
                <h3>HubSpot API Access</h3>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">HubSpot API Key:</th>
                        <td><input type="text" name="hubspot_api_key" value="<?php echo esc_attr($hubspot_api_key); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">HubSpot List ID:</th>
                        <td><input type="text" name="hubspot_list_id" value="<?php echo esc_attr($hubspot_list_id); ?>" /></td>
                    </tr>
                </table>
            </div>

            <div id="tab-google" class="tab-content">
                <h3>Google API Access</h3>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Google Client ID:</th>
                        <td><input type="text" name="google_client_id" value="<?php echo esc_attr($google_client_id); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Google Client Secret:</th>
                        <td><input type="text" name="google_client_secret" value="<?php echo esc_attr($google_client_secret); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Connect your google Account:</th>
                        <td><a href="<?php echo get_google_oauth_url(); ?>" target="_blank">Connect to Google</a></td>
            
                    </tr>

                    <tr valign="top">
                        <th scope="row">Google Access Token:</th>
                        <td><pre><?php echo esc_html($token_display); ?></pre></td>
                        
                    </tr>
                   

                </table>
            </div>

            <div id="tab-spreadsheet" class="tab-content">
                <h3>Google Spreadsheet Settings</h3>
                <table class="form-table">
                <tr valign="top">
                        <th scope="row">Hubspot Sync:</th>
                        <td>
                            <input type="checkbox" name="hubspot_sync_enabled" value="1" <?php checked(1, $hubspot_sync_enabled, true); ?> />
                            <label for="hubspot_sync_enabled">Enable syncing data to HubSpot</label>
                        </td>
                    </tr>           
                    <tr valign="top">
                        <th scope="row">Google Sheets ID:</th>
                        <td><input type="text" name="google_sheet_id" value="<?php echo esc_attr($google_sheet_id); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Google Sheet Name:</th>
                        <td><input type="text" name="google_sheet_name" value="<?php echo esc_attr($google_sheet_name); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Google Starting Cell:</th>
                        <td><input type="text" name="google_cell_id" value="<?php echo esc_attr($google_cell_id); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">Start Date:</th>
                        <td><input type="date" name="google_start_date" value="<?php echo esc_attr($google_start_date); ?>" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">End Date:</th>
                        <td><input type="date" name="google_end_date" value="<?php echo esc_attr($google_end_date); ?>" /></td>
                    </tr>
                </table>
            </div>

            <?php submit_button(); ?>
        </form>

        <form method="post" action="">
            <input type="submit" name="sync_hubspot" value="Sync Contacts Now" class="button-primary" />
        </form>
    </div>

    <script>
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('nav-tab-active'));
                document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

                this.classList.add('nav-tab-active');
                document.getElementById('tab-' + this.getAttribute('data-tab')).classList.add('active');
            });
        });
    </script>

    <style>
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .nav-tab {
            padding: 10px 15px;
            background: #f1f1f1;
            border: 1px solid #ddd;
            margin-right: 2px;
            cursor: pointer;
        }
        .nav-tab-active {
            background: #fff;
            border-bottom: 1px solid transparent;
            font-weight: bold;
        }
    </style>

<?php
}



// function Error Log
function log_sync_error($error_message) {
    $log_message5 = "Error: " . $error_message . " on " . date('Y-m-d H:i:s') . "\n";
    $plugin_dir5  = plugin_dir_path(__FILE__);
    $log_file_path5 = $plugin_dir5 . 'logfile/sync_error_log.txt';
    // Append the error message to the file
    file_put_contents($log_file_path5, $log_message5, FILE_APPEND);
}

// function data Log from hubspot sheet
function log_hubspot_data($data) {
    $log_message = "Hubspot Data on " . date('Y-m-d H:i:s') . ":\n" . print_r($data, true) . "\n";
    $plugin_dir = plugin_dir_path(__FILE__);
    $log_file_path = $plugin_dir . '/logfile/hubspot_data.txt';
    
    file_put_contents($log_file_path, $log_message); // Remove FILE_APPEND to overwrite
}

// function data Log from google sheet
function log_google_sheet_data($data) {
    $log_message = "Google Sheet Data on " . date('Y-m-d H:i:s') . ":\n" . print_r($data, true) . "\n";
    $plugin_dir = plugin_dir_path(__FILE__);
    $log_file_path = $plugin_dir . '/logfile/spreadsheet_data.txt';
    
    // Append the data to the log file
    file_put_contents($log_file_path, $log_message); // Remove FILE_APPEND to overwrite
}


// function data Log from google sheet
function log_contacts_update($data) {
    $log_message = "Google Sheet Data on " . date('Y-m-d H:i:s') . ":\n" . print_r($data, true) . "\n";
    $plugin_dir = plugin_dir_path(__FILE__);
    $log_file_path = $plugin_dir . '/logfile/contacts_update_data.txt';
    
    // Append the data to the log file
    file_put_contents($log_file_path, $log_message); // Remove FILE_APPEND to overwrite
}

// function data Log from google sheet
function log_submitted_date($data) {
    $log_message = "Submit form on " . date('Y-m-d H:i:s') . ":\n" . print_r($data, true) . "\n";
    $plugin_dir = plugin_dir_path(__FILE__);
    $log_file_path = $plugin_dir . '/logfile/submit_form_on.txt';
    
    // Append the data to the log file
    file_put_contents($log_file_path, $log_message); // Remove FILE_APPEND to overwrite
}


// Initialize Cron Job for Hubspot to Google 
function add_custom_cron_schedules($schedules) {
    $schedules['every_thrirty_minutes'] = array(
        'interval' => 1800, 
        'display'  => __('Every 30 Minutes')
    );
    return $schedules;
}
add_filter('cron_schedules', 'add_custom_cron_schedules');

if (!wp_next_scheduled('hubspot_sync_cron_hook')) {
    wp_schedule_event(time(), 'every_thrirty_minutes', 'hubspot_sync_cron_hook');
}

// Hook the cron event to the function
add_action('hubspot_sync_cron_hook', 'sync_hubspot_contacts_to_google');



// Initialize Cron Job for Google to Hubspot 
add_filter('cron_schedules', 'custom_cron_schedules');
function custom_cron_schedules($schedules) {
    $schedules['every_five_minutes'] = [
        'interval' => 300,
        'display'  => __('Every 5 Minutes'),
    ];
    return $schedules;
}

// Schedule the cron job if it's not already scheduled
if (!wp_next_scheduled('google_sheet_sync_cron')) {
    wp_schedule_event(time(), 'every_five_minutes', 'google_sheet_sync_cron');
}

// Hook your function to be triggered by the cron job
add_action('google_sheet_sync_cron', 'check_google_sheet_for_updates');
