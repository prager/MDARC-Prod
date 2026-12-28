<section id="learn" class="p-5">
  <div class="container">
    <div class="row mt-3">
      <div class="col-lg-8 offset-lg-2">
        <h5>Pay MDARC membership</h5>
        <p class="mb-1"><?= esc($member_name) ?> · <?= esc($email) ?></p>
        <p class="text-muted">Membership is saved. It becomes active for <?= (int) $for_year ?> after this payment succeeds.</p>
      </div>
    </div>
    <div class="row">
      <div class="col-lg-8 offset-lg-2">
        <ul class="list-group mb-3">
          <?php foreach ($items as $item): ?>
            <li class="list-group-item d-flex justify-content-between">
              <span><?= esc($item['label']) ?></span>
              <span>$<?= number_format(((int) $item['amount_cents']) / 100, 2) ?></span>
            </li>
          <?php endforeach; ?>
          <li class="list-group-item d-flex justify-content-between fw-bold">
            <span>Total</span>
            <span>$<?= number_format(((int) $total_cents) / 100, 2) ?></span>
          </li>
        </ul>
        <?php if ($stripe_ready): ?>
          <form id="join-payment-form">
            <div id="payment-element" class="mb-3"></div>
            <div id="payment-message" class="alert alert-danger d-none" role="alert"></div>
            <button id="pay-button" class="btn btn-primary" type="submit">Pay $<?= number_format(((int) $total_cents) / 100, 2) ?></button>
          </form>
          <script src="https://js.stripe.com/v3/"></script>
          <script>
            const stripe = Stripe(<?= json_encode($publishable_key) ?>);
            const elements = stripe.elements({ clientSecret: <?= json_encode($client_secret) ?> });
            elements.create('payment', {
              wallets: { link: 'never', applePay: 'never', googlePay: 'never' }
            }).mount('#payment-element');
            const message = document.getElementById('payment-message');
            const button = document.getElementById('pay-button');
            document.getElementById('join-payment-form').addEventListener('submit', async (event) => {
              event.preventDefault();
              button.disabled = true;
              message.classList.add('d-none');
              const result = await stripe.confirmPayment({
                elements,
                redirect: 'if_required',
                confirmParams: { return_url: <?= json_encode($return_url) ?> }
              });
              if (result.error) {
                message.textContent = result.error.message || 'Payment could not be completed.';
                message.classList.remove('d-none');
                button.disabled = false;
                return;
              }
              const intent = result.paymentIntent;
              if (!intent || intent.status !== 'succeeded') {
                window.location = <?= json_encode($return_url) ?>;
                return;
              }
              const response = await fetch(<?= json_encode($confirm_url) ?>, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payment_intent: intent.id })
              });
              const body = await response.json();
              if (body.ok && body.redirect) {
                window.location = body.redirect;
                return;
              }
              message.textContent = body.message || 'Payment was received, but the membership record could not be updated. Contact the membership chair and include your email.';
              message.classList.remove('d-none');
              button.disabled = false;
            });
          </script>
        <?php else: ?>
          <div class="alert alert-warning">
            The membership record was saved, but card payment is unavailable until <code>mdarc_test_key</code> and <code>mdarc_test_secret</code> are set.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
