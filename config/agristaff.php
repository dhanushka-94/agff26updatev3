<?php

$apiToken = env('AGRI_API_TOKEN', '');
$privateCandidates = array_filter([
    env('AGRI_PRIVATE_CONFIG'),
    dirname(__DIR__) . DIRECTORY_SEPARATOR . 'agristaff-private' . DIRECTORY_SEPARATOR . 'config.local.php',
    dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'agristaff-private' . DIRECTORY_SEPARATOR . 'config.local.php',
]);

foreach ($privateCandidates as $private) {
    if (!is_file($private)) {
        continue;
    }
    $host = $username = $password = $database = $api_token = null;
    require $private;
    if (!empty($api_token)) {
        $apiToken = $api_token;
    }
    break;
}

return [
    'api_token' => $apiToken,
    'phone_fields' => [
        'mobileNo1', 'mobileNo2', 'whatsAppNo', 'officeNo1', 'officeNo2', 'faxNo1', 'faxNo2',
    ],
    'reference_tables' => [
        'titles' => ['label' => 'Titles', 'model' => App\Models\Title::class, 'fk' => 'title_id', 'text' => 'title'],
        'designations' => ['label' => 'Designations', 'model' => App\Models\Designation::class, 'fk' => 'designation_id', 'text' => 'designation'],
        'departments' => ['label' => 'Departments', 'model' => App\Models\Department::class, 'fk' => 'department_id', 'text' => 'department'],
        'institutes' => ['label' => 'Institutes', 'model' => App\Models\Institute::class, 'fk' => 'institute_id', 'text' => 'institute'],
        'regional_stations' => ['label' => 'Regional Stations', 'model' => App\Models\RegionalStation::class, 'fk' => 'regional_station_id', 'text' => 'regional_sub_station'],
        'units' => ['label' => 'Units', 'model' => App\Models\Unit::class, 'fk' => 'unit_id', 'text' => 'unit'],
        'contact_types' => ['label' => 'Contact Types', 'model' => App\Models\ContactType::class, 'fk' => 'contact_type_id', 'text' => 'contactType'],
        'contact_statuses' => ['label' => 'Contact Statuses', 'model' => App\Models\ContactStatus::class, 'fk' => 'contact_status_id', 'text' => 'contactStatus'],
    ],
];
