<?php

use App\Libraries\LoyaltyProgram;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LoyaltyProgramTest extends CIUnitTestCase
{
    public function testFifthCompletedOrderUnlocksRewardWithoutDiscountingThatOrder(): void
    {
        $customer = [
            'signature_count'  => 4,
            'reward_available' => 0,
            'reward_count'     => 0,
        ];

        $this->assertFalse(LoyaltyProgram::hasAvailableReward($customer));

        $progress = LoyaltyProgram::completeOrder($customer, 'ORD-5');

        $this->assertSame(5, $progress['signature_count']);
        $this->assertSame(1, $progress['reward_available']);
        $this->assertSame(0, $progress['reward_count']);
        $this->assertTrue($progress['reward_unlocked']);
        $this->assertTrue(LoyaltyProgram::hasAvailableReward($progress));
    }

    public function testFollowingCompletedOrderRedeemsRewardAndStartsNextCard(): void
    {
        $customer = [
            'signature_count'  => 5,
            'reward_available' => 1,
            'reward_count'     => 1,
        ];

        $this->assertTrue(LoyaltyProgram::hasAvailableReward($customer));

        $progress = LoyaltyProgram::completeOrder($customer, 'ORD-6');

        $this->assertSame(1, $progress['signature_count']);
        $this->assertSame(0, $progress['reward_available']);
        $this->assertSame(2, $progress['reward_count']);
        $this->assertFalse($progress['reward_unlocked']);
        $this->assertFalse(LoyaltyProgram::hasAvailableReward($progress));
    }

    public function testOrdersBeforeFifthSignatureDoNotUnlockReward(): void
    {
        $progress = LoyaltyProgram::completeOrder([
            'signature_count'  => 3,
            'reward_available' => 0,
            'reward_count'     => 0,
        ], 'ORD-4');

        $this->assertSame(4, $progress['signature_count']);
        $this->assertSame(0, $progress['reward_available']);
        $this->assertFalse($progress['reward_unlocked']);
    }
}
