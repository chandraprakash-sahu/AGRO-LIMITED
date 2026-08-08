<?php
// config.php already calls session_start(); calling it twice just emits a notice.
require_once 'config.php';

define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');
define('GOOGLE_REDIRECT_URI', '');

function google_login_failed($message) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Google Login Failed</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>
    <body style="background: #f8f9fa; display: flex; align-items: center; justify-content: center; min-height: 100vh;">
        <div class="card" style="max-width: 400px; padding: 30px; text-align: center; border-radius: 15px;">
            <i class="fas fa-times-circle" style="font-size: 3rem; color: #dc3545; margin-bottom: 15px;"></i>
            <h3>Login Failed</h3>
            <p class="text-muted"><?php echo htmlspecialchars($message); ?></p>
            <a href="login.php" class="btn btn-success">Try Again</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// User (or Google) cancelled
if (isset($_GET['error'])) {
    google_login_failed('Google login was cancelled or failed.');
}

if (!isset($_GET['code'])) {
    // Nothing to process here; someone hit this URL directly
    header("Location: login.php");
    exit();
}

// --- CSRF / login-injection protection -------------------------------------------------
// The "state" value must be the exact one we generated in google-auth.php for THIS
// browser session, and must not be stale. This is what stops an attacker from sending
// someone a crafted link containing a code for the attacker's own account: without a
// matching, freshly-issued state tied to the victim's own session, the exchange below
// is refused and nobody gets logged in.
$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? null;
$stateTime = $_SESSION['google_oauth_state_time'] ?? 0;
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_time']);

if (!$expectedState || !$state || !hash_equals($expectedState, $state)) {
    google_login_failed('This login link is invalid or expired. Please start the Google login again.');
}
if ((time() - $stateTime) > 600) {
    google_login_failed('This login attempt took too long and expired. Please try again.');
}

// --- Exchange the authorization code for an access token ---
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'code' => $_GET['code'],
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$response = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false) {
    google_login_failed('Could not reach Google. ' . $curlError);
}

$tokenData = json_decode($response, true);

if (empty($tokenData['access_token'])) {
    google_login_failed('Could not authenticate with Google. Please try again.');
}

// --- Fetch the profile that belongs to this access token ---
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tokenData['access_token']]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$userResponse = curl_exec($ch);
curl_close($ch);

$userData = json_decode($userResponse, true);

if (empty($userData['id']) || empty($userData['email']) || empty($userData['verified_email'])) {
    google_login_failed('Could not verify your Google account. Please try again.');
}

// --- Log the user in directly. Google has already verified this person's
// identity (that's what the OAuth exchange above just confirmed), so there's
// no need for a second, home-grown verification step here. ---
$stmt = $pdo->prepare("SELECT * FROM users_tbl WHERE email = ?");
$stmt->execute([$userData['email']]);
$user = $stmt->fetch();

if (!$user) {
    // First time this Google account has signed in: create an account for them.
    // phone/password have no database default and are NOT NULL, so we still need
    // to supply something: an empty phone (the user can add one from their
    // profile later) and a random, unusable password hash since this account
    // only ever logs in through Google.
    $random_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users_tbl (name, email, phone, password, google_id, google_avatar, provider, status) VALUES (?, ?, '', ?, ?, ?, 'google', 'active')");
    $stmt->execute([
        $userData['name'],
        $userData['email'],
        $random_password,
        $userData['id'],
        $userData['picture'] ?? ''
    ]);
    $user_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM users_tbl WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} else {
    // Returning user: keep their Google profile info fresh
    $stmt = $pdo->prepare("UPDATE users_tbl SET google_id = ?, google_avatar = ? WHERE id = ?");
    $stmt->execute([$userData['id'], $userData['picture'] ?? '', $user['id']]);
}

// Regenerate the session ID now that we're actually logging someone in, so a
// session that existed before authentication can't be reused (session fixation).
session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_phone'] = $user['phone'] ?? '';
$_SESSION['user_avatar'] = $user['google_avatar'] ?? '';

// Where to send the user next: back to whatever page sent them to login,
// otherwise their profile - never a hard-coded index.php.
$next = $_SESSION['post_login_redirect'] ?? 'profile.php';
unset($_SESSION['google_user_data'], $_SESSION['google_user_verified_at'], $_SESSION['post_login_redirect']);

header("Location: " . $next);
exit();
