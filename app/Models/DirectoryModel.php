<?php

namespace App\Models;

use CodeIgniter\Model;

class DirectoryModel extends Model
{
    protected $DBGroup = 'default';

    /**
     * orderByLastName: 1 = order by lname, 0 = order by callsign
     */
    public function getDirectory(int $orderByLastName = 1): array
    {
        $db = \Config\Database::connect($this->DBGroup);
        $minYear = mdarc_membership_year();

        $sql = '
          SELECT
              rs.id_members,
              rs.parent_primary,
              rs.id_mem_types,
              rs.fname,
              rs.lname,
              rs.callsign,
              rs.cell,
              rs.email,
              rs.w_phone,
              rs.h_phone,
              rs.address,
              rs.city,
              rs.state,
              rs.zip,
              rs.ok_mem_dir,
              rs.cell_unlisted,
              rs.email_unlisted,
              rs.w_phone_unlisted,
              rs.h_phone_unlisted,
              rs.cur_year,
              rs.silent_date,
              rs.row_type
          FROM (
              SELECT
                  m.id_members,
                  m.parent_primary,
                  m.id_mem_types,
                  m.fname,
                  m.lname,
                  m.callsign,
                  CASE WHEN LOWER(COALESCE(m.cell_unlisted, \'\')) = \'true\' THEN \'\' ELSE m.cell END AS cell,
                  CASE WHEN LOWER(COALESCE(m.email_unlisted, \'\')) = \'true\' THEN \'\' ELSE m.email END AS email,
                  CASE WHEN LOWER(COALESCE(m.w_phone_unlisted, \'\')) = \'true\' THEN \'\' ELSE m.w_phone END AS w_phone,
                  CASE WHEN LOWER(COALESCE(m.h_phone_unlisted, \'\')) = \'true\' THEN \'\' ELSE m.h_phone END AS h_phone,
                  m.address,
                  m.city,
                  m.state,
                  m.zip,
                  m.ok_mem_dir,
                  m.cell_unlisted,
                  m.email_unlisted,
                  m.w_phone_unlisted,
                  m.h_phone_unlisted,
                  m.cur_year,
                  m.silent_date,
                  CASE WHEN ? = 1 THEN m.lname ELSE NULL END AS ord_lname,
                  CASE WHEN ? = 1 THEN m.fname ELSE NULL END AS ord_fname,
                  CASE WHEN ? = 0 THEN m.callsign ELSE NULL END AS ord_callsign,
                  m.id_members AS group_key,
                  0 AS seq_in_group,
                  NULL AS child_sort,
                  \'member\' AS row_type
              FROM tMembers AS m
              WHERE
                  (m.cur_year >= ?)
                  AND (m.silent_date IS NULL OR m.silent_date = 0)
                  AND (LOWER(COALESCE(m.ok_mem_dir, \'\')) = \'true\')

              UNION ALL

              SELECT
                  c.id_members,
                  c.parent_primary,
                  c.id_mem_types,
                  c.fname,
                  c.lname,
                  c.callsign,
                  NULL AS cell,
                  NULL AS email,
                  NULL AS w_phone,
                  NULL AS h_phone,
                  c.address,
                  c.city,
                  c.state,
                  c.zip,
                  NULL AS ok_mem_dir,
                  NULL AS cell_unlisted,
                  NULL AS email_unlisted,
                  NULL AS w_phone_unlisted,
                  NULL AS h_phone_unlisted,
                  c.cur_year,
                  c.silent_date,
                  CASE WHEN ? = 1 THEN p.lname ELSE NULL END AS ord_lname,
                  CASE WHEN ? = 1 THEN p.fname ELSE NULL END AS ord_fname,
                  CASE WHEN ? = 0 THEN p.callsign ELSE NULL END AS ord_callsign,
                  p.id_members AS group_key,
                  1 AS seq_in_group,
                  CASE
                    WHEN ? = 1 THEN CONCAT(c.lname, \' \', c.fname)
                    ELSE c.callsign
                  END AS child_sort,
                  \'family\' AS row_type
              FROM tMembers AS p
              JOIN tMembers AS c
                ON c.parent_primary = p.id_members
              WHERE
                  p.id_mem_types = 2
                  AND (p.cur_year >= ?)
                  AND (p.silent_date IS NULL OR p.silent_date = 0)
                  AND (LOWER(COALESCE(p.ok_mem_dir, \'\')) = \'true\')
                  AND (c.cur_year >= ?)
                  AND (c.silent_date IS NULL OR c.silent_date = 0)
                  AND (LOWER(COALESCE(c.ok_mem_dir, \'\')) = \'true\')
          ) AS rs
          ORDER BY
              CASE WHEN ? = 1 THEN rs.ord_lname ELSE NULL END,
              CASE WHEN ? = 1 THEN rs.ord_fname ELSE NULL END,
              CASE WHEN ? = 0 THEN rs.ord_callsign ELSE NULL END,
              rs.group_key,
              rs.seq_in_group,
              rs.child_sort
        ';

        $query = $db->query($sql, [
            $orderByLastName,
            $orderByLastName,
            $orderByLastName,
            $minYear,
            $orderByLastName,
            $orderByLastName,
            $orderByLastName,
            $orderByLastName,
            $minYear,
            $minYear,
            $orderByLastName,
            $orderByLastName,
            $orderByLastName,
        ]);

        return $query->getResultArray();
    }

    /**
     * Count current MDARC members for the membership year, including family
     * and additional members.
     */
    public function getCurrentMemberCount(): int
    {
        $db = \Config\Database::connect($this->DBGroup);
        $minYear = mdarc_membership_year();
        $row = $db->query(
            'SELECT COUNT(*) AS total FROM tMembers WHERE cur_year >= ?',
            [$minYear]
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }
}
