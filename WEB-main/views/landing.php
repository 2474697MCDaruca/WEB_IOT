<?php
if (!isset($config)) { http_response_code(404); exit; }
if (!defined('APP_VIEW')) define('APP_VIEW',true);
$title='A little room to unwind';$extraCss='assets/css/landing.css?v='.filemtime(__DIR__.'/../assets/css/landing.css');
$signedIn=false;$landingUser=null;
if(isset($_SESSION['user_id'])) {try {$landingUser=Auth::user();$signedIn=true;} catch(Throwable) {}}
$isGuest=$landingUser&&$landingUser['role']==='guest';
$publicFeedback=null;$requestedReviewPage=filter_var($_GET['reviews']??1,FILTER_VALIDATE_INT);$requestedReviewPage=$requestedReviewPage===false?1:max(1,$requestedReviewPage);
try{$publicFeedback=GuestPortal::publicFeedback($requestedReviewPage);}catch(Throwable $error){error_log('Public feedback unavailable: '.$error->getMessage());}
require __DIR__.'/layouts/head.php';
$workspaceUrl=$isGuest?'index.php#reservations':'index.php';
$bookingUrl=$signedIn?$workspaceUrl:'login.php';
$bookingLabel=$signedIn?($isGuest?'Open guest portal':'Open workspace'):'Sign in to reserve';
?>
<body class="landing-page" data-signed-in="<?=$signedIn?'1':'0'?>" data-role="<?=e($landingUser['role']??'')?>">
<a class="visually-hidden-focusable skip-link" href="#mainContent">Skip to content</a>
<header class="landing-header">
  <nav class="navbar navbar-expand-md landing-container" aria-label="Resort navigation">
    <a class="brand landing-brand" href="home.php" aria-label="MNB Beach Resort"><img src="assets/img/mnb-resort-brand.png" alt="MNB Resort - Stay Relax Enjoy" width="2097" height="750"></a>
    <div class="collapse navbar-collapse" id="publicNav">
      <ul class="navbar-nav ms-auto align-items-md-center gap-md-4">
        <li class="nav-item"><a class="nav-link" href="#how-it-works">Plan your stay</a></li>
        <li class="nav-item"><a class="nav-link" href="#resort-gallery">Resort photos</a></li>
        <li class="nav-item"><a class="nav-link" href="#guest-reviews">Guest reviews</a></li>
        <li class="nav-item"><a class="nav-link" href="#questions">Good to know</a></li>
        <?php if($signedIn): ?><li class="nav-item"><button class="quiet-link" type="button" id="landingLogout">Sign out</button></li><?php endif; ?>
        <li class="nav-item"><a class="btn btn-primary" href="<?=e($bookingUrl)?>"><?=e($bookingLabel)?> <i class="bi bi-arrow-right ms-2"></i></a></li>
      </ul>
    </div>
    <div class="landing-header-controls">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Open menu"><i class="bi bi-list"></i></button>
    </div>
  </nav>
</header>
<main id="mainContent">
  <section class="landing-container hero-section">
    <div class="hero-copy">
      <span class="landing-kicker"><span></span> A WELCOME CHANGE OF PACE</span>
      <h1>A little room<br>to <em>unwind.</em></h1>
      <p>Your next seaside pause starts at MNB Beach Resort. Sign in to your guest account to explore rooms and cottages, check dates, and manage your stay.</p>
      <div class="hero-actions"><a class="btn btn-primary" href="<?=e($bookingUrl)?>"><?=e($bookingLabel)?> <i class="bi bi-arrow-right ms-3"></i></a><a href="#how-it-works" class="quiet-link">How to reserve <i class="bi bi-arrow-down-right ms-2"></i></a></div>
      <div class="hero-detail"><i class="bi bi-calendar2-check"></i><span>Choose your dates.<br><strong>We’ll take it from there.</strong></span><span class="hero-divider"></span><i class="bi bi-water"></i><span>Rooms & cottages.<br><strong>A space for your plans.</strong></span></div>
    </div>
    <div class="hero-art">
      <img class="hero-photo" src="assets/img/resort-entrance.jpeg" alt="M&amp;B resort entrance with a bamboo wall, leafy trees and wooden outdoor seating" width="640" height="620" fetchpriority="high">
    </div>
  </section>
  <section class="landing-container resort-gallery-section" id="resort-gallery" aria-labelledby="resortGalleryTitle">
    <div class="section-heading">
      <div><span class="landing-kicker">A CLOSER LOOK</span><h2 id="resortGalleryTitle">A glimpse of the resort.</h2></div>
      <p>Take a look at the waterfront, pool, and open-air spaces waiting for you.</p>
    </div>
    <div class="resort-photo-gallery">
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/waterfront.jpg" alt="View over the water and green hills from the resort waterfront." width="1024" height="768" loading="lazy" decoding="async"><figcaption>Waterfront views</figcaption></figure>
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/bamboo-dining.jpg" alt="Open-air bamboo dining pavilion with a long bamboo table." width="768" height="1024" loading="lazy" decoding="async"><figcaption>Open-air dining</figcaption></figure>
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/poolside-seating.jpg" alt="Wooden wheel-style tables and chairs beside the resort pool." width="768" height="1024" loading="lazy" decoding="async"><figcaption>Poolside seating</figcaption></figure>
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/resort-courtyard.jpg" alt="Walkways, greenery, cottages, and pool across the resort grounds." width="768" height="1024" loading="lazy" decoding="async"><figcaption>Resort grounds</figcaption></figure>
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/pool-cottages.jpg" alt="Swimming pool and cottages surrounded by resort gardens." width="768" height="1024" loading="lazy" decoding="async"><figcaption>Pool and cottages</figcaption></figure>
      <figure class="resort-photo-card"><img src="assets/img/resort-gallery/pool-garden.jpg" alt="Resort swimming pool framed by greenery and forested hills." width="768" height="1024" loading="lazy" decoding="async"><figcaption>Green surroundings</figcaption></figure>
    </div>
  </section>
  <section class="landing-container guest-reviews-section" id="guest-reviews" aria-labelledby="guestReviewsTitle">
    <div class="section-heading"><div><span class="landing-kicker">FROM OUR GUESTS</span><h2 id="guestReviewsTitle">Stories from their stay.</h2></div><p>Ratings and feedback shared by guests after a completed stay.</p></div>
    <?php if($publicFeedback===null): ?>
      <p class="review-empty">Guest reviews are temporarily unavailable. Please check again later.</p>
    <?php elseif(!$publicFeedback['count']): ?>
      <p class="review-empty">No guest reviews yet. Ratings and comments will appear here after guests share their completed-stay feedback.</p>
    <?php else: ?>
      <div class="review-summary"><div class="review-rating-total"><strong><?=e($publicFeedback['average'])?><small> / 5</small></strong><span class="review-stars-summary" aria-label="Average rating <?=e($publicFeedback['average'])?> out of 5"><?=str_repeat('★',(int)round((float)$publicFeedback['average']))?><span><?=str_repeat('☆',5-(int)round((float)$publicFeedback['average']))?></span></span></div><div class="review-count-summary"><span><strong><?=e($publicFeedback['count'])?></strong> guest review<?=$publicFeedback['count']===1?'':'s'?></span><small>Ratings from completed stays</small></div></div>
      <div class="guest-review-grid review-count-<?=count($publicFeedback['rows'])?>">
        <?php foreach($publicFeedback['rows'] as $review): $rating=(int)$review['rating']; ?>
        <article class="guest-review-card">
          <div class="review-stars" aria-label="<?=e($rating)?> out of 5 stars"><span aria-hidden="true"><?=str_repeat('★',$rating).str_repeat('☆',5-$rating)?></span><span class="review-score"><?=e($rating)?> / 5</span></div>
          <?php if(trim($review['review'])!==''): ?><blockquote><?=e($review['review'])?></blockquote><?php endif; ?>
          <footer><span><i class="bi bi-patch-check" aria-hidden="true"></i> Verified guest stay</span><time datetime="<?=e($review['reviewed_on'])?>"><?=e(date('M j, Y',strtotime($review['reviewed_on'])))?></time></footer>
        </article>
        <?php endforeach; ?>
      </div>
      <?php if($publicFeedback['pages']>1): ?><nav class="review-pagination" aria-label="Guest review pages"><span>Showing <?=e($publicFeedback['first'])?>–<?=e($publicFeedback['last'])?> of <?=e($publicFeedback['count'])?></span><div><?php if($publicFeedback['page']>1): ?><a class="review-page-link" href="home.php?reviews=<?=$publicFeedback['page']-1?>#guest-reviews" rel="prev"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Newer</span></a><?php endif; ?><span class="review-page-number">Page <?=e($publicFeedback['page'])?> of <?=e($publicFeedback['pages'])?></span><?php if($publicFeedback['page']<$publicFeedback['pages']): ?><a class="review-page-link" href="home.php?reviews=<?=$publicFeedback['page']+1?>#guest-reviews" rel="next"><span>Older</span><i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?></div></nav><?php endif; ?>
      <p class="review-caption">Guest comments are shared without names or booking details.</p>
    <?php endif; ?>
  </section>
  <section class="planning-section" id="how-it-works">
    <div class="landing-container planning-layout"><div class="planning-intro"><span class="landing-kicker">A SIMPLE WAY TO GET AWAY</span><h2>From “let’s go”<br>to looking forward<br>to it.</h2><p>Keep your plans in one place, from your first request to your reservation updates.</p><a href="<?=e($signedIn?$workspaceUrl:'login.php?mode=register')?>" class="quiet-link"><?=$signedIn?'Open my workspace':'Create your guest account'?> <i class="bi bi-arrow-up-right ms-2"></i></a></div><div class="planning-steps">
      <article><span>01</span><div><h3>Open your guest account</h3><p>Create an account or sign in to access reservations in your guest workspace.</p></div><i class="bi bi-door-open"></i></article>
      <article><span>02</span><div><h3>Send a reservation request</h3><p>In your workspace, choose dates, check available rooms and cottages, and submit your reservation request.</p></div><i class="bi bi-calendar2-heart"></i></article>
      <article><span>03</span><div><h3>Keep an eye on your updates</h3><p>Reception reviews your request. Your account shows confirmation, payment records, and any updates.</p></div><i class="bi bi-check2-circle"></i></article>
    </div></div>
  </section>
  <section class="landing-container questions-section" id="questions"><div class="section-heading"><div><span class="landing-kicker">BEFORE YOU PACK</span><h2>A few things to know.</h2></div><p>A little clarity for a more relaxed start.</p></div>
    <div class="accordion" id="guestQuestions">
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#answerConfirmation" aria-expanded="true" aria-controls="answerConfirmation">Is my reservation confirmed right away?</button></h3><div id="answerConfirmation" class="accordion-collapse collapse show" data-bs-parent="#guestQuestions"><div class="accordion-body">Your request starts as pending and holds the selected space while reception reviews it. Check your account for confirmation before making final travel arrangements.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#answerPayments" aria-expanded="false" aria-controls="answerPayments">How do payments work?</button></h3><div id="answerPayments" class="accordion-collapse collapse" data-bs-parent="#guestQuestions"><div class="accordion-body">Choose Cash, GCash or Maya and pay the 50% reservation fee or the full balance. Your account shows payment records and the amount still due. Online checkout is currently a demo only: it does not transfer real money or charge a wallet. Please confirm real payment arrangements with the resort.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#answerChanges" aria-expanded="false" aria-controls="answerChanges">What happens if I cancel or rebook?</button></h3><div id="answerChanges" class="accordion-collapse collapse" data-bs-parent="#guestQuestions"><div class="accordion-body">You can edit a pending request or cancel a pending or confirmed reservation in My reservations. If you cancel, half of the payments recorded at cancellation is refundable and half is retained. Reception reviews the booking and sends any refund manually; refunds are not automatic. To change dates on a confirmed booking, send a reschedule request and wait for the resort's quote and approval. Your current dates stay in place until you accept; recorded payments are credited to the revised total, and any additional amount due must be paid.</div></div></div>
      <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#answerUnits" aria-expanded="false" aria-controls="answerUnits">Can I book more than one room or cottage?</button></h3><div id="answerUnits" class="accordion-collapse collapse" data-bs-parent="#guestQuestions"><div class="accordion-body">Each reservation covers one room or cottage. For several spaces, submit a separate request for each. The current booking system uses nightly stays; discuss day-use arrangements with reception.</div></div></div>
    </div>
  </section>
  <section class="landing-container closing-section"><div><span class="landing-kicker">YOUR NEXT CHAPTER, BY THE COAST</span><h2>Something to look forward to.</h2><p>Sign in to plan and manage your stay.</p></div><a class="btn btn-primary" href="<?=e($bookingUrl)?>"><?=e($bookingLabel)?> <i class="bi bi-arrow-up-right ms-3"></i></a><i class="bi bi-water closing-water" aria-hidden="true"></i></section>
</main>
<footer class="landing-footer landing-container"><a class="brand landing-brand" href="home.php" aria-label="MNB Beach Resort"><img src="assets/img/mnb-resort-brand.png" alt="MNB Resort - Stay Relax Enjoy" width="2097" height="750"></a><span>Thoughtfully connected. From request to arrival.</span><a href="login.php">Guest & staff sign in <i class="bi bi-arrow-up-right ms-1"></i></a></footer>
<div id="landingError" class="landing-container alert alert-danger d-none" role="alert"></div>
<script src="assets/vendor/bootstrap.bundle.min.js"></script><script src="assets/js/common.js"></script><script src="assets/js/landing.js?v=<?=filemtime(__DIR__.'/../assets/js/landing.js')?>"></script>
</body></html>
