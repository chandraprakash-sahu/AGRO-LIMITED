<?php
// config.php already calls session_start(); calling it twice just emits a notice.
require_once 'config.php';

// If user is already logged in, send them to their profile instead of the homepage
if (isUserLoggedIn()) {
    header("Location: profile.php");
    exit();
}

// ============================================
// 🔴 UPDATE THESE 3 VALUES ONLY 🔴
// ============================================
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');
define('GOOGLE_REDIRECT_URI', '');
// ============================================

// Check if credentials are configured
if (GOOGLE_CLIENT_ID == 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com') {
    die('<h1>⚠️ Google Login Not Configured</h1><p>Please update GOOGLE_CLIENT_ID in google-auth.php</p>');
}

// This file's ONLY job is to kick off the OAuth flow and send the browser to
// Google. The code Google sends back is handled exclusively by
// google-callback.php, since that is the URL registered as the redirect_uri
// above. Keeping the exchange logic in one place avoids the mismatch that
// used to let google-callback.php be reached without ever validating anything.

// Optionally remember where to send the user after a successful login
if (isset($_GET['redirect']) && $_GET['redirect'] !== '') {
    $_SESSION['post_login_redirect'] = safeLocalRedirect($_GET['redirect'], 'profile.php');
} else {
    unset($_SESSION['post_login_redirect']);
}

// Generate a one-time CSRF/state token and bind it to this browser session.
// Google returns this value unchanged in the callback, and google-callback.php
// refuses to proceed unless it matches what we stored here. Without this,
// anyone could hand a victim a link containing an authorization code for the
// attacker's OWN Google account; the victim's browser would complete the
// exchange and the victim would end up signed in as the attacker with no
// consent ever given by the real account owner (a "login CSRF" attack).
$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_state_time'] = time();

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'email profile',
    'access_type' => 'online',
    'state' => $state,
    // Forces Google to show the account chooser + consent screen every time
    // instead of silently reusing whatever Google session happens to be
    // active in the browser, which matters a lot on shared/public computers.
    'prompt' => 'select_account consent'
]);
header('Location: ' . $authUrl);
exit();
