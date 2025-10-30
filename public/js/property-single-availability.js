/**
 * Availability Calendar JavaScript for Single Property Page
 */

jQuery(document).ready(function($) {
    
    if (typeof hostawayAvailabilityData === 'undefined') {
        return;
    }
    
    const listingId = hostawayAvailabilityData.listingId;
    let currentMonth = hostawayAvailabilityData.startDate.getMonth();
    let currentYear = hostawayAvailabilityData.startDate.getFullYear();
    let loadedMonths = 0;
    
    // Initialize calendar
    loadCalendarMonth(currentYear, currentMonth);
    
    // Previous month button
    $('#calendar-prev-month').on('click', function() {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        loadCalendarMonth(currentYear, currentMonth);
    });
    
    // Next month button
    $('#calendar-next-month').on('click', function() {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        loadCalendarMonth(currentYear, currentMonth);
    });
    
    // Load calendar month
    function loadCalendarMonth(year, month) {
        const monthKey = year + '-' + month;
        
        if (loadedMonths >= 6 && !confirm('Load more months?')) {
            return;
        }
        
        $('#calendar-loading').show();
        
        const startDate = new Date(year, month, 1);
        const endDate = new Date(year, month + 1, 0); // Last day of month
        
        const startDateStr = formatDate(startDate);
        const endDateStr = formatDate(endDate);
        
        $.ajax({
            url: hostawayData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hostaway_get_availability',
                nonce: hostawayData.nonce,
                listing_id: listingId,
                start_date: startDateStr,
                end_date: endDateStr
            },
            success: function(response) {
                $('#calendar-loading').hide();
                
                if (response.success && response.data.result) {
                    displayCalendar(year, month, response.data.result);
                    updateMonthDisplay(year, month);
                    loadedMonths++;
                } else {
                    console.error('Failed to load availability');
                }
            },
            error: function() {
                $('#calendar-loading').hide();
                console.error('Error loading availability');
            }
        });
    }
    
    // Display calendar
    function displayCalendar(year, month, availabilityData) {
        const today = new Date();
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const firstDayWeekday = firstDay.getDay();
        const daysInMonth = lastDay.getDate();
        
        let html = '<table class="hostaway-calendar-table"><thead><tr>';
        const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        weekDays.forEach(day => {
            html += '<th>' + day + '</th>';
        });
        html += '</tr></thead><tbody><tr>';
        
        // Add empty cells for days before month starts
        for (let i = 0; i < firstDayWeekday; i++) {
            html += '<td></td>';
        }
        
        // Create availability lookup
        const availabilityMap = {};
        if (availabilityData && availabilityData.length > 0) {
            availabilityData.forEach(day => {
                const dateKey = day.date.substring(0, 10);
                availabilityMap[dateKey] = day.isAvailable;
            });
        }
        
        // Add days of month
        for (let day = 1; day <= daysInMonth; day++) {
            const currentDate = new Date(year, month, day);
            const dateKey = formatDate(currentDate);
            const isPast = currentDate < today;
            const isToday = dateKey === formatDate(today);
            const isAvailable = availabilityMap[dateKey];
            
            let className = 'hostaway-calendar-day';
            if (isPast) {
                className += ' hostaway-past';
            } else if (isToday) {
                className += ' hostaway-today';
            } else if (isAvailable === 0 || isAvailable === false) {
                className += ' hostaway-booked';
            } else {
                className += ' hostaway-available';
            }
            
            html += '<td class="' + className + '">' + day + '</td>';
            
            // Start new row every Saturday
            if ((firstDayWeekday + day) % 7 === 0 && day < daysInMonth) {
                html += '</tr><tr>';
            }
        }
        
        html += '</tr></tbody></table>';
        
        $('#availability-calendar-grid').append(html);
    }
    
    // Update month display
    function updateMonthDisplay(year, month) {
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                           'July', 'August', 'September', 'October', 'November', 'December'];
        $('#current-month-year').text(monthNames[month] + ' ' + year);
    }
    
    // Format date as YYYY-MM-DD
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }
    
});
