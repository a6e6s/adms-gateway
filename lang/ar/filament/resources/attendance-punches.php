<?php

return [
    'model_label' => 'بصمة حضور', 'plural_model_label' => 'بصمات الحضور',
    'columns' => [
        'company' => 'الشركة', 'device_time' => 'وقت الجهاز', 'pin' => 'الرقم الشخصي', 'employee' => 'الموظف', 'device' => 'الجهاز',
        'status' => 'حالة الحضور', 'verification_code' => 'رمز التحقق', 'timezone' => 'المنطقة الزمنية', 'received_at' => 'وقت الاستلام',
    ],
    'filters' => ['company' => 'الشركة', 'device' => 'الجهاز', 'device_time' => 'تاريخ الجهاز', 'from' => 'من', 'until' => 'إلى'],
    'preview' => [
        'action' => 'معاينة', 'heading' => 'تفاصيل بصمة الحضور', 'snapshot' => 'صورة الوجه',
        'no_snapshot' => 'لا توجد صورة محفوظة (لم تُستقبل، أو حُذفت حسب مدة الاحتفاظ)',
        'punch' => 'البصمة', 'camera' => 'حدث الكاميرا', 'operator' => 'نوع الحدث', 'event_status' => 'حالة الحدث',
        'verify_status' => 'حالة التحقق', 'similarity' => 'نسبة التطابق', 'person_name' => 'اسم الشخص',
        'person_id' => 'معرّف الشخص', 'camera_device_id' => 'معرّف الكاميرا', 'source_ip' => 'عنوان IP المصدر',
        'camera_time' => 'وقت الكاميرا', 'stored_file' => 'الملف المحفوظ',
    ],
    'status_codes' => [
        'check_in' => 'تسجيل حضور', 'check_out' => 'تسجيل انصراف', 'break_out' => 'بدء استراحة',
        'break_in' => 'نهاية استراحة', 'overtime_in' => 'بدء عمل إضافي', 'overtime_out' => 'انتهاء عمل إضافي',
        'unknown' => 'حالة غير معروفة', 'unmapped' => 'حالة غير مصنفة (:code)',
        'filter_unmapped' => 'حالة غير مصنفة',
    ],
];
