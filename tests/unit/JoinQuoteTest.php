<?php

use App\Libraries\JoinQuote;
use CodeIgniter\Test\CIUnitTestCase;

final class JoinQuoteTest extends CIUnitTestCase
{
    private array $licenses = ['SWL', 'Technician', 'General', 'Advanced', 'Amateur Extra'];

    public function testEarlyIndividualDuesAreThirtyDollarsForTheCurrentYear(): void
    {
        $quote = JoinQuote::quote(JoinQuote::TYPE_INDIVIDUAL, 6, false, 0, 2026);

        $this->assertSame(3000, $quote['total_cents']);
        $this->assertSame(2026, $quote['for_year']);
        $this->assertSame(11, $quote['items'][0]['id_payaction']);
    }

    public function testLateIndividualDuesCoverTheNextYearAndOptionalCharges(): void
    {
        $quote = JoinQuote::quote(JoinQuote::TYPE_INDIVIDUAL, 10, true, 5.5, 2026);

        $this->assertSame(4500 + 1800 + 550, $quote['total_cents']);
        $this->assertSame(2027, $quote['for_year']);
        $this->assertSame([2, 10, 7], array_column($quote['items'], 'id_payaction'));
    }

    public function testBreakoutSplitsDuesDonationAndCarrier(): void
    {
        $quote = JoinQuote::quote(JoinQuote::TYPE_INDIVIDUAL, 10, true, 5.5, 2026);
        $breakout = JoinQuote::paymentBreakout($quote['items']);

        $this->assertSame(4500, $breakout['dues_cents']);
        $this->assertSame(550, $breakout['donation_cents']);
        $this->assertSame(1800, $breakout['carrier_cents']);
        $this->assertSame(4500 + 1800 + 550, $breakout['total_cents']);
    }

    public function testBreakoutShowsZeroDonationAndCarrierWhenTheyWereNotChosen(): void
    {
        $quote = JoinQuote::quote(JoinQuote::TYPE_STUDENT, 6, false, 0, 2026);
        $breakout = JoinQuote::paymentBreakout($quote['items']);

        $this->assertSame(1500, $breakout['dues_cents']);
        $this->assertSame(0, $breakout['donation_cents']);
        $this->assertSame(0, $breakout['carrier_cents']);
        $this->assertSame('$0.00', JoinQuote::money(0));
    }

    public function testWelcomeEmailThanksTheNewMemberAndListsThePayment(): void
    {
        $html = JoinQuote::welcomeHtml('Ada Lovelace', [
            'dues_cents' => 3000,
            'donation_cents' => 0,
            'carrier_cents' => 1800,
            'total_cents' => 4800,
        ]);

        $this->assertStringContainsString('Thank you', $html);
        $this->assertStringContainsString('welcome you as a new MDARC member', $html);
        $this->assertStringContainsString('Ada Lovelace', $html);
        $this->assertStringContainsString('Dues: $30.00', $html);
        $this->assertStringContainsString('The Carrier: $18.00', $html);
        $this->assertStringContainsString('Total: $48.00', $html);
    }

    public function testStudentDuesStayFifteenDollarsAfterSeptember(): void
    {
        $quote = JoinQuote::quote(JoinQuote::TYPE_STUDENT, 12, false, 0, 2026);

        $this->assertSame(1500, $quote['total_cents']);
        $this->assertSame(2026, $quote['for_year']);
        $this->assertSame(16, $quote['items'][0]['id_payaction']);
    }

    public function testApplicationRejectsFieldsThatDoNotFitTheMemberTable(): void
    {
        $application = JoinQuote::application($this->post([
            'lname' => str_repeat('A', 18),
            'city' => str_repeat('B', 16),
            'mdarc_donation' => 'nope',
        ]), $this->licenses, 3, 2026);

        $this->assertFalse($application['ok']);
        $this->assertNotEmpty($application['errors']);
    }

    public function testApplicationBuildsAnUnpaidMemberRow(): void
    {
        $application = JoinQuote::application($this->post([]), $this->licenses, 3, 2026);

        $this->assertTrue($application['ok'], implode('; ', $application['errors']));
        $this->assertSame(0, $application['member']['cur_year']);
        $this->assertSame('CA', $application['member']['state']);
        $this->assertSame('Public join', $application['member']['update_type']);
        $this->assertSame('555-010-9999', $application['member']['w_phone']);
        $this->assertSame(3000, $application['quote']['total_cents']);
    }

    private function post(array $overrides): array
    {
        return array_merge([
            'fname' => 'Ada',
            'lname' => 'Lovelace',
            'callsign' => 'n6abc',
            'email' => 'ada@example.com',
            'address' => '1 Radio Road',
            'city' => 'Pleasant Hill',
            'state' => 'CA',
            'zip' => '94523',
            'sel_lic' => 'General',
            'mem_types' => '1',
            'w_phone' => '(555) 010-9999',
            'h_phone' => '',
            'mdarc_donation' => '$0.00',
            'howHeard' => 'arrlWeb',
        ], $overrides);
    }
}
