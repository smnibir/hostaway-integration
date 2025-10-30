/**
 * Single Property Page JavaScript
 */

jQuery(document).ready(function($) {
    
    // Tab navigation
    $('.hostaway-tab-link').on('click', function(e) {
        e.preventDefault();
        
        const tab = $(this).data('tab');
        
        // Update active tab
        $('.hostaway-tab-link').removeClass('active');
        $(this).addClass('active');
        
        // Show corresponding tab pane
        $('.hostaway-tab-pane').removeClass('active');
        $('#tab-' + tab).addClass('active');
        
        // Update URL hash
        window.location.hash = 'tab-' + tab;
        
        // Initialize tab-specific features
        if (tab === 'availability') {
            initializeAvailabilityCalendar();
        } else if (tab === 'map') {
            initializeSinglePropertyMap();
        }
    });
    
    // Check URL hash on load
    if (window.location.hash) {
        const hash = window.location.hash.replace('#', '');
        $('.hostaway-tab-link[data-tab="' + hash.replace('tab-', '') + '"]').trigger('click');
    }
    
    // Gallery thumbnails - update main image on click
    $(document).on('click', '.hostaway-thumb', function() {
        const imgSrc = $(this).data('img');
        if (imgSrc) {
            $('#hostaway-main-gallery-image').attr('src', imgSrc);
            $('.hostaway-thumb').removeClass('active');
            $(this).addClass('active');
        }
    });
    
    // Click main image to open lightbox
    $(document).on('click', '#hostaway-main-gallery-image', function() {
        if (typeof hostawayPropertyImages !== 'undefined' && hostawayPropertyImages.length > 0) {
            showLightbox(0);
        }
    });
    
    // Lightbox functionality
    function showLightbox(index) {
        if (typeof hostawayPropertyImages === 'undefined' || hostawayPropertyImages.length === 0) {
            return;
        }
        
        if (index < 0) index = hostawayPropertyImages.length - 1;
        if (index >= hostawayPropertyImages.length) index = 0;
        
        currentImageIndex = index;
        const image = hostawayPropertyImages[index];
        
        if (image && image.url) {
            $('#lightbox-img').attr('src', image.url);
            $('#lightbox-img').attr('alt', image.caption || '');
            $('.hostaway-lightbox-counter').text((index + 1) + ' / ' + hostawayPropertyImages.length);
            $('#hostaway-lightbox').fadeIn(300);
        }
    }
    
    if (typeof hostawayPropertyImages !== 'undefined' && hostawayPropertyImages.length > 0) {
        let currentImageIndex = 0;
        
        // View All Images button
        $(document).on('click', '#view-all-images', function(e) {
            e.preventDefault();
            currentImageIndex = 0;
            showLightbox(currentImageIndex);
        });
        
        // Click on thumbnails to open lightbox
        $(document).on('click', '.hostaway-thumb', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $thumbs = $('.hostaway-thumb');
            const index = $thumbs.index(this) + 1; // +1 because main image is at index 0
            if (index < hostawayPropertyImages.length) {
                showLightbox(index);
            }
        });
        
        // Close lightbox
        $(document).on('click', '.hostaway-lightbox-close', function() {
            $('#hostaway-lightbox').fadeOut(300);
        });
        
        // Click outside to close
        $(document).on('click', '#hostaway-lightbox', function(e) {
            if ($(e.target).is('#hostaway-lightbox')) {
                $('#hostaway-lightbox').fadeOut(300);
            }
        });
        
        // Navigation
        $(document).on('click', '.hostaway-lightbox-prev', function() {
            showLightbox(currentImageIndex - 1);
        });
        
        $(document).on('click', '.hostaway-lightbox-next', function() {
            showLightbox(currentImageIndex + 1);
        });
        
        // Keyboard navigation
        $(document).on('keydown', function(e) {
            if ($('#hostaway-lightbox').is(':visible')) {
                if (e.key === 'ArrowLeft') {
                    showLightbox(currentImageIndex - 1);
                } else if (e.key === 'ArrowRight') {
                    showLightbox(currentImageIndex + 1);
                } else if (e.key === 'Escape') {
                    $('#hostaway-lightbox').fadeOut(300);
                }
            }
        });
    }
    
    // Initialize booking form date pickers
    function initializeBookingDatePickers() {
        if ($('#booking_checkin').length && typeof flatpickr !== 'undefined') {
            
            const bookingCheckin = flatpickr('#booking_checkin', {
                dateFormat: 'Y-m-d',
                minDate: 'today',
                onChange: function(selectedDates, dateStr) {
                    console.log('Checkin changed:', dateStr);
                    if (selectedDates.length > 0) {
                        if ($('#booking_checkout').length) {
                            const bookingCheckout = flatpickr('#booking_checkout');
                            if (bookingCheckout && bookingCheckout.selectedDates.length > 0) {
                                const checkinDate = selectedDates[0].getTime();
                                const checkoutDate = bookingCheckout.selectedDates[0].getTime();
                                
                                // If checkout is before or same as checkin, clear it
                                if (checkoutDate <= checkinDate) {
                                    bookingCheckout.clear();
                                }
                            }
                            
                            const minCheckout = new Date(selectedDates[0].getTime() + 86400000);
                            bookingCheckout.set('minDate', minCheckout);
                        }
                        calculatePrice();
                    }
                }
            });
            
            const bookingCheckout = flatpickr('#booking_checkout', {
                dateFormat: 'Y-m-d',
                minDate: new Date(new Date().getTime() + 86400000),
                onChange: function(selectedDates, dateStr) {
                    console.log('Checkout changed:', dateStr);
                    if (selectedDates.length > 0) {
                        calculatePrice();
                    }
                }
            });
            
            console.log('Booking date pickers initialized');
            window.hostawayBookingCheckin = bookingCheckin;
            window.hostawayBookingCheckout = bookingCheckout;
        }
    }
    
    // Initialize after page load
    setTimeout(initializeBookingDatePickers, 300);
    
    // Also initialize when availability calendar loads (in case it loads later)
    $(document).on('availabilityCalendarLoaded', function() {
        if (typeof window.hostawayBookingCheckin === 'undefined') {
            initializeBookingDatePickers();
        }
    });
    
    // Guests selector
    $('.hostaway-booking-form .hostaway-guests-btn').on('click', function() {
        const action = $(this).data('action');
        const input = $('#booking_guests');
        let current = parseInt(input.val()) || 1;
        
        if (action === 'plus' && current < 20) {
            current++;
        } else if (action === 'minus' && current > 1) {
            current--;
        }
        
        input.val(current);
        calculatePrice();
    });
    
    // Additional fees
    $('.hostaway-fee-option input[type="checkbox"]').on('change', function() {
        calculatePrice();
    });
    
    // Calculate price via AJAX
    function calculatePrice() {
        const checkin = $('#booking_checkin').val();
        const checkout = $('#booking_checkout').val();
        const guests = parseInt($('#booking_guests').val()) || 1;
        const listingId = hostawayData.listingId;
        
        console.log('Calculating price for:', checkin, checkout, guests, listingId);
        
        if (!checkin || !checkout || !listingId) {
            $('#hostaway-booking-message').show();
            $('#hostaway-price-breakdown').hide();
            $('#hostaway-total-price').hide();
            return;
        }
        
        $('#hostaway-booking-message').hide();
        
        // Show loading state
        const priceDisplay = $('#hostaway-price-amount');
        const originalText = priceDisplay.text();
        priceDisplay.text('Calculating...');
        
        // Get price details from API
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
                console.log('Price response:', response);
                
                if (response.success && response.data) {
                    const priceData = response.data.result || response.data;
                    console.log('Price data:', priceData);
                    displayPriceBreakdown(priceData, checkin, checkout, guests);
                } else {
                    console.error('Failed to get price:', response);
                    priceDisplay.text(originalText);
                    $('#hostaway-booking-message').text('Unable to calculate price. Please try again.').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Price calculation error:', error, xhr.responseJSON);
                $('#hostaway-booking-message').text('Error calculating price. Please check console for details.').show();
                priceDisplay.text(originalText);
            }
        });
    }
    
    // Display price breakdown
    function displayPriceBreakdown(priceData, checkin, checkout, guests) {
        const checkinDate = new Date(checkin);
        const checkoutDate = new Date(checkout);
        const nights = Math.ceil((checkoutDate - checkinDate) / (1000 * 60 * 60 * 24));
        
        const totalPrice = parseFloat(priceData.totalPrice || 0);
        const basePrice = parseFloat(priceData.basePrice || priceData.basePricePerNight || 0);
        
        // Show total price in price display area
        $('#total-amount-value').text('$' + totalPrice.toFixed(2));
        $('#hostaway-total-price').show();
        
        // Hide per night price when dates selected
        $('#hostaway-price-amount').parent().hide();
        
        // Update breakdown
        $('#breakdown-nights').text(nights);
        $('#breakdown-base').text('$' + totalPrice.toFixed(2));
        $('#breakdown-total').text('$' + totalPrice.toFixed(2));
        $('#hostaway-price-breakdown').show();
    }
    
    // Instant booking
    $('#hostaway-instant-booking').on('click', function() {
        const checkin = $('#booking_checkin').val();
        const checkout = $('#booking_checkout').val();
        const guests = parseInt($('#booking_guests').val()) || 1;
        const listingId = hostawayData.listingId;
        
        if (!checkin || !checkout || !listingId) {
            $('#hostaway-booking-message').show();
            return;
        }
        
        const additionalFees = [];
        $('.hostaway-fee-option input:checked').each(function() {
            additionalFees.push({
                name: $(this).val(),
                price: parseFloat($(this).data('price') || 0)
            });
        });
        
        $.ajax({
            url: hostawayData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hostaway_add_to_cart',
                nonce: hostawayData.nonce,
                listing_id: listingId,
                checkin: checkin,
                checkout: checkout,
                guests: guests,
                additional_fees: additionalFees
            },
            success: function(response) {
                if (response.success) {
                    if (response.data.cart_url) {
                        window.location.href = response.data.cart_url;
                    } else {
                        window.location.href = '/cart/'; // WooCommerce cart URL
                    }
                } else {
                    $('#hostaway-booking-message').text(response.data.message || 'Error adding to cart').show();
                }
            },
            error: function() {
                $('#hostaway-booking-message').text('Error processing booking').show();
            }
        });
    });
    
    // Social share
    $('.hostaway-share-btn').on('click', function(e) {
        e.preventDefault();
        const platform = $(this).data('platform');
        const url = encodeURIComponent(window.location.href);
        const title = encodeURIComponent(document.title);
        
        let shareUrl = '';
        
        switch (platform) {
            case 'facebook':
                shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + url;
                break;
            case 'twitter':
                shareUrl = 'https://twitter.com/intent/tweet?url=' + url + '&text=' + title;
                break;
            case 'linkedin':
                shareUrl = 'https://www.linkedin.com/shareArticle?url=' + url + '&title=' + title;
                break;
            case 'pinterest':
                shareUrl = 'https://pinterest.com/pin/create/button/?url=' + url + '&description=' + title;
                break;
            case 'email':
                shareUrl = 'mailto:?subject=' + title + '&body=' + url;
                break;
        }
        
        if (shareUrl) {
            window.open(shareUrl, '_blank', 'width=600,height=400');
        }
    });
    
    // Toggle password visibility
    $('#hostaway-toggle-password').on('click', function() {
        const passwordInput = $('#hostaway-login-password');
        const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
        passwordInput.attr('type', type);
        $(this).toggleClass('fa-eye fa-eye-slash');
    });
    
    // Initialize availability calendar
    function initializeAvailabilityCalendar() {
        const listingId = hostawayData.listingId;
        if (!listingId) return;
        
        const calendarContainer = $('#hostaway-availability-calendar');
        if (calendarContainer.length === 0) return;
        
        // Fetch availability data and render calendar
        // This would use a calendar library like FullCalendar or custom implementation
        // For now, we'll show a placeholder
        calendarContainer.html('<p>Calendar will be loaded here. Fetch availability data from API and render dates with pricing.</p>');
    }
    
    // Initialize single property map
    function initializeSinglePropertyMap() {
        if (typeof google === 'undefined' || typeof hostawayMapData === 'undefined') {
            return;
        }
        
        const mapContainer = $('#hostaway-property-map-single');
        if (mapContainer.length === 0 || !hostawayMapData.lat || !hostawayMapData.lng) {
            return;
        }
        
        const map = new google.maps.Map(mapContainer[0], {
            zoom: 15,
            center: { lat: hostawayMapData.lat, lng: hostawayMapData.lng }
        });
        
        // Create custom marker with image
        const markerIcon = hostawayMapData.image ? {
            url: hostawayMapData.image,
            scaledSize: new google.maps.Size(50, 50),
            origin: new google.maps.Point(0, 0),
            anchor: new google.maps.Point(25, 50)
        } : null;
        
        const marker = new google.maps.Marker({
            position: { lat: hostawayMapData.lat, lng: hostawayMapData.lng },
            map: map,
            title: hostawayMapData.title,
            icon: markerIcon
        });
        
        // Custom info window with image and details
        let infoContent = '<div class="hostaway-map-info-window">';
        if (hostawayMapData.image) {
            infoContent += '<img src="' + hostawayMapData.image + '" alt="' + hostawayMapData.title + '" style="width: 200px; height: 120px; object-fit: cover; border-radius: 4px; margin-bottom: 10px;">';
        }
        infoContent += '<div><strong>' + hostawayMapData.title + '</strong><br>' + hostawayMapData.address + '</div>';
        infoContent += '</div>';
        
        const infoWindow = new google.maps.InfoWindow({
            content: infoContent
        });
        
        marker.addListener('click', function() {
            infoWindow.open(map, marker);
        });
        
        // Auto-open info window
        infoWindow.open(map, marker);
        
        window.singlePropertyMap = map;
    }
    
    // Initialize map when Location section is visible
    function checkAndInitMap() {
        if ($('#section-location').length && typeof hostawayMapData !== 'undefined') {
            if ($('#section-location').offset().top < $(window).scrollTop() + $(window).height() - 100) {
                if (!$('#hostaway-property-map-single').data('initialized')) {
                    initializeSinglePropertyMap();
                    $('#hostaway-property-map-single').data('initialized', true);
                }
            }
        }
    }
    
    // Check on scroll
    $(window).on('scroll', function() {
        checkAndInitMap();
    });
    
    // Check on page load
    setTimeout(checkAndInitMap, 500);
    
    // Auto-initialize map when Location tab is clicked
    $(document).on('click', 'a[href="#section-location"]', function() {
        setTimeout(function() {
            if (!$('#hostaway-property-map-single').data('initialized')) {
                initializeSinglePropertyMap();
                $('#hostaway-property-map-single').data('initialized', true);
            }
        }, 200);
    });
    
});
