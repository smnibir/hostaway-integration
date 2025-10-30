/**
 * Search Form JavaScript
 */

jQuery(document).ready(function($) {
    
    // Initialize Flatpickr for check-in
    const checkinPicker = flatpickr('#hostaway_checkin', {
        dateFormat: 'Y-m-d',
        minDate: 'today',
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length > 0) {
                // Auto-open checkout picker
                checkoutPicker.open();
                checkoutPicker.set('minDate', new Date(selectedDates[0].getTime() + 86400000)); // +1 day
            }
        }
    });
    
    // Initialize Flatpickr for check-out
    const checkoutPicker = flatpickr('#hostaway_checkout', {
        dateFormat: 'Y-m-d',
        minDate: new Date(new Date().getTime() + 86400000), // Tomorrow
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length > 0 && checkinPicker.selectedDates.length > 0) {
                const checkin = checkinPicker.selectedDates[0];
                const checkout = selectedDates[0];
                
                // Ensure minimum 1 night
                if (checkout <= checkin) {
                    checkoutPicker.setDate(new Date(checkin.getTime() + 86400000));
                }
            }
        }
    });
    
    // Guests selector
    $('.hostaway-guests-btn').on('click', function() {
        const action = $(this).data('action');
        const input = $(this).siblings('input[type="number"]');
        let current = parseInt(input.val()) || 1;
        
        if (action === 'plus' && current < 20) {
            current++;
        } else if (action === 'minus' && current > 1) {
            current--;
        }
        
        input.val(current);
    });
    
    // Submit form via AJAX instead of full page reload
    $('.hostaway-search-form').on('submit', function(e) {
        const form = $(this);
        const location = $('#hostaway_location').val();
        const checkin = $('#hostaway_checkin').val();
        const checkout = $('#hostaway_checkout').val();
        const guests = $('#hostaway_guests').val();
        
        // Update URL with search parameters
        const searchParams = new URLSearchParams();
        if (location && location !== 'all') searchParams.set('location', location);
        if (checkin) searchParams.set('checkin', checkin);
        if (checkout) searchParams.set('checkout', checkout);
        if (guests) searchParams.set('guests', guests);
        
        // Reload page with new parameters (this will trigger PHP to recalculate prices)
        window.location.search = searchParams.toString();
    });
    
});
