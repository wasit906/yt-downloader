<?php
/*
 * Plugin Name: YouTube Video Downloader
 * Description: Download YouTube videos in multiple formats, qualities, and extract audio and subtitles with AI support.
 * Version: 1.3
 * Author: Your Name
 * Text Domain: youtube-video-downloader
 */

// Correct: Ensure headers are sent before output
header('Content-Type: application/json');

// Now you can proceed with other code
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Enqueue scripts and styles.
function yvd_enqueue_assets() {
    wp_enqueue_script('yvd-script', plugins_url('assets/js/script.js', __FILE__), ['jquery'], '1.0', true);
    wp_localize_script('yvd-script', 'yvd_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
    ]);
    wp_enqueue_style('yvd-style', plugins_url('assets/css/style.css', __FILE__));
}
add_action('wp_enqueue_scripts', 'yvd_enqueue_assets');

// Shortcode to display the downloader form.
function yvd_downloader_ui() {
    ob_start();
    ?>
    <div id="youtube-downloader">
        <h2>YouTube Video Downloader</h2>
        <textarea id="youtube-links" placeholder="Enter YouTube URLs (one per line)" rows="5"></textarea>
        <button id="fetch-details" class="button">Fetch Details</button>

        <div id="video-options" style="display: none;">
    <label for="type">Download:</label>
    <select id="type">
        <option value="video">Video</option>
        <option value="audio">Audio</option>
    </select>

    <label for="format">Format:</label>
    <select id="format">
        <!-- Formats will be dynamically updated -->
    </select>

    <label for="quality">Quality:</label>
    <select id="quality">
        <!-- Qualities will be dynamically updated -->
    </select>

    <label>
        <input type="checkbox" id="download-subtitles"> Download Subtitles
    </label>
    <label>
        <input type="checkbox" id="download-transcript"> Download Transcript
    </label>

    <button id="download" class="button">Download</button>
</div>

<div id="results"></div>
<div id="transcript-result"></div>

    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('youtube_downloader', 'yvd_downloader_ui');

// AJAX handler for fetching video details.
function yvd_fetch_video_details() {
    // Sanitize and retrieve the links from the AJAX request
    $links = isset($_POST['links']) ? array_filter(array_map('trim', explode("\n", sanitize_textarea_field($_POST['links'])))) : [];

    if (empty($links)) {
        wp_send_json_error(['message' => 'No YouTube URLs provided.']);
        return;
    }

    $details = [];
    $api_key = 'AIzaSyDzRpJZg1ocLqodgTE77y4YQ6d4YNO1i6U'; // Replace with your actual API key
    $base_api_url = 'https://www.googleapis.com/youtube/v3/videos';

    foreach ($links as $link) {
        parse_str(parse_url($link, PHP_URL_QUERY), $query);
        $video_id = $query['v'] ?? null;

        if ($video_id) {
            $api_url = $base_api_url . '?id=' . $video_id . '&key=' . $api_key . '&part=snippet,contentDetails';
            
            $response = wp_remote_get($api_url, [
                'headers' => [
                    'Referer' => 'https://tools.frictionbd.com/' // Your domain
                ],
            ]);

            // Handle API request errors
            if (is_wp_error($response)) {
                error_log('YouTube API request failed: ' . $response->get_error_message());
                wp_send_json_error(['message' => 'API request failed: ' . $response->get_error_message()]);
                return;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            // Debugging: Log raw response if the API returns an invalid structure
            if (!isset($data['items'][0])) {
                error_log('Invalid response from YouTube API for video ID: ' . $video_id);
                error_log('API Response Body: ' . $body); // Log raw response for debugging
                continue;
            }

            // Extract video details
            $video = $data['items'][0];
            $snippet = $video['snippet'];
            $content_details = $video['contentDetails'];

            $details[] = [
                'title' => $snippet['title'],
                'thumbnail' => $snippet['thumbnails']['high']['url'] ?? $snippet['thumbnails']['default']['url'],
                'id' => $video_id,
                'duration' => $content_details['duration'], // Duration in ISO 8601 format (e.g., PT5M33S)
            ];
        } else {
            error_log('Failed to extract video ID from link: ' . $link);
        }
    }

    // If no valid details were fetched
    if (empty($details)) {
        wp_send_json_error(['message' => 'No valid YouTube video details found.']);
        return;
    }

    // Return the fetched details in JSON format
    wp_send_json_success(['details' => $details]);
}

// Register the AJAX handlers
add_action('wp_ajax_yvd_fetch_video_details', 'yvd_fetch_video_details');
add_action('wp_ajax_nopriv_yvd_fetch_video_details', 'yvd_fetch_video_details');


// Use yt-dlp or an external API for downloading videos.
function yvd_download_video() {
    // Log function entry
    error_log("Starting yvd_download_video handler");

    // Retrieve and sanitize POST data
    $url = isset($_POST['url']) ? sanitize_text_field($_POST['url']) : '';
    $format = isset($_POST['format']) ? sanitize_text_field($_POST['format']) : '';
    $quality = isset($_POST['quality']) ? sanitize_text_field($_POST['quality']) : '';

    // Log POST data for debugging
    error_log("Received URL: $url, Format: $format, Quality: $quality");

    // Validate input
    if (empty($url) || empty($format)) {
        error_log("Invalid input: URL or format missing.");
        wp_send_json_error(['message' => 'Invalid input. URL and format are required.']);
        return;
    }

    // Define paths
    $yt_dlp_path = '/home/u504347657/public_html/__tools/tools/yt-dlp';
    $cookies_path = '/home/u504347657/public_html/__tools/tools/cookies.txt';
    $temp_file = tempnam(sys_get_temp_dir(), 'video_') . '.' . $format; // Temporary file in system's temp directory

    // Log paths for debugging
    error_log("yt-dlp Path: $yt_dlp_path");
    error_log("Cookies Path: $cookies_path");
    error_log("Temporary File: $temp_file");

    // Check permissions for yt-dlp and cookies
    if (!is_executable($yt_dlp_path)) {
        error_log("yt-dlp is not executable: $yt_dlp_path");
        wp_send_json_error(['message' => 'yt-dlp is not executable.']);
        return;
    }
    if (!is_readable($cookies_path)) {
        error_log("Cookies file is not readable: $cookies_path");
        wp_send_json_error(['message' => 'Cookies file is not readable.']);
        return;
    }

    // Construct the yt-dlp command
    $command = escapeshellcmd("$yt_dlp_path --cookies $cookies_path -f $format -o '$temp_file' $url");
    error_log("Executing command: $command");

    // Execute the command
    exec($command, $output, $status);

    // Log the command output and status
    error_log("Command output: " . implode("\n", $output));
    error_log("Command status: $status");

    // Check execution status and file existence
    if ($status === 0 && file_exists($temp_file)) {
        // Log successful download
        error_log("Download successful. Temporary File: $temp_file");

        // Stream file directly to the user's browser
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($temp_file) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($temp_file));

        // Read the file and send it to the browser
        readfile($temp_file);

        // Delete the temporary file
        unlink($temp_file);

        // Ensure the script stops after sending the file
        exit;
    } else {
        // Log failure
        error_log("Download failed. Status: $status");
        wp_send_json_error(['message' => 'Failed to download the video.']);
    }
}

// Register AJAX handlers
add_action('wp_ajax_yvd_download_video', 'yvd_download_video');
add_action('wp_ajax_nopriv_yvd_download_video', 'yvd_download_video');

// AJAX handler for transcript generation.
function yvd_generate_transcript() {
    $video_url = sanitize_text_field($_POST['video_url']);
    $audio_file = '/path/to/converted/audio/file.mp3'; // Replace with actual audio conversion logic.

    $api_url = 'https://api.openai.com/v1/audio/transcriptions';

    $response = wp_remote_post($api_url, [
        'headers' => [
            'Authorization' => 'Bearer ' . OPENAI_API_KEY,
        ],
        'body' => [
            'file' => new CURLFile($audio_file),
        ],
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Failed to generate transcript.']);
        return;
    }

    $body = wp_remote_retrieve_body($response);
    $transcript = json_decode($body, true)['text'] ?? 'Transcript not available.';

    wp_send_json_success(['transcript' => $transcript]);
}
add_action('wp_ajax_yvd_generate_transcript', 'yvd_generate_transcript');
add_action('wp_ajax_nopriv_yvd_generate_transcript', 'yvd_generate_transcript');
