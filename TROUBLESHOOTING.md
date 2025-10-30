# Troubleshooting - Access Token Generation

If you're experiencing issues with access token generation, follow these steps:

## Step 1: Enable WordPress Debug Logging

Add these lines to your `wp-config.php` file (before "That's all, stop editing!"):

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

After enabling, check the debug log at: `/wp-content/debug.log`

## Step 2: Check Error Messages

The plugin now stores error messages. On the settings page, you'll see:
- **Last Error**: The specific error message
- **Last API Response Code**: HTTP status code from Hostaway
- **Last API Response**: Full response body from the API

## Step 3: Common Issues and Solutions

### Issue 1: "cURL error 7: Failed to connect"
**Solution**: Your server cannot reach api.hostaway.com
- Check firewall settings
- Verify server has outbound HTTPS access
- Contact hosting provider

### Issue 2: "cURL error 60: SSL certificate problem"
**Solution**: SSL certificate issue
- Update cURL certificates on server
- Contact hosting provider
- Or temporarily disable SSL verification (not recommended for production)

### Issue 3: Response Code 400 or 401
**Solution**: Invalid credentials
- Double-check Account ID and API Key
- Ensure no extra spaces before/after credentials
- Verify credentials in Hostaway dashboard

### Issue 4: Response Code 403
**Solution**: API access denied
- Check API permissions in Hostaway
- Ensure API key has correct scope
- Contact Hostaway support

### Issue 5: No response at all
**Solution**: Request not reaching Hostaway
- Check server error logs
- Verify API URL is correct
- Test with cURL from command line

## Step 4: Manual Testing

Test the API directly from your server's command line:

```bash
curl -X POST https://api.hostaway.com/v1/accessTokens \
  -H "Content-Type: application/json" \
  -d '{
    "grant_type": "client_credentials",
    "client_id": "YOUR_ACCOUNT_ID",
    "client_secret": "YOUR_API_KEY",
    "scope": "general"
  }'
```

If this works, you should get a response with `access_token`. If not, the issue is with credentials or network.

## Step 5: Check Plugin Logs

The plugin now logs all API calls to WordPress error log. Look for lines starting with:
- `Hostaway API Error:`
- `Hostaway API Response Code:`
- `Hostaway API Response Body:`
- `Hostaway Access Token Generated Successfully`

## Step 6: Verify Settings

1. Go to Settings > Hostaway
2. Enter your Account ID (not email, but the numeric ID)
3. Enter your API Key (from Hostaway settings)
4. Click "Validate & Generate Token"
5. Check the Debug Information section for details

## Still Having Issues?

1. Check `/wp-content/debug.log` for detailed error messages
2. Look at the Debug Information section on the settings page
3. Test the API manually with cURL
4. Contact your hosting provider about outbound HTTPS access
5. Contact Hostaway support to verify your API credentials

## Expected API Response

A successful response should look like:

```json
{
  "token_type": "Bearer",
  "expires_in": 15897600,
  "access_token": "your_long_access_token_string_here"
}
```

If you're getting a different response, check the "Last API Response" field in the Debug Information section.
