<?php

namespace App\Http\Controllers;

use App\Models\Coordinator;
use App\Models\Technician;

class OperationalStaffController extends ApiController
{
    public function technicians()
    {
        $rows = Technician::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Technician $row) => [
                'id'        => $row->id,
                'user_id'   => $row->user_id,
                'name'      => $row->name,
                'agency'    => $row->agency,
                'status'    => $row->status,
                'is_active' => $row->status === self::ACTIVE,
            ]);

        return $this->returnOne('Técnicos obtenidos.', 200, $rows);
    }

    public function coordinators()
    {
        $rows = Coordinator::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Coordinator $row) => [
                'id'        => $row->id,
                'user_id'   => $row->user_id,
                'name'      => $row->name,
                'status'    => $row->status,
                'is_active' => $row->status === self::ACTIVE,
            ]);

        return $this->returnOne('Coordinadores obtenidos.', 200, $rows);
    }
}
