<?php

namespace App\Services\Adms;

use App\Models\AttendancePunch;
use App\Models\DeviceEmployee;
use App\Models\Employee;

class DeviceEmployeeProvisioner
{
    /**
     * Creates the company employee and device-employee link for a PIN seen on a device, if missing,
     * and attaches any punches already recorded for that PIN.
     */
    public function provision(int $companyId, int $deviceId, string $pin): DeviceEmployee
    {
        $employee = Employee::query()->firstOrCreate(
            [
                'company_id' => $companyId,
                'employee_number' => $pin,
            ],
            [
                'name' => "Device PIN {$pin}",
                'is_active' => true,
            ],
        );

        $deviceEmployee = DeviceEmployee::query()->firstOrCreate(
            [
                'device_id' => $deviceId,
                'pin' => $pin,
            ],
            ['employee_id' => $employee->id],
        );

        AttendancePunch::query()
            ->where('device_id', $deviceId)
            ->where('pin', $pin)
            ->whereNull('device_employee_id')
            ->update([
                'device_employee_id' => $deviceEmployee->id,
                'updated_at' => now(),
            ]);

        return $deviceEmployee;
    }
}
