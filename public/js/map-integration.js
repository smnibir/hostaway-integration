/**
 * Map Integration JavaScript
 */

jQuery(document).ready(function($) {
    
    // This file handles general map functionality
    // Archive map is handled in property-archive.js
    // Single property map is handled in property-single.js
    
    // Global map utilities
    window.HostawayMaps = {
        
        /**
         * Create custom marker icon
         */
        getMarkerIcon: function(color = '#8B4513') {
            return {
                path: google.maps.SymbolPath.CIRCLE,
                fillColor: color,
                fillOpacity: 1,
                strokeColor: '#fff',
                strokeWeight: 2,
                scale: 8
            };
        },
        
        /**
         * Create info window content
         */
        createInfoWindow: function(property) {
            return '<div class="hostaway-map-info-window">' +
                '<h4>' + property.title + '</h4>' +
                '<p>' + property.city + ', ' + property.country + '</p>' +
                '<p><strong>' + property.price_label + '</strong></p>' +
                '<a href="' + property.permalink + '">View Details</a>' +
                '</div>';
        },
        
        /**
         * Fit map bounds to markers
         */
        fitBounds: function(map, markers) {
            if (markers.length === 0) return;
            
            const bounds = new google.maps.LatLngBounds();
            markers.forEach(function(marker) {
                bounds.extend(marker.getPosition());
            });
            
            map.fitBounds(bounds);
            
            // Ensure minimum zoom
            google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                if (map.getZoom() > 15) {
                    map.setZoom(15);
                }
            });
        }
    };
    
});
