<?php

/* updated 2 */

namespace App\Controllers;

use App\Libraries\JoinQuote;
use App\Libraries\MailService;
use App\Models\Join_model;
use CodeIgniter\HTTP\RedirectResponse;

class Home extends BaseController
{
    public function index(): string
    {
        return view('welcome_message');
    }

    public function default(): RedirectResponse {
        // load public header first
		echo view('template/header');

        // if not logged in load main public page
            if(!($this->login_mod->is_logged()))  {
                return redirect()->to('public');
            }
            else {
                // $data['msg'] = 'Feature Not Ready Yet';

                // $data['title'] = 'Not Ready';
                // echo view('status/status_view.php', $data);  
                // if logged in then redirect to a proper page according to user level (every level has its own controller)
			    return redirect()->route($this->login_mod->get_cur_user()['controller']);
            }
    }

    public function mainpg(): void {
        echo view('template/header');
        echo view('public/main_view', array('msg' => '', 'map_key' => getenv('GOOGLE_MAP_API_KEY')));
        echo view('template/footer');
    }

    public function new_member(): void {
        if (\App\Libraries\BrowserMode::current() !== 'development') {
            header('Location: ' . base_url('public'));
            exit;
        }

        echo view('template/header_light');

        $savedForm = session()->get('join_form');
        $data = [
            'states' => $this->data_mod->get_states_array(),
            'lic' => $this->data_mod->get_lic(),
            'mem_types' => $this->master_mod->get_member_types(),
            'form' => ($this->request->getGet('restore') === '1' && is_array($savedForm)) ? $savedForm : [],
        ];

        echo view('public/add_mem_view', $data);
        echo view('template/footer');
    }

    public function process_pub_mem(): RedirectResponse|string
    {
        if (! $this->joinAllowed()) {
            return redirect()->to(base_url('public'));
        }

        $month = (int) date('n');
        $year = (int) date('Y');
        $post = $this->request->getPost() ?? [];
        $application = JoinQuote::application($post, array_values($this->data_mod->get_lic()), $month, $year);

        if (! $application['ok']) {
            echo view('template/header_light');
            echo view('public/add_mem_view', [
                'states' => $this->data_mod->get_states_array(),
                'lic' => $this->data_mod->get_lic(),
                'mem_types' => $this->master_mod->get_member_types(),
                'form' => $post,
                'msg' => implode('<br>', array_map('esc', $application['errors'])),
            ]);
            echo view('template/footer');

            return '';
        }

        $saved = model(Join_model::class)->savePending($application['member']);
        if (! $saved['ok']) {
            echo view('template/header_light');
            echo view('status/status_view', [
                'title' => 'Membership not saved',
                'msg' => esc($saved['error']),
            ]);
            echo view('template/footer');

            return '';
        }

        $session = session();
        $session->set([
            'join_member_id' => $saved['id'],
            'join_member_name' => $application['member']['fname'] . ' ' . $application['member']['lname'],
            'join_email' => $application['member']['email'],
            'join_quote' => $application['quote'],
            'join_payment_intent' => null,
            'join_client_secret' => null,
            'join_family_names' => [],
            'join_form' => $this->registrationForm($post),
        ]);

        if (($post['add_fam'] ?? '') === 'add_fam') {
            return redirect()->to(site_url('join-family'));
        }

        return redirect()->to(site_url('join-pay'));
    }

    public function join_family(): void
    {
        if (! $this->joinAllowed()) {
            header('Location: ' . base_url('public'));
            exit;
        }

        if ((int) session()->get('join_member_id') < 1) {
            header('Location: ' . site_url('add-mem/new-member'));
            exit;
        }

        $this->showFamilyForm();
    }

    public function process_pub_fam(): RedirectResponse|string
    {
        if (! $this->joinAllowed()) {
            return redirect()->to(base_url('public'));
        }

        $parentId = (int) session()->get('join_member_id');
        if ($parentId < 1) {
            return redirect()->to(site_url('add-mem/new-member'));
        }

        $post = $this->request->getPost() ?? [];
        $family = JoinQuote::family($post, array_values($this->data_mod->get_lic()));
        if (! $family['ok']) {
            $this->showFamilyForm($post, implode('<br>', array_map('esc', $family['errors'])));

            return '';
        }

        $saved = model(Join_model::class)->saveFamily($parentId, $family['member']);
        if (! $saved['ok']) {
            $this->showFamilyForm($post, esc($saved['error']));

            return '';
        }

        $names = session()->get('join_family_names');
        $names = is_array($names) ? $names : [];
        $names[] = $family['member']['fname'] . ' ' . $family['member']['lname'];
        session()->set('join_family_names', $names);

        if ($family['add_another']) {
            return redirect()->to(site_url('join-family'));
        }

        return redirect()->to(site_url('join-pay'));
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function registrationForm(array $post): array
    {
        $keys = [
            'fname', 'lname', 'callsign', 'sel_lic', 'mem_types', 'w_phone', 'h_phone', 'email',
            'arrl', 'mem_card', 'address', 'city', 'state', 'zip', 'carrier', 'howHeard',
            'txtOtherReason', 'mdarc_donation', 'donamnt', 'repamnt', 'repeater', 'add_fam',
        ];
        $form = [];
        foreach ($keys as $key) {
            if (! isset($post[$key]) || is_array($post[$key])) {
                continue;
            }
            $form[$key] = (string) $post[$key];
        }

        return $form;
    }

    /**
     * @param array<string, mixed> $form
     */
    private function showFamilyForm(array $form = [], string $msg = ''): void
    {
        $names = session()->get('join_family_names');
        echo view('template/header_light');
        echo view('public/add_fam_view', [
            'lic' => $this->data_mod->get_lic(),
            'form' => $form,
            'msg' => $msg,
            'added' => is_array($names) ? $names : [],
            'primary_name' => (string) session()->get('join_member_name'),
        ]);
        echo view('template/footer');
    }

    public function join_pay(): void
    {
        if (! $this->joinAllowed()) {
            header('Location: ' . base_url('public'));
            exit;
        }

        $session = session();
        $quote = $session->get('join_quote');
        $memberId = (int) $session->get('join_member_id');
        if (! is_array($quote) || $memberId < 1) {
            echo view('template/header_light');
            echo view('status/status_view', [
                'title' => 'Start your application',
                'msg' => 'Submit the Join MDARC form before paying.',
            ]);
            echo view('template/footer');

            return;
        }

        $keys = $this->developmentStripeKeys();
        $secret = $keys['secret'];
        $publishable = $keys['publishable'];
        $clientSecret = (string) $session->get('join_client_secret');
        $stripeReady = $secret !== '' && $publishable !== '';
        $stripeError = '';

        if ($stripeReady && $clientSecret !== '') {
            $clientSecret = $this->cardOnlyClientSecret($session, $secret, $clientSecret);
        }

        if ($stripeReady && $clientSecret === '') {
            try {
                require_once APPPATH . 'ThirdParty/stripe-php/init.php';
                $intent = \Stripe\PaymentIntent::create([
                    'amount' => (int) $quote['total_cents'],
                    'currency' => 'usd',
                    'payment_method_types' => ['card'],
                    'receipt_email' => (string) $session->get('join_email'),
                    'description' => 'MDARC new membership #' . $memberId,
                    'metadata' => [
                        'member_id' => (string) $memberId,
                        'for_year' => (string) $quote['for_year'],
                        'purpose' => 'join',
                    ],
                ], ['api_key' => $secret]);
                $clientSecret = (string) $intent->client_secret;
                $session->set('join_payment_intent', (string) $intent->id);
                $session->set('join_client_secret', $clientSecret);
            } catch (\Throwable $e) {
                $stripeReady = false;
                $stripeError = 'Stripe could not start the payment. The membership record is saved; try again or contact the membership chair.';
                log_message('error', 'Join payment intent failed: {message}', ['message' => $e->getMessage()]);
            }
        }

        echo view('template/header_light');
        if ($stripeError !== '') {
            echo '<div class="container pt-4"><div class="alert alert-danger">' . esc($stripeError) . '</div></div>';
        }
        echo view('public/join_pay_view', [
            'member_name' => (string) $session->get('join_member_name'),
            'email' => (string) $session->get('join_email'),
            'for_year' => (int) $quote['for_year'],
            'items' => $quote['items'],
            'total_cents' => (int) $quote['total_cents'],
            'stripe_ready' => $stripeReady && $clientSecret !== '',
            'publishable_key' => $publishable,
            'client_secret' => $clientSecret,
            'return_url' => site_url('join-complete'),
            'confirm_url' => site_url('join-payment/confirm'),
        ]);
        echo view('template/footer');
    }

    public function confirm_join_payment()
    {
        if (! $this->joinAllowed()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Join is not available.']);
        }

        $payload = $this->request->getJSON(true);
        $paymentIntentId = is_array($payload) ? (string) ($payload['payment_intent'] ?? '') : '';
        $result = $this->finalizeJoinPayment($paymentIntentId);
        if ($result['ok']) {
            return $this->response->setJSON(['ok' => true, 'redirect' => site_url('join-complete')]);
        }

        return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => $result['message']]);
    }

    public function join_complete(): void
    {
        if (! $this->joinAllowed()) {
            header('Location: ' . base_url('public'));
            exit;
        }

        $paymentIntentId = (string) $this->request->getGet('payment_intent');
        if ($paymentIntentId !== '' && $this->request->getGet('redirect_status') === 'succeeded') {
            $this->finalizeJoinPayment($paymentIntentId);
        }

        $session = session();
        $paid = $session->get('join_paid') === true;
        $quote = $session->get('join_quote');
        $breakout = ($paid && is_array($quote))
            ? JoinQuote::paymentBreakout(is_array($quote['items'] ?? null) ? $quote['items'] : [])
            : null;
        echo view('template/header_light');
        echo view('status/status_view', [
            'title' => $paid ? 'Welcome to MDARC' : 'Payment not completed',
            'msg' => $paid
                ? 'Your membership is saved and the payment was recorded. A receipt will come from Stripe.'
                : 'The payment was not recorded. You can return to the payment page from your browser, or contact the membership chair.',
        ]);
        if (is_array($breakout)) {
            echo view('public/join_receipt_modal', [
                'breakout' => $breakout,
                'send_url' => site_url('join-welcome-email'),
            ]);
        }
        echo view('template/footer');
    }

    public function send_join_welcome()
    {
        if (! $this->joinAllowed()) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Join is not available.']);
        }

        $session = session();
        $email = (string) $session->get('join_email');
        $quote = $session->get('join_quote');
        if ($session->get('join_paid') !== true || ! is_array($quote) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok' => false,
                'message' => 'The welcome email is available after the membership payment is saved.',
            ]);
        }

        $breakout = JoinQuote::paymentBreakout(is_array($quote['items'] ?? null) ? $quote['items'] : []);
        $result = (new MailService())->sendMail(
            $email,
            'Welcome to MDARC',
            JoinQuote::welcomeHtml((string) $session->get('join_member_name'), $breakout)
        );
        if (! ($result['success'] ?? false)) {
            log_message('error', 'Join welcome email failed: {message}', ['message' => (string) ($result['message'] ?? '')]);

            return $this->response->setStatusCode(502)->setJSON([
                'ok' => false,
                'message' => 'The welcome email could not be sent. Try again, or contact the membership chair.',
            ]);
        }

        return $this->response->setJSON(['ok' => true, 'message' => 'Welcome email sent to ' . $email]);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function finalizeJoinPayment(string $paymentIntentId): array
    {
        $session = session();
        $expectedId = (string) $session->get('join_payment_intent');
        $quote = $session->get('join_quote');
        $memberId = (int) $session->get('join_member_id');
        if ($paymentIntentId === '' || $paymentIntentId !== $expectedId || ! is_array($quote) || $memberId < 1) {
            return ['ok' => false, 'message' => 'This payment does not match the membership application in this browser.'];
        }
        if ($session->get('join_paid') === true) {
            return ['ok' => true, 'message' => ''];
        }

        try {
            require_once APPPATH . 'ThirdParty/stripe-php/init.php';
            $intent = \Stripe\PaymentIntent::retrieve([
                'id' => $paymentIntentId,
                'expand' => ['latest_charge.balance_transaction'],
            ], ['api_key' => $this->developmentStripeKeys()['secret']]);
        } catch (\Throwable $e) {
            log_message('error', 'Join payment verify failed: {message}', ['message' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'Stripe could not be reached to verify the payment.'];
        }

        $metadataMember = (string) ($intent->metadata->member_id ?? '');
        $paidCents = (int) $intent->amount_received;
        if ($intent->status !== 'succeeded' || $metadataMember !== (string) $memberId || $paidCents !== (int) $quote['total_cents']) {
            return ['ok' => false, 'message' => 'Stripe has not confirmed this payment for the quoted membership amount.'];
        }

        $fee = 0.0;
        $balance = $intent->latest_charge->balance_transaction ?? null;
        if (is_object($balance) && isset($balance->fee)) {
            $fee = ((int) $balance->fee) / 100;
        }

        $recorded = model(Join_model::class)->recordPayment(
            $memberId,
            $paymentIntentId,
            $quote['items'],
            (int) $quote['for_year'],
            $fee
        );
        if (! $recorded) {
            return ['ok' => false, 'message' => 'Payment succeeded, but it could not be written to the membership ledger.'];
        }

        $session->set('join_paid', true);

        return ['ok' => true, 'message' => ''];
    }

    private function joinAllowed(): bool
    {
        return \App\Libraries\BrowserMode::current() === 'development';
    }

    /**
     * Drop a stored intent that could offer a saved payment method.
     */
    private function cardOnlyClientSecret($session, string $secret, string $clientSecret): string
    {
        $intentId = (string) $session->get('join_payment_intent');
        if ($intentId === '') {
            return '';
        }

        try {
            require_once APPPATH . 'ThirdParty/stripe-php/init.php';
            $intent = \Stripe\PaymentIntent::retrieve($intentId, ['api_key' => $secret]);
        } catch (\Throwable $e) {
            log_message('error', 'Join payment intent check failed: {message}', ['message' => $e->getMessage()]);

            return '';
        }

        $types = [];
        foreach ($intent->payment_method_types ?? [] as $type) {
            $types[] = (string) $type;
        }
        if ($types === ['card'] && empty($intent->setup_future_usage) && empty($intent->customer)) {
            return $clientSecret;
        }

        $session->set('join_payment_intent', null);
        $session->set('join_client_secret', null);

        return '';
    }

    /**
     * Test-mode Stripe keys for the development database. Values stay in .env.
     *
     * @return array{secret: string, publishable: string}
     */
    private function developmentStripeKeys(): array
    {
        return [
            'secret' => trim((string) env('mdarc_test_secret')),
            'publishable' => trim((string) env('mdarc_test_key')),
        ];
    }

    public function faqs() {
        echo view('template/header_light');
        $data = $this->staff_mod->get_faqs();
        echo view('public/faqs_view', $data);
        echo view('template/footer');
      }

  public function terms() {
	echo view('public/terms');
  }

    public function register() {
        echo view('template/header_light');
    $email = $this->request->getPost('email') ?? 'none';
    if(!$this->user_mod->check_email($email)){
        $new_usr = $this->mem_mod->get_member_by_email(strtolower($email));
        if($new_usr['flag']) {
            $data = array();
            helper(['form', 'url']);
            $data['fname'] = '';
            $data['lname'] = '';
            $data['email'] = $new_usr['email'];
            $data['callsign'] = $new_usr['callsign'];
            $data['phone'] = '';
            $data['street']= '';
            $data['city'] = '';
            $data['state_cd'] = '';
            $data['zip_cd'] = '';
            $data['msg'] = '';
            $data['twitter'] = '';
            $data['facebook'] = '';
            $data['linkedin'] = '';
            $data['googleplus'] = '';
            $data['user_types'] = $this->user_mod->get_user_types();
            $data['states'] = $this->data_mod->get_states_array();
            echo view('public/register_view', $data);
        }
        else {
            $data['title'] = 'Not MDARC Member!';
        if($new_usr['empty']) {
            $data['msg'] = 'Please, enter your MDARC email.<br><br>';
        }
        else {
                $data['msg'] = '<p class="text-danger">You need to be MDARC member.</p> Your email is not listed in the MDARC database. Please, enter your MDARC email to register as a new user.<br><br>';
        }
            echo view('status/status_view', $data);
        }
    }
    else {
        $data['title'] = "Already a User!";
        $data['msg'] = "You already are registered as a user on this system.";
        echo view('status/status_view', $data);
    }
        
        echo view('template/footer');
    }

    /**
* The first step of user registration when the user sends the initial data. The second step will include setting the username and password
* via the confirm_reg() below
*/
	public function send_reg() {
		helper(['form', 'url']);
		$param = array();
		$param['fname'] = $this->request->getPost('fname');
		$param['lname'] = $this->request->getPost('lname');
		$param['email'] = $this->request->getPost('email');
		$param['street'] = $this->request->getPost('street');
		$param['city'] = $this->request->getPost('city');
		$param['state_cd'] = $this->request->getPost('state_cd');
		$param['zip_cd'] = $this->request->getPost('zip_cd');
		$param['phone'] = $this->request->getPost('phone');
		$param['callsign'] = $this->request->getPost('callsign');
		$param['facebook'] = $this->request->getPost('facebook');
		$param['twitter'] = $this->request->getPost('twitter');
		$param['linkedin'] = $this->request->getPost('linkedin');
		$param['id_user_type'] = 0;

		$email_flag = TRUE;
		if (!filter_var($param['email'], FILTER_VALIDATE_EMAIL)) {
  		$email_flag = FALSE;
		}

		$isPhoneNum = FALSE;
		//eliminate every char except 0-9
		$justNums = preg_replace("/[^0-9]/", '', $param['phone']);

		//eliminate leading 1 if its there
		if (strlen($justNums) == 11) $justNums = preg_replace("/^1/", '',$justNums);

		//if we have 10 digits left, it's probably valid.
		if (strlen($justNums) == 10) $isPhoneNum = TRUE;

		$param['ip'] = $this->get_ip();

		//echo 'ip: ' . $param['ip'];
		echo view('template/header');
		if($param['lname'] == '' || $param['fname'] == '' || $email_flag == FALSE || $param['street'] == '' || $param['city'] == '' || $param['zip_cd'] == ''
				|| $isPhoneNum == FALSE || $param['fname'] == $param['lname']) {
            $data = $param;
            $data['state_cd'] = $param['state_cd'];
            $data['zip_cd'] = $param['zip_cd'];
            $data['phone'] = $param['phone'];
            $data['title'] = 'Error!';
            $data['msg'] = '<span style="color: red">Please, fill all the required information marked by *. Thank you!</span>';
            if(!$email_flag) {
              $data['msg'] .= ' Note: Your email is wrong';
            }
            elseif(!$isPhoneNum) {
              $data['msg'] .= ' Note: Your phone number is wrong';
            }
				$data['states'] = $this->data_mod->get_states_array();
				$data['user_types'] = $this->user_mod->get_user_types();
            	echo view('public/register_view', $data);
        }
        else {
			$retarr = $this->user_mod->register($param);
          	if($retarr['flag']) {

              $data['title'] = 'Thank you!';

							$msg_str = 'Your registration has been sent. You will get an email with further instructions within 72 hours.<p class="text-danger"> Please, also check your spam messages since this email can be wrongly flagged as spam by your email server.</p> Thank you! <br><br>';

							//$msg_str = 'Still working on it. Check again later. Click to go back to ' . anchor(base_url(), 'home page here') . '<br><br>';

              $data['msg'] = $msg_str;
          }
          else {
              $data['title'] = 'Error!';
              $data['msg'] = '<span style="color: red">' . $retarr['msg'];
          }
          echo view('status/status_view', $data);
        }
        echo view('template/footer');
    	}

    public function set_pass(string $token): void {
        $user = $this->user_mod->get_user_by_registration_token($token);

        echo view('template/header_light');
        if($user === NULL) {
            echo view('status/status_view', array(
                'title' => 'Invalid Registration Link',
                'msg' => 'This registration link is invalid or has already been used.',
            ));
        }
        else {
            echo view('public/set_password_view', array(
                'token' => $token,
                'user' => $user,
                'username' => '',
                'msg' => '',
            ));
        }
        echo view('template/footer');
    }

    public function complete_registration(): void {
        $param = array(
            'token' => (string) $this->request->getPost('token'),
            'username' => (string) $this->request->getPost('username'),
            'pass' => (string) $this->request->getPost('pass'),
            'pass2' => (string) $this->request->getPost('pass2'),
        );
        $flags = $this->user_mod->complete_registration($param);

        echo view('template/header_light');
        if($flags['flag']) {
            echo view('status/status_view', array(
                'title' => 'Registration Complete',
                'msg' => 'Your username and password have been saved. You can now sign in.',
            ));
        }
        elseif(!$flags['token']) {
            echo view('status/status_view', array(
                'title' => 'Invalid Registration Link',
                'msg' => 'This registration link is invalid or has already been used.',
            ));
        }
        else {
            $user = $this->user_mod->get_user_by_registration_token($param['token']);
            $messages = array();
            if(!$flags['username']) {
                $messages[] = 'That username is unavailable. Please choose another username.';
            }
            if(!$flags['pass_comp']) {
                $messages[] = 'The password must be between 12 and 128 characters.';
            }
            if($flags['pass_breached'] ?? false) {
                $messages[] = 'That password has appeared in a data breach. Choose a different password.';
            }
            if(!($flags['pass_check_available'] ?? true)) {
                $messages[] = 'The breached-password check is temporarily unavailable. Please try again.';
            }
            if(!$flags['pass_match']) {
                $messages[] = 'The passwords do not match.';
            }
            echo view('public/set_password_view', array(
                'token' => $param['token'],
                'user' => $user,
                'username' => $param['username'],
                'msg' => '<div class="alert alert-danger">' . implode('<br>', $messages) . '</div>',
            ));
        }
        echo view('template/footer');
    }

    public function request_password_reset(): void {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $this->user_mod->request_password_reset($email);

        echo view('template/header_light');
        echo view('status/status_view', array(
            'title' => 'Check Your Email',
            'msg' => 'If that email address belongs to an account, a recovery message has been sent. The link in the message expires in 20 minutes.',
        ));
        echo view('template/footer');
    }

    public function reset_password(string $token): void {
        $user = $this->user_mod->get_user_by_password_reset_token($token);

        echo view('template/header_light');
        if($user === NULL) {
            echo view('status/status_view', array(
                'title' => 'Invalid or Expired Link',
                'msg' => 'This password recovery link is invalid, expired, or has already been used. Please request a new link.',
            ));
        }
        else {
            echo view('public/reset_password_view', array(
                'token' => $token,
                'user' => $user,
                'msg' => '',
            ));
        }
        echo view('template/footer');
    }

    public function complete_password_reset(): void {
        $param = array(
            'token' => (string) $this->request->getPost('token'),
            'pass' => (string) $this->request->getPost('pass'),
            'pass2' => (string) $this->request->getPost('pass2'),
        );
        $flags = $this->user_mod->complete_password_reset($param);

        echo view('template/header_light');
        if($flags['flag']) {
            echo view('status/status_view', array(
                'title' => 'Password Updated',
                'msg' => 'Your password has been updated. You can now sign in with your username.',
            ));
        }
        elseif(!$flags['token']) {
            echo view('status/status_view', array(
                'title' => 'Invalid or Expired Link',
                'msg' => 'This password recovery link is invalid, expired, or has already been used. Please request a new link.',
            ));
        }
        else {
            $messages = array();
            if(!$flags['pass_comp']) {
                $messages[] = 'The password must be between 12 and 128 characters.';
            }
            if($flags['pass_breached'] ?? false) {
                $messages[] = 'That password has appeared in a data breach. Choose a different password.';
            }
            if(!($flags['pass_check_available'] ?? true)) {
                $messages[] = 'The breached-password check is temporarily unavailable. Please try again.';
            }
            if(!$flags['pass_match']) {
                $messages[] = 'The passwords do not match.';
            }
            echo view('public/reset_password_view', array(
                'token' => $param['token'],
                'user' => $this->user_mod->get_user_by_password_reset_token($param['token']),
                'msg' => '<div class="alert alert-danger">' . implode('<br>', $messages) . '</div>',
            ));
        }
        echo view('template/footer');
    }

        /**
    * Inspired by: https://www.w3resource.com/php-exercises/php-basic-exercise-5.php
    */
    	private function get_ip() {
    		$ip_address = NULL;
    		if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        	$ip_address = $_SERVER['HTTP_CLIENT_IP'];
      	}
    	//whether ip is from proxy
    		elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    		  $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    		}
    	//whether ip is from remote address
    		else {
    		  $ip_address = $_SERVER['REMOTE_ADDR'];
    		}
    		return $ip_address;
    	}
}
