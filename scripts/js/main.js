







$(document).ready(function(){
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    window.addEventListener('pageshow', function() { window.scrollTo(0, 0); }, { once: true });
    
    // Global variables for pagination and filters
    let currentPage = 1;
    let currentFilters = {
        orientation: '',
        color: '',
        size: '',
        category: '',
        order_by: '',
        media_type: 'photos',
        sources: ['unsplash', 'pexels', 'pixabay', 'openverse', 'wikimedia'] // Default to all sources
    };
    let searchQuery = '';

    $(document).on('click','#begin-search',function(){
        currentPage = 1;
        searchQuery = $("#search-input").val();
        $('#results').empty();
        $('#pagination-controls').hide();
        $('#filter-section').show(); // Show filters after first search
        
        // Ensure sources are properly initialized
        if (currentFilters.sources.length === 0) {
            currentFilters.sources = ['unsplash', 'pexels', 'pixabay', 'openverse', 'wikimedia'];
        }
        
        searchImages();
    });

    function searchImages(){
        const query = searchQuery || $("#search-input").val();
        const resultContainer = $('#results');
        $('#provider-notice').remove();
        
        // Show loading indicator and hide counter
        resultContainer.html('<div class="loading-indicator">Searching for images...</div>');
        $('#results-counter').hide();

        // Prepare request data with pagination and filters
        const requestData = {
            q: query,
            page: currentPage,
            per_page: 100
        };
        
        // Add filters if they exist
        if (currentFilters.orientation) {
            requestData.orientation = currentFilters.orientation;
        }
        if (currentFilters.color) {
            requestData.color = currentFilters.color;
        }
        if (currentFilters.size) {
            requestData.size = currentFilters.size;
        }
        if (currentFilters.category) {
            requestData.category = currentFilters.category;
        }
        if (currentFilters.order_by) {
            requestData.order_by = currentFilters.order_by;
        }
        requestData.media_type = currentFilters.media_type;

        // Track completed requests based on selected sources
        let selectedSources = currentFilters.sources;
        let completedRequests = 0;
        let totalResults = 0;
        let allResults = [];
        

        // Check if any sources are selected
        if (selectedSources.length === 0) {
            resultContainer.html('<div class="no-results">Please select at least one source to search.</div>');
            $('#results-counter').hide();
            return;
        }

        function processResults() {
            completedRequests++;
            if (completedRequests === selectedSources.length) {
                // All requests completed, display results
                displayResults(allResults);
            }
        }

        function displayResults(results) {
            resultContainer.empty();
            if (results.length === 0) {
                resultContainer.html('<div class="no-results">No images found. Try adjusting your search or filters.</div>');
                $('#pagination-controls').hide();
                $('#results-counter').hide();
                return;
            }
            
            // Show results counter
            $('#results-counter').text(`Showing ${results.length} images (Page ${currentPage})`).show();
            
            // Display results
            results.forEach(function(result) {
                $(resultContainer).append(result);
            });
            
            // Show pagination controls if we have results
            updatePaginationControls();
        }

        requestData.sources = selectedSources.join(',');
        // The unified endpoint returns every selected provider in one response.
        completedRequests = selectedSources.length - 1;
        $.ajax({
            url: 'api/search.php',
            data: requestData,
            method: 'GET',
            success: function(response) {
                (response.photos || []).forEach(function(photo) {
                    allResults.push(drawImage(
                        photo.source, photo.thumbnail_url, photo.image_url, photo.photo_page_url,
                        photo.photographer, photo.photographer_url, photo.description, photo.media_type, photo.video_url,
                        photo.width, photo.height, photo.duration
                    ));
                });
                const providerErrors = Object.entries(response.errors || {});
                if (providerErrors.length) {
                    $('<p>', { id: 'provider-notice', role: 'status' })
                        .text('Some sources are unavailable: ' + providerErrors.map(([source, error]) => source + ': ' + error).join('; '))
                        .insertBefore(resultContainer);
                }
                processResults();
            },
            error: function(result) {
                console.error('Image search request failed:', result);
                processResults();
            }
        });

        
    }

    function drawImage(source,imagePreview,imageBigger,imageLink,imagePhotographer,imagePhotographerLink,imageBlurb,mediaType,videoUrl,width,height,duration){
        // Get logo path based on source
        let logoPath = '';
        switch(source) {
            case 'pexels':
                logoPath = 'https://images.pexels.com/lib/api/pexels-white.png';
                break;
            case 'unsplash':
                logoPath = 'images/unsplash-mark.svg';
                break;
            case 'pixabay':
                logoPath = 'images/pixabay-logo.png';
                break;
            case 'openverse':
                logoPath = 'images/openverse-mark.svg';
                break;
            case 'wikimedia':
                logoPath = 'images/wikimedia-commons-mark.svg';
                break;
        }


        const isVideo = mediaType === 'video';
        const mediaBadge = isVideo ? "<b class='media-badge'>VIDEO</b>" : '';
        return "<div data-blurb='"+imageBlurb+"' data-source='"+source+"' data-photographer='"+imagePhotographer+"' data-photographer-link='"+imagePhotographerLink+"' data-width='"+(width || '')+"' data-height='"+(height || '')+"' data-duration='"+(duration || '')+"' class='image-container'><div href='"+imageLink+"' class='image-result' data-large-src='"+imageBigger+"' data-video-src='"+(videoUrl || '')+"'><img src='"+imagePreview+"' alt='"+imageBlurb+"' />"+mediaBadge+"<div class='source-logo'><img src='"+logoPath+"' alt='"+source+"' /></div></div></div>";

    }

    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }


    $(document).on('click','#results > div',function(){

        var source = $(this).attr('data-source');
        var photographerName = $(this).attr('data-photographer');
        var photographerLink = $(this).attr('data-photographer-link');
        var pageLink = $(this).find('.image-result').attr('href');
        var biggerImage = $(this).find('.image-result').attr('data-large-src');
        var videoUrl = $(this).find('.image-result').attr('data-video-src');
        var imageBlurb = $(this).attr('data-blurb');
        var width = $(this).attr('data-width');
        var height = $(this).attr('data-height');
        var duration = $(this).attr('data-duration');
        
        const sourceWebsites = {
            unsplash: 'https://www.unsplash.com',
            pexels: 'https://www.pexels.com',
            pixabay: 'https://www.pixabay.com',
            openverse: 'https://openverse.org',
            wikimedia: 'https://commons.wikimedia.org'
        };
        const sourceNames = { unsplash: 'Unsplash', pexels: 'Pexels', pixabay: 'Pixabay', openverse: 'Openverse', wikimedia: 'Wikimedia Commons' };
        $('#preview-block .preview-source-website').attr('href', sourceWebsites[source] || '#');
        $('#preview-block .preview-source-website').text(sourceNames[source] || source);
        $('#preview-block .preview-photographer').attr('href',photographerLink);
        $('#preview-block .preview-photographer').text(photographerName);
        $('#preview-block .preview-full-page').attr('href',pageLink);
        $('#preview-block .preview-media img').attr('src', biggerImage || $(this).find('.image-result img').attr('src')).toggle(!videoUrl);
        $('#preview-block video').remove();
        if (videoUrl) $('#preview-block .preview-media').append('<video controls src="'+videoUrl+'"></video>');
        $('#preview-block img').attr('title',imageBlurb);
        const mediaLabel = videoUrl ? 'Video' : 'Photo';
        const sourceName = sourceNames[source] || source;
        const metadata = [];
        if (width && height) metadata.push(width + ' × ' + height + ' px');
        if (duration) metadata.push(duration + ' sec');
        $('#preview-block .preview-meta').text(metadata.length ? ' · ' + metadata.join(' · ') : '');
        $('#preview-block .copy-credit').data({
            creditText: mediaLabel + ' by ' + photographerName + ' on ' + sourceName,
            creditHtml: '<p>' + mediaLabel + ' by <a href="' + escapeHtml(photographerLink) + '">' + escapeHtml(photographerName) + '</a> on <a href="' + escapeHtml(pageLink) + '">' + escapeHtml(sourceName) + '</a></p>'
        });
        $('#preview-block').show();

    });

    $(document).on('click','#preview-block .close-parent',function(){
        $('#preview-block').hide();
        $('#preview-block .preview-source-website').attr('href','');
        $('#preview-block .preview-source-website').text('');
        $('#preview-block img').removeAttr('src');
        $('#preview-block img').removeAttr('title');
        $('#preview-block video').remove();
    });

    $(document).on('click', '#preview-block .copy-credit', async function() {
        const button = $(this);
        const creditText = button.data('creditText');
        const creditHtml = button.data('creditHtml');
        try {
            if (window.ClipboardItem) {
                await navigator.clipboard.write([new ClipboardItem({
                    'text/plain': new Blob([creditText], { type: 'text/plain' }),
                    'text/html': new Blob([creditHtml], { type: 'text/html' })
                })]);
            } else {
                await navigator.clipboard.writeText(creditText);
            }
        } catch (error) {
            const area = $('<textarea>').val(creditText).appendTo('body').select();
            document.execCommand('copy');
            area.remove();
        }
        button.text('✓').addClass('copied');
        clearTimeout(button.data('resetTimer'));
        button.data('resetTimer', setTimeout(function() { button.text('⧉').removeClass('copied'); }, 3000));
    });

    $(document).on('submit','#one-query-to-rule-them-all',function(e){
        e.preventDefault();
    });

    // Pagination controls
    function updatePaginationControls() {
        let paginationHTML = '<div id="pagination-controls" class="pagination-controls">';
        
        if (currentPage > 1) {
            paginationHTML += '<button class="pagination-btn" data-page="' + (currentPage - 1) + '">← Previous</button>';
        }
        
        paginationHTML += '<span class="current-page">Page ' + currentPage + '</span>';
        paginationHTML += '<button class="pagination-btn" data-page="' + (currentPage + 1) + '">Next →</button>';
        paginationHTML += '</div>';
        
        $('#results').after(paginationHTML);
        $('#pagination-controls').show();
    }

    // Handle pagination clicks
    $(document).on('click', '.pagination-btn', function() {
        currentPage = parseInt($(this).data('page'));
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    // Handle filter changes
    $(document).on('change', '#orientation-filter', function() {
        currentFilters.orientation = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    $(document).on('change', '#color-filter', function() {
        currentFilters.color = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    $(document).on('change', '#size-filter', function() {
        currentFilters.size = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    $(document).on('change', '#category-filter', function() {
        currentFilters.category = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    $(document).on('change', '#order-filter', function() {
        currentFilters.order_by = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    $(document).on('mouseenter', '#results .image-container', function(event) {
        const card = $(this);
        const previewUrl = card.find('.image-result').attr('data-large-src') || card.find('.image-result img').attr('src');
        $('#hover-preview img').attr('src', previewUrl);
        $('#hover-preview p').text(card.attr('data-blurb') || 'Image preview');
        $('#hover-preview').css({ left: Math.max(8, Math.min(event.clientX + 18, window.innerWidth - 500)), top: Math.max(8, Math.min(event.clientY + 18, window.innerHeight - 380)) }).addClass('show');
    }).on('mousemove', '#results .image-container', function(event) {
        $('#hover-preview').css({ left: Math.max(8, Math.min(event.clientX + 18, window.innerWidth - 500)), top: Math.max(8, Math.min(event.clientY + 18, window.innerHeight - 380)) });
    }).on('mouseleave', '#results .image-container', function() {
        $('#hover-preview').removeClass('show');
    });

    $(document).on('change', '#media-type-filter', function() {
        currentFilters.media_type = $(this).val();
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

    // Custom multiselect functionality
    $(document).on('click', '.multiselect-trigger', function(e) {
        e.stopPropagation();
        const container = $(this).parent();
        const options = container.find('.multiselect-options');
        
        // Toggle dropdown
        options.toggleClass('show');
        $(this).toggleClass('active');
        
        // Close other dropdowns
        $('.custom-multiselect').not(container).find('.multiselect-options').removeClass('show');
        $('.custom-multiselect').not(container).find('.multiselect-trigger').removeClass('active');
    });

    $(document).on('click', '.multiselect-option', function(e) {
        e.stopPropagation();
        const checkbox = $(this).find('input[type="checkbox"]');
        checkbox.prop('checked', !checkbox.prop('checked'));
        updateSourceFilter();
    });

    // Close dropdown when clicking outside
    $(document).on('click', function() {
        $('.multiselect-options').removeClass('show');
        $('.multiselect-trigger').removeClass('active');
    });

    function updateSourceFilter() {
        const selectedSources = [];
        const selectedOptions = [];
        
        $('#source-filter-container .multiselect-option input[type="checkbox"]:checked').each(function() {
            selectedSources.push($(this).val());
            selectedOptions.push($(this).siblings('.option-text').text());
        });
        
        currentFilters.sources = selectedSources;
        
        
        // Update trigger text
        const triggerText = selectedSources.length === 5 ? 'All Sources' :
                           selectedSources.length === 0 ? 'No Sources' : 
                           selectedOptions.join(', ');
        $('#source-filter-container .multiselect-text').text(triggerText);
        
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    }

    // Clear filters
    $(document).on('click', '#clear-filters', function() {
        currentFilters.orientation = '';
        currentFilters.color = '';
        currentFilters.size = '';
        currentFilters.category = '';
        currentFilters.order_by = '';
        currentFilters.media_type = 'photos';
        currentFilters.sources = ['unsplash', 'pexels', 'pixabay', 'openverse', 'wikimedia'];
        $('#orientation-filter').val('');
        $('#color-filter').val('');
        $('#size-filter').val('');
        $('#category-filter').val('');
        $('#order-filter').val('');
        $('#media-type-filter').val('photos');
        
        // Reset custom multiselect
        $('#source-filter-container .multiselect-option input[type="checkbox"]').prop('checked', true);
        $('#source-filter-container .multiselect-text').text('All Sources');
        
        currentPage = 1;
        $('#results').empty();
        $('#pagination-controls').hide();
        searchImages();
    });

});
