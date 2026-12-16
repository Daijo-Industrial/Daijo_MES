<?php

return [
    'hierarchy' => [
        'WORKSHOP' => ['WORKSHOP'],
        'WAREHOUSE' => ['WAREHOUSE'],
        'OPERATOR' => ['OPERATOR'],
        'PE' => ['PE'],
        'STORE' => ['STORE'],
        'PPIC' => ['PPIC'],
        'MAINTENANCE' => ['MAINTENANCE'],
        'MOULD-MAINTENANCE-LEADER' => ['MOULD-MAINTENANCE-LEADER', 'MAINTENANCE'],
        'ASSEMBLYPROCESS' => ['ASSEMBLYPROCESS'],
        'BUSINESS' => ['BUSINESS'],
        'PRODUCTION' => ['PRODUCTION'],
        'QUALITY' => ['QUALITY'],
        'CHECKER' => ['CHECKER'],
        'LEADER' => ['LEADER'],
        'SUPERVISOR' => ['SUPERVISOR'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Signature Role Mapping
    |--------------------------------------------------------------------------
    |
    | Configurable mapping defining which user roles are permitted to sign
    | each signature slot/step across MES domains.
    |
    | For Second Process Daily Reports:
    |   - 'checker': Initial report submitter / operator
    |   - 'leader': Production team leader
    |   - 'pqc': Quality control lane inspector (optional)
    |   - 'acknowledged': Production supervisor / section head
    |
    | Note: Superusers (users.is_superuser = true) always possess universal signing permission.
    |
    */
    'signature_mapping' => [
        'second_process' => [
            'checker' => ['CHECKER'],
            'leader' => ['LEADER'],
            'pqc' => ['QUALITY'],
            'acknowledged' => ['SUPERVISOR'],
        ],
        'first_piece' => [
            'prepared' => ['OPERATOR', 'CHECKER'],
            'checked' => ['QUALITY'],
            'approved' => ['QUALITY', 'LEADER'],
        ],
        'mould_checklist' => [
            'issued_by' => ['MOULD-MAINTENANCE-LEADER', 'MAINTENANCE', 'WORKSHOP', 'OPERATOR'],
            'checked_by' => ['MOULD-MAINTENANCE-LEADER', 'LEADER', 'SUPERVISOR'],
        ],
    ],
];
