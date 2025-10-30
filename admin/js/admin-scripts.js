/**
 * Hostaway Integration - Admin Scripts
 */

jQuery(document).ready(function($) {
    
    // Validate credentials button
    $('#hostaway-validate-btn').on('click', function(e) {
        e.preventDefault();
        
        const accountId = $('#hostaway_account_id').val();
        const apiKey = $('#hostaway_api_key').val();
        
        if (!accountId || !apiKey) {
            alert('Please enter both Account ID and API Key');
            return;
        }
        
        $(this).prop('disabled', true).text('Validating...');
        
        $.ajax({
            url: hostawayAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hostaway_validate_credentials',
                nonce: hostawayAdmin.nonce,
                account_id: accountId,
                api_key: apiKey
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    location.reload();
                } else {
                    alert(response.data.message || 'Validation failed');
                }
            },
            error: function() {
                alert('Error validating credentials');
            },
            complete: function() {
                $('#hostaway-validate-btn').prop('disabled', false).text('Validate & Generate Token');
            }
        });
    });
    
    // Sync now button
    $('button[name="hostaway_sync_now"]').on('click', function() {
        if (!confirm('This will sync all properties from Hostaway. Continue?')) {
            return false;
        }
    });
    
});
