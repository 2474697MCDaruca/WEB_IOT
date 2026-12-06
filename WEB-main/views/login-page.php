<?php if (!defined('APP_VIEW')) { http_response_code(404); exit; } ?>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-story">
        <a class="brand auth-brand" href="home.php" aria-label="MNB Beach Resort"><img src="assets/img/mnb-resort-brand.png" alt="MNB Resort - Stay Relax Enjoy" width="2097" height="750"></a>
        <div class="story-content">
            <span class="eyebrow light">A LITTLE CLOSER TO PARADISE</span>
            <h1>Great stays.<br> Thoughtfully<br> managed.</h1>
            <p>From your first reservation to the last sunset.<br>One connected experience for guests and our team.</p>
            <div class="coastal-art" aria-hidden="true"><div class="sun"></div><div class="island"></div><div class="wave wave-one"></div><div class="wave wave-two"></div><div class="wave wave-three"></div></div>
        </div>
        <div class="story-bottom"><span><i class="bi bi-geo-alt" aria-hidden="true"></i> MNB Beach Resort</span><span><i class="bi bi-calendar-event" aria-hidden="true"></i> Reservations & resort operations</span></div>
    </section>
    <section class="auth-form-panel">
        <div class="auth-form-wrap">
            <button type="button" class="theme-toggle auth-theme-toggle" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false" title="Switch to dark mode"><i class="bi bi-moon-stars" data-theme-icon aria-hidden="true"></i></button>
            <span class="eyebrow">WELCOME TO RESORT360</span>
            <img class="auth-palm" src="assets/img/palm-coast-icon.svg" width="78" height="52" alt="">
            <h2 id="authTitle">Make yourself at home.</h2>
            <p class="text-muted" id="authSubtitle">Sign in to manage your stay or your workday.</p>
            <div class="auth-tabs" role="group" aria-label="Account actions">
                <button class="active" type="button" data-auth="login">Sign in</button>
                <button type="button" data-auth="register">Create account</button>
            </div>
            <div id="authError" class="alert alert-danger d-none" role="alert"></div>
            <form id="authForm">
                <div id="authFields"></div>
                <button class="btn btn-primary w-100 py-3 mt-2" type="submit" id="authSubmit">Sign in <i class="bi bi-arrow-right ms-2"></i></button>
            </form>
            <div class="auth-secondary">
                <button type="button" class="auth-link" id="forgotPasswordLink" data-auth="forgot">Forgot password?</button>
                <button type="button" class="auth-link" id="resendCodeLink" data-auth="forgot" hidden>Send another code</button>
                <button type="button" class="auth-link" id="backToLoginLink" data-auth="login" hidden>Back to sign in</button>
            </div>
            <p class="auth-note"><i class="bi bi-shield-check" aria-hidden="true"></i><span id="authNote">Secure access for guests and authorized resort staff.</span></p>
        </div>
    </section>
</main>
<?php require __DIR__.'/layouts/footer.php'; ?>
