/**
 * Property Archive JavaScript
 */

jQuery(document).ready(function($) {
    
    // Filter modal toggle
    $('#hostaway-open-filters').on('click', function() {
        $('#hostaway-filter-modal').addClass('active');
    });
    
    $('.hostaway-filter-modal-close, .hostaway-filter-modal').on('click', function(e) {
        if (e.target === this) {
            $('#hostaway-filter-modal').removeClass('active');
        }
    });
    
    // Map toggle
    let showMap = false;
    $('#hostaway-toggle-map').on('click', function() {
        showMap = !showMap;
        const container = $('.hostaway-properties-container');
        const mapToggle = $(this);
        
        if (showMap) {
            container.addClass('with-map');
            mapToggle.find('span').text('Hide Map');
            initializeArchiveMap();
        } else {
            container.removeClass('with-map');
            mapToggle.find('span').text('Show Map');
        }
    });
    
    // Apply filters
    $('#hostaway-apply-filters').on('click', function() {
        const amenities = [];
        $('#hostaway-filter-modal input[name="amenity[]"]:checked').each(function() {
            amenities.push($(this).val());
        });
        
        // Reload properties via AJAX
        loadProperties({
            amenities: amenities
        });
        
        $('#hostaway-filter-modal').removeClass('active');
    });
    
    // Clear filters
    $('#hostaway-clear-filters').on('click', function() {
        $('#hostaway-filter-modal input[type="checkbox"]').prop('checked', false);
    });
    
    // Reset all filters
    $('#hostaway-reset-filters').on('click', function() {
        window.location.href = window.location.pathname;
    });
    
    // Load properties via AJAX
    function loadProperties(filters = {}) {
        const formData = new FormData();
        formData.append('action', 'hostaway_get_properties');
        formData.append('nonce', hostawayData.nonce);
        
        // Get current URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        formData.append('location', urlParams.get('location') || '');
        formData.append('checkin', urlParams.get('checkin') || '');
        formData.append('checkout', urlParams.get('checkout') || '');
        formData.append('guests', urlParams.get('guests') || '');
        
        if (filters.amenities) {
            formData.append('amenities', JSON.stringify(filters.amenities));
        }
        
        formData.append('show_map', showMap);
        formData.append('per_page', 15);
        formData.append('page', 1);
        
        $.ajax({
            url: hostawayData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    renderProperties(response.data.properties);
                    if (showMap) {
                        updateArchiveMap(response.data.properties);
                    }
                }
            }
        });
    }
    
    // Render properties
    function renderProperties(properties) {
        const grid = $('#hostaway-properties-grid');
        grid.empty();
        
        if (properties.length === 0) {
            grid.html('<p class="hostaway-no-properties">No properties found.</p>');
            return;
        }
        
        // Properties would be rendered via PHP template or here via JS
        // For now, we'll reload the page with filters
        const amenities = [];
        $('#hostaway-filter-modal input[name="amenity[]"]:checked').each(function() {
            amenities.push($(this).val());
        });
        
        if (amenities.length > 0) {
            const url = new URL(window.location);
            url.searchParams.set('amenities', amenities.join(','));
            window.location.href = url.toString();
        }
    }
    
    // Initialize Swiper for property images
    $('.hostaway-property-swiper').each(function() {
        new Swiper($(this)[0], {
            slidesPerView: 1,
            spaceBetween: 0,
            pagination: {
                el: $(this).find('.swiper-pagination')[0],
                clickable: true,
            },
            navigation: {
                nextEl: $(this).find('.swiper-button-next')[0],
                prevEl: $(this).find('.swiper-button-prev')[0],
            },
        });
    });
    
    // Property tile hover for map sync
    $('.hostaway-property-tile').on('mouseenter', function() {
        const listingId = $(this).data('listing-id');
        // Highlight corresponding marker on map
        if (window.archiveMapMarkers && window.archiveMapMarkers[listingId]) {
            // Add highlight class or change marker icon
        }
    });
    
    // Initialize archive map
    function initializeArchiveMap() {
        if (typeof google === 'undefined') {
            return;
        }
        
        const mapContainer = $('#hostaway-properties-map');
        if (mapContainer.length === 0) {
            return;
        }
        
        const properties = [];
        $('.hostaway-property-tile').each(function() {
            const lat = $(this).data('lat');
            const lng = $(this).data('lng');
            const listingId = $(this).data('listing-id');
            const image = $(this).data('image');
            const title = $(this).find('.hostaway-property-title').text();
            
            if (lat && lng) {
                properties.push({
                    lat: parseFloat(lat),
                    lng: parseFloat(lng),
                    listingId: listingId,
                    image: image,
                    title: title,
                    element: $(this)
                });
            }
        });
        
        if (properties.length === 0) {
            return;
        }
        
        const map = new google.maps.Map(mapContainer[0], {
            zoom: 10,
            center: { lat: properties[0].lat, lng: properties[0].lng }
        });
        
        const bounds = new google.maps.LatLngBounds();
        window.archiveMapMarkers = {};
        
        properties.forEach(function(property) {
            // Create custom marker with image
            let markerIcon = null;
            if (property.image) {
                markerIcon = {
                    url: property.image,
                    scaledSize: new google.maps.Size(40, 40),
                    origin: new google.maps.Point(0, 0),
                    anchor: new google.maps.Point(20, 40)
                };
            }
            
            const marker = new google.maps.Marker({
                position: { lat: property.lat, lng: property.lng },
                map: map,
                title: property.title,
                icon: markerIcon
            });
            
            // Custom info window with image and title
            let infoContent = '<div class="hostaway-map-info-window">';
            if (property.image) {
                infoContent += '<img src="' + property.image + '" alt="' + property.title + '" style="width: 200px; height: 120px; object-fit: cover; border-radius: 4px; margin-bottom: 10px;">';
            }
            infoContent += '<div><strong>' + property.title + '</strong></div>';
            infoContent += '</div>';
            
            const infoWindow = new google.maps.InfoWindow({
                content: infoContent
            });
            
            window.archiveMapMarkers[property.listingId] = {
                marker: marker,
                infoWindow: infoWindow
            };
            bounds.extend(marker.getPosition());
            
            // Marker click - open info window
            marker.addListener('click', function() {
                // Close all other info windows
                properties.forEach(function(prop) {
                    if (window.archiveMapMarkers[prop.listingId] && prop.listingId !== property.listingId) {
                        window.archiveMapMarkers[prop.listingId].infoWindow.close();
                    }
                });
                infoWindow.open(map, marker);
                property.element[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                property.element.addClass('highlight');
                setTimeout(function() {
                    property.element.removeClass('highlight');
                }, 2000);
            });
            
            // Property hover - show info window
            property.element.on('mouseenter', function() {
                infoWindow.open(map, marker);
            });
            
            property.element.on('mouseleave', function() {
                // Don't close on mouse leave to keep info window visible
            });
        });
        
        map.fitBounds(bounds);
        window.archiveMap = map;
    }
    
    function updateArchiveMap(properties) {
        // Update map with new properties
        if (window.archiveMap) {
            initializeArchiveMap();
        }
    }
    
});
