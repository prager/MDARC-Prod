<?php

namespace App\Models;

use App\Libraries\JoinQuote;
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
            if ($members->where('parent_primary', $pendingId)->countAllResults() > 0) {
                $member['id_mem_types'] = JoinQuote::TYPE_PRIMARY;
                $member['mem_type'] = 'Primary';
            }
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
     * Save a family member at the primary member's address.
     *
     * @param array<string, mixed> $member
     * @return array{ok: bool, error: string}
     */
    public function saveFamily(int $parentId, array $member): array
    {
        $db = \Config\Database::connect();
        $members = $db->table('tMembers');
        $parent = $members->where('id_members', $parentId)->get()->getRowArray();
        if (! is_array($parent)) {
            $db->close();

            return ['ok' => false, 'error' => 'Submit the primary membership before adding a family member.'];
        }

        $callsign = (string) $member['callsign'];
        $email = (string) $member['email'];
        $typeId = (int) $member['id_mem_types'];
        if ($typeId === JoinQuote::TYPE_SPOUSE) {
            $members->resetQuery();
            $spouse = $members->where('parent_primary', $parentId)->where('id_mem_types', JoinQuote::TYPE_SPOUSE)->countAllResults();
            if ($spouse > 0) {
                $db->close();

                return ['ok' => false, 'error' => 'Only one spouse can be added.'];
            }
        }

        if (! in_array(strtoupper($callsign), ['', 'NONE', 'SWL'], true)) {
            $members->resetQuery();
            $taken = $members->where('callsign', $callsign)->countAllResults();
            if ($taken > 0) {
                $db->close();

                return ['ok' => false, 'error' => 'This callsign is already on file.'];
            }
        }

        if ($email !== '') {
            $members->resetQuery();
            $emailTaken = $members->where('email', $email)->countAllResults();
            if ($emailTaken > 0) {
                $db->close();

                return ['ok' => false, 'error' => 'This email is already on file.'];
            }
        }

        $members->resetQuery();
        $members->where('id_members', $parentId)->update([
            'id_mem_types' => JoinQuote::TYPE_PRIMARY,
            'mem_type' => 'Primary',
        ]);

        $now = time();
        $members->resetQuery();
        $members->insert([
            'fname' => $member['fname'],
            'lname' => $member['lname'],
            'callsign' => $callsign,
            'email' => $email === '' ? 'none' : $email,
            'address' => $parent['address'],
            'city' => $parent['city'],
            'state' => $parent['state'],
            'zip' => $parent['zip'],
            'license' => $member['license'],
            'id_mem_types' => $typeId,
            'mem_type' => $member['mem_type'],
            'w_phone' => $member['w_phone'],
            'h_phone' => $member['h_phone'],
            'arrl_mem' => $member['arrl_mem'],
            'mem_card' => 'FALSE',
            'hard_news' => 'FALSE',
            'hard_dir' => 'FALSE',
            'ok_mem_dir' => 'TRUE',
            'comment' => $member['comment'],
            'cur_year' => 0,
            'paym_date' => 0,
            'pay_date' => (string) ($parent['pay_date'] ?? ''),
            'mem_since' => (string) ($parent['mem_since'] ?? date('Y')),
            'mem_date' => $now,
            'timestamp' => $now,
            'update_type' => 'Public join',
            'id_users' => 0,
            'usr_type' => 0,
            'parent_primary' => $parentId,
        ]);
        $id = (int) $db->insertID();
        $db->close();

        return ['ok' => $id > 0, 'error' => $id > 0 ? '' : 'The family member could not be saved.'];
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
        $paidAt = date('Y-m-d H:i:s', $now);
        $members->where('id_members', $memberId)->update([
            'cur_year' => $forYear,
            'paym_date' => $now,
            'pay_date' => $paidAt,
            'hard_news' => $carrier ? 'TRUE' : 'FALSE',
            'update_type' => 'Public join paid',
        ]);
        $members->resetQuery();
        $members->where('parent_primary', $memberId)->update([
            'cur_year' => $forYear,
            'paym_date' => $now,
            'pay_date' => $paidAt,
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
