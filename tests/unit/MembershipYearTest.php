<?php

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;

final class MembershipYearTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('member_date');
    }

    public function testJanuaryStillUsesPreviousMembershipYear(): void
    {
        $now = Time::parse('2027-01-31 23:59:59', 'America/Los_Angeles');

        $this->assertSame(2026, mdarc_membership_year($now));
    }

    public function testFebruaryStartsTheNewMembershipYear(): void
    {
        $now = Time::parse('2027-02-01 00:00:00', 'America/Los_Angeles');

        $this->assertSame(2027, mdarc_membership_year($now));
    }

    public function testDecemberUsesTheCalendarYear(): void
    {
        $now = Time::parse('2026-12-31 15:21:00', 'America/Los_Angeles');

        $this->assertSame(2026, mdarc_membership_year($now));
    }
}
