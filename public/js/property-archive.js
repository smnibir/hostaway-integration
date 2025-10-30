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
        
        if (filters.amenities && filters.amenities.length > 0) {
            formData.append('amenities', JSON.stringify(filters.amenities));
        } else {
            formData.append('amenities', '[]');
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
        // For now, keep server rendering and just refresh prices below
        const url = new URL(window.location);
        const checkin = url.searchParams.get('checkin') || '';
        const checkout = url.searchParams.get('checkout') || '';
        const guests = url.searchParams.get('guests') || '';
        
        // If dates are provided, override tile prices via AJAX
        if (checkin && checkout && guests) {
            updateTilePrices(checkin, checkout, guests);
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

    // On initial page load, override prices if URL has dates
    (function initTilePriceOverrides() {
        const url = new URL(window.location);
        const checkin = url.searchParams.get('checkin') || '';
        const checkout = url.searchParams.get('checkout') || '';
        const guests = url.searchParams.get('guests') || '';
        if (checkin && checkout && guests) {
            updateTilePrices(checkin, checkout, guests);
        }
    })();

    // Override each tile's price using AJAX total
    function updateTilePrices(checkin, checkout, guests) {
        $('.hostaway-property-tile').each(function() {
            const $tile = $(this);
            const listingId = $tile.data('listing-id');
            const $priceEl = $tile.find('.hostaway-property-price');
            if (!$priceEl.length || !listingId) return;

            const original = $priceEl.text();
            $priceEl.text('Calculating...');

            $.ajax({
                url: hostawayData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'hostaway_get_price_details',
                    nonce: hostawayData.nonce,
                    listing_id: listingId,
                    checkin: checkin,
                    checkout: checkout,
                    guests: guests
                },
                success: function(response) {
                    if (response && response.success && response.data) {
                        const data = response.data.result || response.data;
                        const total = parseFloat(data.totalPrice || 0);
                        if (!isNaN(total) && total > 0) {
                            $priceEl.text('£' + total.toFixed(2) + ' Total');
                            return;
                        }
                    }
                    $priceEl.text(original);
                },
                error: function() {
                    $priceEl.text(original);
                }
            });
        });
    }
    
    // Initialize archive map with Leaflet
    function initializeArchiveMap() {
        if (typeof L === 'undefined') {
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
        
        // Initialize Leaflet map
        const map = L.map(mapContainer[0]).setView([properties[0].lat, properties[0].lng], 10);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
        
        // Create marker cluster group
        const markers = L.markerClusterGroup({
            maxClusterRadius: 50,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true
        });
        
        window.archiveMapMarkers = {};
        
            // Get custom map icon from settings
            const customMapIcon = typeof hostawayData !== 'undefined' && hostawayData.customMapIcon ? hostawayData.customMapIcon : '';
            
            properties.forEach(function(property) {
                // Create custom marker icon
                let iconUrl = property.image;
                if (customMapIcon) {
                    iconUrl = customMapIcon;
                } else if (!iconUrl) {
                    iconUrl = 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png';
                }
                
                let markerIcon = L.icon({
                    iconUrl: iconUrl,
                    iconSize: customMapIcon ? [40, 40] : [40, 40],
                    iconAnchor: customMapIcon ? [20, 40] : [20, 40],
                    popupAnchor: [0, -40]
                });
            
            // Create marker
            const marker = L.marker([property.lat, property.lng], {
                icon: markerIcon
            });
            
            // Create popup content
            let popupContent = '<div class="hostaway-map-popup">';
            if (property.image) {
                popupContent += '<img src="' + property.image + '" alt="' + property.title + '" style="width: 200px; height: 120px; object-fit: cover; border-radius: 4px; margin-bottom: 10px;">';
            }
            popupContent += '<div><strong>' + property.title + '</strong></div>';
            popupContent += '</div>';
            
            marker.bindPopup(popupContent);
            
            window.archiveMapMarkers[property.listingId] = marker;
            
            // Marker click - scroll to property
            marker.on('click', function() {
                property.element[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                property.element.addClass('highlight');
                setTimeout(function() {
                    property.element.removeClass('highlight');
                }, 2000);
            });
            
            // Property hover - open popup
            property.element.on('mouseenter', function() {
                marker.openPopup();
            });
            
            markers.addLayer(marker);
        });
        
        map.addLayer(markers);
        
        // Fit bounds to show all markers
        if (properties.length > 1) {
            const bounds = L.latLngBounds(properties.map(p => [p.lat, p.lng]));
            map.fitBounds(bounds);
        }
        
        window.archiveMap = map;
    }
    
    function updateArchiveMap(properties) {
        // Update map with new properties
        if (window.archiveMap) {
            initializeArchiveMap();
        }
    }
    
});
