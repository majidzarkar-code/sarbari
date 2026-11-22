<?php
// vehicles.php — ساختار دسته‌بندی خودروها

function getVehicleStructure() {
    return array(
        'Sedan' => array(
            'label' => 'سواری', 'icon' => 'bi-car-front-fill', 'color' => '#6f42c1',
            'subtypes' => array(
                'sedan_with_trunk' => 'صندوقدار',
                'sedan_without_trunk' => 'بدون صندوق',
                'sedan_any' => 'فرقی نداره',
            ),
        ),
        'Pickup' => array(
            'label' => 'وانت', 'icon' => 'bi-truck-front', 'color' => '#0d6efd',
            'subtypes' => array(
                'pickup_double_cabin' => 'دو کابین',
                'pickup_light_load' => 'وانت سبک بار',
                'pickup_roomed' => 'اتاق‌دار (فلزی یا چادری)',
                'pickup_nissan_dump' => 'نیسان کمپرسی',
                'pickup_nissan' => 'نیسان',
                'pickup_crane' => 'جرثقیل',
                'pickup_carrier' => 'خودروبر',
            ),
        ),
        'LightTruck' => array(
            'label' => 'کامیونت', 'icon' => 'bi-truck', 'color' => '#20c997',
            'subtypes' => array(
                'lighttruck_tented' => 'چادری',
                'lighttruck_edge' => 'اتاق لبه‌دار',
                'lighttruck_refrigerated' => 'یخچال‌دار',
                'lighttruck_dump' => 'کمپرسی',
                'lighttruck_crane' => 'جرثقیل',
                'lighttruck_carrier' => 'خودروبر',
            ),
        ),
        'Truck' => array(
            'label' => 'کامیون', 'icon' => 'bi-truck', 'color' => '#fd7e14',
            'subtypes' => array(
                'truck_single' => 'کامیون تک',
                'truck_ten_wheel' => 'ده چرخ',
                'truck_tented' => 'چادری',
                'truck_roomed' => 'اتاق‌دار',
                'truck_dump' => 'کمپرسی',
                'truck_crane' => 'جرثقیل',
                'truck_refrigerated' => 'یخچال‌دار',
            ),
        ),
        'Trailer' => array(
            'label' => 'تریلی', 'icon' => 'bi-truck', 'color' => '#dc3545',
            'subtypes' => array(
                'trailer_tractor' => 'کشنده',
                'trailer_tented' => 'چادری',
                'trailer_car_carrier' => 'سواری‌کش',
                'trailer_edge' => 'لبه‌دار',
                'trailer_dump' => 'کمپرسی',
                'trailer_flatbed' => 'کفی',
                'trailer_refrigerated' => 'یخچال‌دار',
            ),
        ),
    );
}

function getVehicleInfo($catKey, $subKey) {
    $structure = getVehicleStructure();
    $r = array('category_label'=>'', 'subtype_label'=>'', 'icon'=>'bi-truck', 'color'=>'#6c757d');
    if (isset($structure[$catKey])) {
        $r['category_label'] = $structure[$catKey]['label'];
        $r['icon'] = $structure[$catKey]['icon'];
        $r['color'] = $structure[$catKey]['color'];
        if (isset($structure[$catKey]['subtypes'][$subKey])) {
            $r['subtype_label'] = $structure[$catKey]['subtypes'][$subKey];
        }
    }
    return $r;
}