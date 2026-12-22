<?php
$dues = \App\Libraries\JoinQuote::money((int) $breakout['dues_cents']);
$donation = \App\Libraries\JoinQuote::money((int) $breakout['donation_cents']);
$repeater = \App\Libraries\JoinQuote::money((int) ($breakout['repeater_cents'] ?? 0));
$carrier = \App\Libraries\JoinQuote::money((int) $breakout['carrier_cents']);
$total = \App\Libraries\JoinQuote::money((int) $breakout['total_cents']);
?>
<div class="modal fade" id="joinReceiptModal" tabindex="-1" aria-labelledby="joinReceiptTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="joinReceiptTitle">Your MDARC payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-3">This payment is saved on your membership.</p>
        <ul class="list-group">
          <li class="list-group-item d-flex justify-content-between">
            <span>Dues</span>
            <span><?= esc($dues) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>The Carrier</span>
            <span><?= esc($carrier) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>MDARC Donation</span>
            <span><?= esc($donation) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Repeater Donation</span>
            <span><?= esc($repeater) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between fw-bold">
            <span>Total</span>
            <span><?= esc($total) ?></span>
          </li>
        </ul>
        <div id="join-email-message" class="alert d-none mt-3 mb-0" role="status"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="sendJoinEmail">Send Email</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var modalEl = document.getElementById('joinReceiptModal');
  if (!modalEl || typeof bootstrap === 'undefined') {
    return;
  }
  new bootstrap.Modal(modalEl).show();

  var button = document.getElementById('sendJoinEmail');
  var message = document.getElementById('join-email-message');
  button.addEventListener('click', async function () {
    button.disabled = true;
    message.className = 'alert d-none mt-3 mb-0';
    try {
      var response = await fetch(<?= json_encode($send_url) ?>, { method: 'POST' });
      var body = await response.json();
      message.textContent = body.message || (body.ok ? 'Welcome email sent.' : 'The welcome email could not be sent.');
      message.classList.add(body.ok ? 'alert-success' : 'alert-danger');
      message.classList.remove('d-none');
      if (!body.ok) {
        button.disabled = false;
      }
    } catch (error) {
      message.textContent = 'The welcome email could not be sent. Try again.';
      message.classList.add('alert-danger');
      message.classList.remove('d-none');
      button.disabled = false;
    }
  });
});
</script>
