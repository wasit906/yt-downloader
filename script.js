jQuery(document).ready(function ($) {
    // Function to validate and extract the YouTube video ID
    function getVideoID(url) {
        const urlPattern = /(?:https?:\/\/)?(?:www\.)?youtube\.com\/watch\?v=([\w-]+)/;
        const match = url.match(urlPattern);
        return match ? match[1] : null;
    }

    // Function to dynamically update format and quality options
    function updateOptions(type) {
        const videoFormats = ['mp4', 'original video', 'hevc mp4', 'mov', 'avi', 'flv', 'wmv', 'hevc mkv', 'mkv', '3gp'];
        const audioFormats = ['mp3', 'original audio', 'm4a', 'wav', 'aac', 'flac', 'ogg', 'aiff', 'mka'];

        const videoQualities = ['144p', '240p', '360p', '480p', '720p', '1080p'];
        const audioQualities = ['64kbp/s', '128kbp/s', '256kb/s', '320kb/s'];

        // Update formats and qualities based on type
        $('#format').empty();
        $('#quality').empty();

        if (type === 'video') {
            videoFormats.forEach(format => $('#format').append(`<option value="${format}">${format}</option>`));
            videoQualities.forEach(quality => $('#quality').append(`<option value="${quality}">${quality}</option>`));
        } else if (type === 'audio') {
            audioFormats.forEach(format => $('#format').append(`<option value="${format}">${format}</option>`));
            audioQualities.forEach(quality => $('#quality').append(`<option value="${quality}">${quality}</option>`));
        }
    }

    // Trigger format and quality updates based on selection
    $('#type').on('change', function () {
        updateOptions($(this).val());
    });

    // Set initial options for video
    updateOptions('video');

    // Fetch Video Details
    $('#fetch-details').on('click', function () {
        const links = $('#youtube-links').val().trim(); // Get YouTube URLs
        const videoID = getVideoID(links);

        if (!videoID) {
            alert('Invalid YouTube URL. Please provide a valid URL.');
            return;
        }

        // Send a POST request to fetch video details
        $.ajax({
            url: yvd_ajax.ajax_url,
            type: 'POST',
            dataType: 'json',
            headers: {
                'Referer': 'https://tools.frictionbd.com/76-2/' // Replace with your exact URL
            },
            data: {
                action: 'yvd_fetch_video_details',
                links: links,
            },
            beforeSend: function () {
                $('#results').html('<p>Fetching video details... Please wait.</p>');
            },
            success: function (response) {
                if (response.success) {
                    let resultsHtml = '';
                    response.data.details.forEach((video) => {
                        resultsHtml += `
                            <div>
                                <img src="${video.thumbnail}" alt="${video.title}" />
                                <h4>${video.title}</h4>
                                <p>Duration: ${video.duration}</p>
                            </div>
                        `;
                    });
                    $('#results').html(resultsHtml);
                    $('#video-options').show();
                } else {
                    $('#results').html('');
                    alert(response.data.message || 'Failed to fetch video details.');
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText, status, error);
                alert('An error occurred while trying to fetch video details.');
            },
        });
    });

    // Download Video/Audio
    $('#download').on('click', function () {
        const url = $('#youtube-links').val().trim();
        const type = $('#type').val();
        const format = $('#format').val();
        const quality = $('#quality').val();

        if (!url) {
            alert('Please enter a valid YouTube URL.');
            return;
        }

        // Debugging log
        console.log('AJAX started with URL:', url, 'Type:', type, 'Format:', format, 'Quality:', quality);

        $.ajax({
            url: yvd_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'yvd_download_video',
                url: url,
                format: format,
                quality: quality,
            },
            xhrFields: {
                responseType: 'blob' // Ensure the response is a file blob
            },
            beforeSend: function () {
                $('#results').html('<p>Downloading... Please wait.</p>');
            },
            success: function (blob, status, xhr) {
                // Create a download link
                const link = document.createElement('a');
                const fileUrl = window.URL.createObjectURL(blob);
                const fileName = type === 'video' ? `video.${format}` : `audio.${format}`; // File name based on type

                link.href = fileUrl;
                link.download = fileName;

                // Programmatically trigger the download
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                // Clean up blob URLs
                window.URL.revokeObjectURL(fileUrl);

                $('#results').html('<p>Download completed successfully!</p>');
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText, status, error);
                alert('An error occurred while trying to download the file.');
                $('#results').html('<p>Failed to process your request. Please try again.</p>');
            },
        });
    });

    // Generate Transcript
    $('#download-transcript').on('click', function () {
        const url = $('#youtube-links').val().trim();

        if (!url) {
            alert('Please enter a valid YouTube URL.');
            return;
        }

        // Generate transcript via AJAX
        $.ajax({
            url: yvd_ajax.ajax_url,
            type: 'POST',
            dataType: 'json',
            headers: {
                Referer: 'https://tools.frictionbd.com/76-2/' // Update as needed
            },
            data: {
                action: 'yvd_generate_transcript',
                video_url: url,
            },
            beforeSend: function () {
                $('#transcript-result').text('Generating transcript... Please wait.');
            },
            success: function (response) {
                if (response.success) {
                    $('#transcript-result').text(response.data.transcript);
                    alert('Transcript generated successfully!');
                } else {
                    alert(response.data.message || 'Failed to generate transcript.');
                    $('#transcript-result').text('Error generating transcript.');
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText, status, error);
                alert('An error occurred while trying to generate the transcript.');
                $('#transcript-result').text('Failed to process your request.');
            },
        });
    });
});
