<?php

namespace App\Models;

use CodeIgniter\Model;

class Join_model extends Model
{
    /**
     * Insert a new unpaid member, or refresh the same person's still-unpaid public application.
     *
     * @param array<string, mixed> $member
     * @return array{ok: bool, id: int, error: string}
     */
    public function savePending(array $member): array
    {
        $db = \Config\Database::connect();
        $members = $db->table('tMembers');
        $email = (string) $member['email'];
        $callsign = (string) $member['callsign'];
        $lname = (string) $member['lname'];

        $existing = $members
            ->groupStart()
                ->where('email', $email)
                ->orGroupStart()
                    ->where('callsign', $callsign)
                    ->where('lname', $lname)
                ->groupEnd()
            ->groupEnd()
            ->get()
            ->getResultArray();

        $pendingId = 0;
        foreach ($existing as $row) {
            $unpaidJoin = (int) $row['cur_year'] === 0
                && (string) $row['update_type'] === 'Public join'
                && (int) $row['paym_date'] === 0;
            if ($unpaidJoin && strcasecmp((string) $row['email'], $email) === 0) {
                $pendingId = (int) $row['id_members'];
                continue;
            }
            $db->close();

            return [
                'ok' => false,
                'id' => 0,
                'error' => 'This name, callsign, or email is already on file. Use Renew Membership, or contact the membership chair.',
            ];
        }

        if ($pendingId > 0) {
            $members->resetQuery();
            $members->where('id_members', $pendingId)->update($member);
            $db->close();

            return ['ok' => true, 'id' => $pendingId, 'error' => ''];
        }

        $members->resetQuery();
        $members->insert($member);
        $id = (int) $db->insertID();
        $db->close();

        return ['ok' => $id > 0, 'id' => $id, 'error' => $id > 0 ? '' : 'The membership record could not be saved.'];
    }

    /**
     * Record a verified Stripe payment and activate the member for the quoted year.
     *
     * @param list<array{id_payaction: int, amount_cents: int, label: string}> $items
     */
    public function recordPayment(int $memberId, string $paymentIntentId, array $items, int $forYear, float $feeDollars): bool
    {
        $db = \Config\Database::connect();
        $payments = $db->table('mem_payments');
        $already = $payments->where('val_string', $paymentIntentId)->countAllResults();
        $now = time();
        $carrier = false;
        $totalCents = 0;
        foreach ($items as $item) {
            $totalCents += (int) $item['amount_cents'];
            if ((int) $item['id_payaction'] === 10) {
                $carrier = true;
            }
        }

        $members = $db->table('tMembers');
        $members->where('id_members', $memberId)->update([
            'cur_year' => $forYear,
            'paym_date' => $now,
            'pay_date' => date('Y-m-d H:i:s', $now),
            'hard_news' => $carrier ? 'TRUE' : 'FALSE',
            'update_type' => 'Public join paid',
        ]);

        if ($already > 0) {
            $db->close();

            return true;
        }

        $db->transStart();
        $db->table('transactions')->insert([
            'id_member' => $memberId,
            'total_amt' => $totalCents / 100,
            'fee_amt' => $feeDollars,
            'date' => $now,
        ]);
        $transactionId = (int) $db->insertID();

        foreach ($items as $item) {
            $db->table('mem_payments')->insert([
                'id_member' => $memberId,
                'id_payaction' => (int) $item['id_payaction'],
                'id_entity' => 2,
                'id_transaction' => $transactionId,
                'amount' => ((int) $item['amount_cents']) / 100,
                'fee_amt' => 0,
                'paydate' => $now,
                'result' => 'success',
                'val_string' => $paymentIntentId,
                'flag' => 0,
                'for_year' => $forYear,
                'note' => 'none',
            ]);
        }
        $db->transComplete();
        $ok = $db->transStatus();
        $db->close();

        return $ok;
    }
}
