<?php
// Google OAuth Configuration
// You need to create a project in Google Cloud Console and get these credentials

// Google OAuth 2.0 Credentials
// Get these from: https://console.cloud.google.com/apis/credentials
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');
define('GOOGLE_REDIRECT_URI', '');

// Scopes - what we want to access from Google
define('GOOGLE_SCOPES', 'email profile');

// Google OAuth URLs
define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GOOGLE_USERINFO_URL', 'https://www.googleapis.com/oauth2/v3/userinfo');

// Google Login Button Text
define('GOOGLE_BUTTON_TEXT', 'Continue with Google');

// Google Login Button Styling
define('GOOGLE_BUTTON_STYLE', 'btn-google');
?>