<?php

namespace App\Models;

use CodeIgniter\Model;

class Members_model extends Model
{
    protected $DBGroup = 'default';

    /**
     * Returns all member rows (joined to tMemTypes) via stored procedure.
     */
    public function getAllMemData(): array
    {
        $db = \Config\Database::connect($this->DBGroup);

        // Call the stored procedure
        $query = $db->query('CALL GetAllMemData()');

        $rows = $query->getResultArray();

        // Free the result so additional queries won't fail on this connection.
        $query->freeResult();

        // (MySQLi) Make sure to flush any remaining result sets from CALL
        // so you can run another query on the same connection later.
        if (method_exists($db->connID, 'more_results')) {
            while ($db->connID->more_results() && $db->connID->next_result()) { /* flush */ }
        }

        return $rows;
    }
}
