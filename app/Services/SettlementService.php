<?php

declare(strict_types=1);

namespace App\Services;

class SettlementService
{
    public static function build(array $participants, array $entries): array
    {
        $totals = [];
        foreach ($participants as $participant) {
            $totals[(int) $participant['id']] = 0;
        }

        foreach ($entries as $entry) {
            $participantId = (int) $entry['participant_id'];
            if (!array_key_exists($participantId, $totals)) {
                continue;
            }

            $amount = (int) $entry['amount_cent'];
            $totals[$participantId] += $entry['type'] === 'expense' ? $amount : -$amount;
        }

        $totalCent = array_sum($totals);
        $count = count($participants);
        $shares = $count > 0 ? self::splitEvenly($totalCent, $count) : [];

        $people = [];
        $payers = [];
        $receivers = [];

        foreach ($participants as $index => $participant) {
            $id = (int) $participant['id'];
            $shareCent = $shares[$index] ?? 0;
            $balanceCent = $totals[$id] - $shareCent;

            $row = $participant;
            $row['total_cent'] = $totals[$id];
            $row['share_cent'] = $shareCent;
            $row['balance_cent'] = $balanceCent;
            $row['status'] = $balanceCent > 0 ? 'receive' : ($balanceCent < 0 ? 'pay' : 'even');
            $people[$id] = $row;

            if ($balanceCent > 0) {
                $receivers[] = [
                    'id' => $id,
                    'name' => $participant['name'],
                    'amount_cent' => $balanceCent,
                ];
            } elseif ($balanceCent < 0) {
                $payers[] = [
                    'id' => $id,
                    'name' => $participant['name'],
                    'amount_cent' => -$balanceCent,
                ];
            }
        }

        return [
            'total_cent' => $totalCent,
            'average_amount' => $count > 0 ? ($totalCent / 100) / $count : 0.0,
            'people' => $people,
            'transfers' => self::transfers($payers, $receivers),
        ];
    }

    private static function splitEvenly(int $totalCent, int $count): array
    {
        $base = (int) floor($totalCent / $count);
        $remaining = $totalCent - ($base * $count);
        $shares = array_fill(0, $count, $base);

        for ($i = 0; $i < abs($remaining); $i++) {
            $shares[$i] += $remaining > 0 ? 1 : -1;
        }

        return $shares;
    }

    private static function transfers(array $payers, array $receivers): array
    {
        $transfers = [];
        $payerIndex = 0;
        $receiverIndex = 0;

        while (isset($payers[$payerIndex], $receivers[$receiverIndex])) {
            $amount = min($payers[$payerIndex]['amount_cent'], $receivers[$receiverIndex]['amount_cent']);
            if ($amount > 0) {
                $transfers[] = [
                    'from_id' => $payers[$payerIndex]['id'],
                    'from_name' => $payers[$payerIndex]['name'],
                    'to_id' => $receivers[$receiverIndex]['id'],
                    'to_name' => $receivers[$receiverIndex]['name'],
                    'amount_cent' => $amount,
                ];
            }

            $payers[$payerIndex]['amount_cent'] -= $amount;
            $receivers[$receiverIndex]['amount_cent'] -= $amount;

            if ($payers[$payerIndex]['amount_cent'] <= 0) {
                $payerIndex++;
            }

            if ($receivers[$receiverIndex]['amount_cent'] <= 0) {
                $receiverIndex++;
            }
        }

        return $transfers;
    }
}

