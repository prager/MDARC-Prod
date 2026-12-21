<?php

use App\Libraries\PasswordPolicy;
use CodeIgniter\Test\CIUnitTestCase;

final class PasswordPolicyTest extends CIUnitTestCase
{
    public function testAcceptsTwelveThroughOneHundredTwentyEightCharacters(): void
    {
        $policy = $this->policyWithBreachResult(false);

        $this->assertTrue($policy->validate(str_repeat('a', 12), str_repeat('a', 12))['flag']);
        $this->assertTrue($policy->validate(str_repeat('a', 128), str_repeat('a', 128))['flag']);
    }

    public function testRejectsPasswordsOutsideLengthBounds(): void
    {
        $policy = $this->policyWithBreachResult(false);

        $this->assertFalse($policy->validate(str_repeat('a', 11), str_repeat('a', 11))['flag']);
        $this->assertFalse($policy->validate(str_repeat('a', 129), str_repeat('a', 129))['flag']);
    }

    public function testRejectsBreachedPasswordAndUnavailableCheck(): void
    {
        $breached = $this->policyWithBreachResult(true)->validate(str_repeat('a', 12), str_repeat('a', 12));
        $unavailable = $this->policyWithBreachResult(null)->validate(str_repeat('a', 12), str_repeat('a', 12));

        $this->assertFalse($breached['flag']);
        $this->assertTrue($breached['pass_breached']);
        $this->assertFalse($unavailable['flag']);
        $this->assertFalse($unavailable['pass_check_available']);
    }

    public function testArgonHashPreservesLongPasswordVerification(): void
    {
        $password = str_repeat('long passphrase ', 7);
        $hash = $this->policyWithBreachResult(false)->hash($password);

        $this->assertTrue(password_verify($password, $hash));
        $this->assertFalse(password_verify(substr($password, 0, 72) . 'different', $hash));
    }

    private function policyWithBreachResult(?bool $result): PasswordPolicy
    {
        return new class ($result) extends PasswordPolicy {
            public function __construct(private readonly ?bool $result)
            {
            }

            protected function isBreached(string $password): ?bool
            {
                return $this->result;
            }
        };
    }
}
