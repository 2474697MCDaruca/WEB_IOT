<?php
if(!isset($r,$paid)){http_response_code(404);exit;}
if(!$paid){http_response_code(409);echo 'A payment receipt is available only after payment is received.';return;}
$options=CashPayments::options();$provider=$r['payment_provider']?:'cash';$option=$options[$provider]??null;
$method=$provider==='cash'?'Cash':($option['label']??'E-payment');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($r['reference'])?> - MNB Beach Resort</title><link rel="stylesheet" href="assets/css/cash-slip.css?v=<?=filemtime(__DIR__.'/../assets/css/cash-slip.css')?>"></head><body>
<nav class="print-controls"><button id="printSlip" type="button">Print / Save as PDF</button></nav>
<main><?php if(!empty($r['is_demo'])): ?><p class="invalid"><strong>DEMO RECEIPT - NO REAL MONEY RECEIVED</strong><br>This confirms a simulated payment only.</p><?php endif; ?><header><div><strong>MNB BEACH RESORT</strong><p>Reservation payment</p></div><span class="status"><?=e(strtoupper($r['status']))?></span></header>
<h1><?=$paid?'Payment receipt':'Payment slip'?></h1><p class="reference"><?=e($r['reference'])?></p>
<?php if($r['status']==='pending'): ?><p><?=$provider==='cash'?'Present this slip at reception and pay in cash.':'Scan the resort QR below, verify the recipient, enter the exact amount due, then upload the successful payment receipt in the guest portal for verification.'?> This slip is a request for payment, not proof of payment.</p>
<?php elseif($paid): ?><p>Payment verified and recorded for the booking below. Do not pay this receipt again.</p>
<?php else: ?><p class="invalid">This document is <?=e($r['status'])?> and is not valid for payment or proof of payment.</p><?php endif; ?>
<div class="amount"><span><?=$paid?'Amount paid for this receipt':($r['status']==='pending'?'Amount due':'Slip amount')?></span><strong>PHP <?=e(number_format((float)$r['amount'],2))?></strong></div>
<dl><?php foreach(['Booking'=>$r['booking'],'Guest'=>$r['guest'],'Room / cottage'=>$r['facility_name'],'Arrival'=>$r['arrival'],'Departure'=>$r['departure'],'Payment method'=>$method,'Payment plan'=>$r['payment_plan']==='half'?'50% reservation fee':($r['payment_plan']==='custom'?'Requested amount':'Full payment / remaining balance'),'Booking total'=>'PHP '.number_format((float)$r['booking_total'],2),'Total paid toward booking'=>'PHP '.number_format((float)$r['paid'],2),'Current outstanding balance'=>'PHP '.number_format((float)$r['balance'],2),'Generated at'=>$r['created_at']] as $label=>$value): ?><div><dt><?=e($label)?></dt><dd><?=e($value)?></dd></div><?php endforeach; ?>
<?php if($r['transaction_reference']): ?><div><dt>Transaction reference</dt><dd><?=e($r['transaction_reference'])?></dd></div><?php endif; ?>
<?php if($r['received_at']): ?><div><dt>Recorded payment</dt><dd>#<?=e($r['payment_id'])?></dd></div><div><dt>Received by</dt><dd><?=e($r['received_by'])?></dd></div><div><dt>Received at</dt><dd><?=e($r['received_at'])?></dd></div><?php endif; ?></dl>
<?php if($r['status']==='pending'&&$provider!=='cash'): ?><section class="print-qr"><h2><?=e($method)?> payment QR</h2><?php if($option&&$option['available']): ?><p><strong>GCash number:</strong> <?=e($option['account_name'])?></p><p><strong>Account name:</strong> <?=e($option['account_holder']??'Erjenette Masangkay Buen')?></p><img src="<?=e($option['qr_path'])?>" alt="<?=e($method)?> payment QR" width="280" height="280"><?php else: ?><p>The resort has not added this payment QR yet. Contact reception before sending money.</p><?php endif; ?></section><?php endif; ?>
<h2>Cancellation policy</h2><p><?=e(CashPayments::POLICY)?></p>
<?php if($r['notes']): ?><h2>Message</h2><p class="note"><?=e($r['notes'])?></p><?php endif; ?>
<?php if($r['cancelled_reason']||$r['void_reason']): ?><p class="invalid"><?=e($r['cancelled_reason']?:$r['void_reason'])?></p><?php endif; ?>
<footer>All times are Asia/Manila. Status as of <?=e(date('Y-m-d H:i:s'))?>. Check your guest account for the latest status.</footer></main><script src="assets/js/cash-slip.js"></script></body></html>
