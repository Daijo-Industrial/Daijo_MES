<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Assembly Lines Configuration
    |--------------------------------------------------------------------------
    |
    | Defines the assembly lines available for daily production reporting.
    | Reused across launcher selectors, filters, overview tables, and exports.
    |
    */
    'lines' => [
        'A' => ['code' => 'A', 'label' => 'Line A', 'supports_paint' => false],
        'B' => ['code' => 'B', 'label' => 'Line B', 'supports_paint' => false],
        'C' => ['code' => 'C', 'label' => 'Line C', 'supports_paint' => false],
        'D' => ['code' => 'D', 'label' => 'Line D', 'supports_paint' => false],
        'E' => ['code' => 'E', 'label' => 'Line E', 'supports_paint' => false],
        'F' => ['code' => 'F', 'label' => 'Line F', 'supports_paint' => false],
        'G' => ['code' => 'G', 'label' => 'Line G', 'supports_paint' => false],
        'H' => ['code' => 'H', 'label' => 'Line H', 'supports_paint' => false],
        'I' => ['code' => 'I', 'label' => 'Line I', 'supports_paint' => true],
        'J' => ['code' => 'J', 'label' => 'Line J', 'supports_paint' => false],
        'K' => ['code' => 'K', 'label' => 'Line K', 'supports_paint' => false],
        'L' => ['code' => 'L', 'label' => 'Line L', 'supports_paint' => false],
        'BUFF' => ['code' => 'BUFF', 'label' => 'Line Buffing', 'supports_paint' => false],
        'PCK_BUFF' => ['code' => 'PCK_BUFF', 'label' => 'Line Packing & Buffing', 'supports_paint' => false],
    ],

    /*
    |--------------------------------------------------------------------------
    | Shift Schedule (3 Shifts per Day)
    |--------------------------------------------------------------------------
    */
    'shifts' => [
        1 => ['shift' => 1, 'label' => 'Shift 1', 'start' => '07:30', 'end' => '15:30'],
        2 => ['shift' => 2, 'label' => 'Shift 2', 'start' => '15:30', 'end' => '23:30'],
        3 => ['shift' => 3, 'label' => 'Shift 3', 'start' => '23:30', 'end' => '07:30'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Downtime Categories (5M)
    |--------------------------------------------------------------------------
    */
    'downtime_categories' => [
        'man' => 'Man',
        'method' => 'Method',
        'machine' => 'Machine',
        'material' => 'Material',
        'other' => 'Lainnya',
    ],

    /*
    |--------------------------------------------------------------------------
    | Manpower Stations (Laporan 2)
    |--------------------------------------------------------------------------
    */
    'manpower_stations' => [
        'input' => 'Input',
        'melting_screw' => 'Melting / Screw',
        'packing' => 'Packing',
        'other' => 'Lainnya',
    ],

    /*
    |--------------------------------------------------------------------------
    | Job Setup Standard Checklist Items (Laporan 5 — DI-F-P/PR/07/ASSY-013)
    |--------------------------------------------------------------------------
    */
    'setup_check_items' => [
        'raw_material' => 'Raw Material',
        'man_power' => 'Man Power',
        'sps' => 'Standar Proses Sheet (SPS)',
        'conveyor' => 'Conveyor',
        'rak_produksi' => 'Rak Produksi',
        'screw_driver' => 'Screw Driver',
        'ultrasonic_welding' => 'Ultrasonic Welding (Melting)',
        'insert_gun_pneumatic' => 'Insert Gun Pneumatic',
        'rivet_gun' => 'Rivet Gun',
        'drill_machine' => 'Drill Machine (Mesin Bor)',
        'hand_drill' => 'Hand Drill (Bor Tangan)',
        'dryer' => 'Dryer',
        'air_blow_gun' => 'Air Blow Gun (Semprotan Angin)',
        'air_hose' => 'Air Hose (Slang Angin)',
        'compressor' => 'Compressor',
        'jig' => 'Jig',
        'kuas' => 'Kuas',
        'pisau_cutter' => 'Pisau Cutter',
        'tang' => 'Tang',
        'palu' => 'Palu',
        'majun' => 'Majun',
        'cleaner' => 'Cleaner',
        'sarung_tangan' => 'Sarung Tangan',
    ],

    /*
    |--------------------------------------------------------------------------
    | Document Control Headers (For Print / ISO Export)
    |--------------------------------------------------------------------------
    */
    'documents' => [
        'daily_report' => [
            'no_dok' => 'DI-F-P/PR/07/ASSY-018',
            'rev' => '01',
            'tgl_berlaku' => '01-Mar-2026',
        ],
        'job_setup' => [
            'no_dok' => 'DI-F-P/PR/07/ASSY-013',
            'rev' => '01',
            'tgl_berlaku' => '28-Nov-2024',
        ],
    ],
];
