<?php

namespace App\Libraries;

final class LoyaltyProgram
{
    public const SIGNATURES_PER_REWARD = 5;

    /**
     * @param array<string, mixed>|null $customer
     */
    public static function hasAvailableReward(?array $customer): bool
    {
        return $customer !== null && (int) ($customer['reward_available'] ?? 0) === 1;
    }

    /**
     * @param array<string, mixed> $customer
     * @return array{signature_count: int, reward_available: int, reward_count: int, reward_unlocked: bool, note: string}
     */
    public static function completeOrder(array $customer, string $orderNo): array
    {
        $signatureCount = (int) ($customer['signature_count'] ?? 0);
        $rewardCount    = (int) ($customer['reward_count'] ?? 0);

        if (self::hasAvailableReward($customer)) {
            return [
                'signature_count'  => 1,
                'reward_available' => 0,
                'reward_count'     => $rewardCount + 1,
                'reward_unlocked'  => false,
                'note'             => 'Five-signature reward applied to order ' . $orderNo,
            ];
        }

        $newSignatureCount = $signatureCount + 1;
        if ($newSignatureCount >= self::SIGNATURES_PER_REWARD) {
            return [
                'signature_count'  => self::SIGNATURES_PER_REWARD,
                'reward_available' => 1,
                'reward_count'     => $rewardCount,
                'reward_unlocked'  => true,
                'note'             => 'Fifth signature unlocked a free regular drink',
            ];
        }

        return [
            'signature_count'  => $newSignatureCount,
            'reward_available' => 0,
            'reward_count'     => $rewardCount,
            'reward_unlocked'  => false,
            'note'             => 'Digital signature #' . $newSignatureCount . ' recorded',
        ];
    }
}
