<?php

return [
    'model_label' => 'attendance punch', 'plural_model_label' => 'attendance punches',
    'columns' => [
        'company' => 'Company', 'device_time' => 'Device time', 'pin' => 'PIN', 'employee' => 'Employee', 'device' => 'Device',
        'status' => 'Attendance status', 'verification_code' => 'Verification code', 'timezone' => 'Time zone', 'received_at' => 'Received at',
    ],
    'filters' => ['company' => 'Company', 'device' => 'Device', 'device_time' => 'Device date', 'from' => 'From', 'until' => 'Until'],
    'preview' => [
        'action' => 'Preview', 'heading' => 'Attendance punch details', 'snapshot' => 'Face image',
        'no_snapshot' => 'No image stored (none received, or removed by retention)',
        'punch' => 'Punch', 'camera' => 'Camera event', 'operator' => 'Event type', 'event_status' => 'Event status',
        'verify_status' => 'Verify status', 'similarity' => 'Similarity', 'person_name' => 'Person name',
        'person_id' => 'Person ID', 'camera_device_id' => 'Camera device ID', 'source_ip' => 'Source IP',
        'camera_time' => 'Camera time', 'stored_file' => 'Stored file',
    ],
    'status_codes' => [
        'check_in' => 'Check-in', 'check_out' => 'Check-out', 'break_out' => 'Break-out',
        'break_in' => 'Break-in', 'overtime_in' => 'Overtime check-in', 'overtime_out' => 'Overtime check-out',
        'unknown' => 'Unknown status', 'unmapped' => 'Unmapped status (:code)',
        'filter_unmapped' => 'Unmapped status',
    ],
];
