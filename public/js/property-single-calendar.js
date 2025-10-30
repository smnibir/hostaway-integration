/**
 * Availability Calendar with Pricing
 */

jQuery(document).ready(function($) {
    
    if (typeof hostawayAvailabilityData === 'undefined') {
        return;
    }
    
    const listingId = hostawayAvailabilityData.listingId;
    const today = new Date();
    today.setHours(0, 0, 0, 0); // Reset to midnight for comparison
    let currentDisplayMonth = today.getMonth();
    let currentDisplayYear = today.getFullYear();
    
    // Load initial 2 months (current and next) side by side
    loadInitialCalendar();
    
    // Trigger event when calendar is loaded
    setTimeout(function() {
        $(document).trigger('availabilityCalendarLoaded');
    }, 1000);
    
    // Previous month button
    $('#calendar-prev-months').on('click', function() {
        currentDisplayMonth--;
        if (currentDisplayMonth < 0) {
            currentDisplayMonth = 11;
            currentDisplayYear--;
        }
        loadTwoMonths();
    });
    
    // Next month button
    $('#calendar-next-months').on('click', function() {
        currentDisplayMonth++;
        if (currentDisplayMonth > 11) {
            currentDisplayMonth = 0;
            currentDisplayYear++;
        }
        loadTwoMonths();
    });
    
    // Load initial calendar (current + next month)
    function loadInitialCalendar() {
        loadTwoMonths();
    }
    
    // Load two months side by side
    function loadTwoMonths() {
        // Always clear the grid first
        $('#availability-calendar-grid').empty();
        
        const month1 = currentDisplayMonth;
        const year1 = currentDisplayYear;
        
        const month2 = month1 + 1;
        const year2 = month2 > 11 ? currentDisplayYear + 1 : currentDisplayYear;
        const month2Adjusted = month2 > 11 ? 0 : month2;
        
        // Reset the loaded months array to prevent duplicates
        hostawayAvailabilityData.loadedMonths = [];
        
        // Load both months sequentially
        let monthsLoaded = 0;
        
        function tryAddMonth() {
            if (monthsLoaded >= 2) {
                return; // Stop after 2 months
            }
        }
        
        // Load month 1
        loadSingleMonth(year1, month1, false, function() {
            monthsLoaded++;
            // Load month 2 after month 1 is done
            if (monthsLoaded === 1) {
                loadSingleMonth(year2, month2Adjusted, false, function() {
                    monthsLoaded++;
                });
            }
        });
    }
    
    // Load single month calendar
    function loadSingleMonth(year, month, showLoading = true, callback = null) {
        const monthKey = year + '-' + month;
        
        // Check if already loaded
        if (hostawayAvailabilityData.loadedMonths.indexOf(monthKey) !== -1) {
            if (callback) callback();
            return;
        }
        
        if (showLoading) {
            $('#calendar-loading').show();
        }
        
        const startDate = new Date(year, month, 1);
        const endDate = new Date(year, month + 1, 0);
        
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
                if (showLoading) {
                    $('#calendar-loading').hide();
                }
                
                if (response.success && response.data.result) {
                    displayMonthCalendar(year, month, response.data.result);
                    hostawayAvailabilityData.loadedMonths.push(monthKey);
                } else {
                    console.error('Failed to load availability');
                }
                
                if (callback) callback();
            },
            error: function(xhr, status, error) {
                if (showLoading) {
                    $('#calendar-loading').hide();
                }
                console.error('Error loading availability:', error);
                if (callback) callback();
            }
        });
    }
    
    // Display month calendar with pricing
    function displayMonthCalendar(year, month, availabilityData) {
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const firstDayWeekday = firstDay.getDay();
        const daysInMonth = lastDay.getDate();
        
        const monthKey = year + '_' + month;
        
        let html = '<div class="hostaway-month-calendar" data-month="' + monthKey + '">';
        html += '<h4 class="calendar-month-title">' + getMonthName(month) + ' ' + year + '</h4>';
        html += '<table class="hostaway-calendar-table"><thead><tr>';
        
        const weekDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        weekDays.forEach(day => {
            html += '<th>' + day + '</th>';
        });
        
        html += '</tr></thead><tbody><tr>';
        
        // Create availability and pricing lookup
        const dataMap = {};
        if (availabilityData && availabilityData.length > 0) {
            availabilityData.forEach(day => {
                const dateKey = day.date.substring(0, 10);
                dataMap[dateKey] = {
                    available: day.isAvailable,
                    price: day.price || 0
                };
            });
        }
        
        // Add empty cells for days before month starts
        for (let i = 0; i < firstDayWeekday; i++) {
            html += '<td class="hostaway-calendar-empty"></td>';
        }
        
        // Add days of month
        for (let day = 1; day <= daysInMonth; day++) {
            const currentDate = new Date(year, month, day);
            currentDate.setHours(0, 0, 0, 0);
            const dateKey = formatDate(currentDate);
            const isPast = currentDate < today;
            const isToday = currentDate.getTime() === today.getTime();
            const dayData = dataMap[dateKey];
            
            let className = 'hostaway-calendar-day';
            let available = true;
            let price = 0;
            
            if (isPast) {
                className += ' hostaway-past';
                available = false;
            } else if (isToday) {
                className += ' hostaway-today';
            } else if (dayData) {
                available = dayData.available === 1 || dayData.available === true;
                price = dayData.price;
                
                if (!available) {
                    className += ' hostaway-booked';
                } else {
                    className += ' hostaway-available';
                }
            } else {
                className += ' hostaway-available';
            }
            
            let cellContent = '<span class="day-number">' + day + '</span>';
            if (price > 0 && !isPast) {
                cellContent += '<span class="day-price">$' + price.toFixed(0) + '</span>';
            }
            
            html += '<td class="' + className + '" data-date="' + dateKey + '" data-available="' + (available ? '1' : '0') + '" data-price="' + price + '">' + cellContent + '</td>';
            
            // Start new row every Saturday
            if ((firstDayWeekday + day) % 7 === 0 && day < daysInMonth) {
                html += '</tr><tr>';
            }
        }
        
        // Close any remaining table cells
        const remainingCells = 7 - ((firstDayWeekday + daysInMonth - 1) % 7) - 1;
        for (let i = 0; i < remainingCells; i++) {
            html += '<td class="hostaway-calendar-empty"></td>';
        }
        
        html += '</tr></tbody></table></div>';
        
        $('#availability-calendar-grid').append(html);
    }
    
    // Format date as YYYY-MM-DD
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }
    
    // Get month name
    function getMonthName(month) {
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                           'July', 'August', 'September', 'October', 'November', 'December'];
        return monthNames[month];
    }
    
});
