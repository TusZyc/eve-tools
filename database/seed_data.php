<?php

/**
 * EVE Jump Navigator - 数据配置文件
 * 这个文件包含示例星系数据（JSON格式）
 */

return [
    'version' => 'v26.2.3',
    'generated_at' => '2026-03-15',
    'solar_systems' => [
        [
            'id' => 30000001,
            'name' => '埃玛马克',
            'system_name' => '埃玛马克',
            'region_id' => 10000001,
            'region_name' => '领域',
            'constellation_id' => 20000001,
            'constellation_name' => '领域',
            'x' => 134567.89,
            'y' => -234567.89,
            'z' => 345678.90,
            'security' => 0.9,
            'jump_gate_count' => 2
        ],
        [
            'id' => 30000002,
            'name' => '高达尼姆',
            'system_name' => '高达尼姆',
            'region_id' => 10000001,
            'region_name' => '领域',
            'constellation_id' => 20000001,
            'constellation_name' => '领域',
            'x' => 145678.90,
            'y' => -245678.90,
            'z' => 356789.01,
            'security' => 0.8,
            'jump_gate_count' => 3
        ],
        [
            'id' => 30000003,
            'name' => '5ED-4E',
            'system_name' => '5ED-4E',
            'region_id' => 10000002,
            'region_name' => 'rases',
            'constellation_id' => 20000002,
            'constellation_name' => 'rases',
            'x' => 234567.89,
            'y' => -345678.90,
            'z' => 456789.01,
            'security' => 0.5,
            'jump_gate_count' => 1
        ],
        [
            'id' => 30000004,
            'name' => 'J151689',
            'system_name' => 'J151689',
            'region_id' => 10000003,
            'region_name' => '星界',
            'constellation_id' => 20000003,
            'constellation_name' => '星界',
            'x' => 156789.01,
            'y' => -256789.01,
            'z' => 367890.12,
            'security' => 0.3,
            'jump_gate_count' => 0
        ],
        [
            'id' => 30000005,
            'name' => '拉格纳洛克',
            'system_name' => '拉格纳洛克',
            'region_id' => 10000004,
            'region_name' => '异端',
            'constellation_id' => 20000004,
            'constellation_name' => '异端',
            'x' => 345678.90,
            'y' => -456789.01,
            'z' => 567890.12,
            'security' => -0.1,
            'jump_gate_count' => 1
        ],
        [
            'id' => 30000006,
            'name' => 'BWF-ZZ',
            'system_name' => 'BWF-ZZ',
            'region_id' => 10000005,
            'region_name' => '对舞之域',
            'constellation_id' => 20000005,
            'constellation_name' => 'BWF-ZZ',
            'x' => 234567.89,
            'y' => -234567.89,
            'z' => 234567.89,
            'security' => 0.0,
            'jump_gate_count' => 5
        ],
        [
            'id' => 30000007,
            'name' => 'Q-TBHW',
            'system_name' => 'Q-TBHW',
            'region_id' => 10000005,
            'region_name' => '对舞之域',
            'constellation_id' => 20000005,
            'constellation_name' => 'Q-TBHW',
            'x' => 245678.90,
            'y' => -245678.90,
            'z' => 245678.90,
            'security' => 0.0,
            'jump_gate_count' => 4
        ],
        [
            'id' => 30000008,
            'name' => ' calwh',
            'system_name' => ' calwh',
            'region_id' => 10000006,
            'region_name' => '智谷',
            'constellation_id' => 20000006,
            'constellation_name' => ' calwh',
            'x' => 456789.01,
            'y' => -567890.12,
            'z' => 678901.23,
            'security' => 0.4,
            'jump_gate_count' => 2
        ],
        [
            'id' => 30000009,
            'name' => 'Hells Tank',
            'system_name' => 'Hells Tank',
            'region_id' => 10000007,
            'region_name' => '屠宰场',
            'constellation_id' => 20000007,
            'constellation_name' => 'Hells Tank',
            'x' => 567890.12,
            'y' => -678901.23,
            'z' => 789012.34,
            'security' => 0.1,
            'jump_gate_count' => 1
        ],
        [
            'id' => 30000010,
            'name' => 'ZXB-VC',
            'system_name' => 'ZXB-VC',
            'region_id' => 10000008,
            'region_name' => '绝地之域',
            'constellation_id' => 20000008,
            'constellation_name' => 'ZXB-VC',
            'x' => 678901.23,
            'y' => -789012.34,
            'z' => 890123.45,
            'security' => -0.5,
            'jump_gate_count' => 2
        ]
    ],
    'stargates' => [
        [
            'id' => 1,
            'from_system_id' => 30000001,
            'to_system_id' => 30000002
        ],
        [
            'id' => 2,
            'from_system_id' => 30000002,
            'to_system_id' => 30000003
        ],
        [
            'id' => 3,
            'from_system_id' => 30000001,
            'to_system_id' => 30000003
        ],
        [
            'id' => 4,
            'from_system_id' => 30000002,
            'to_system_id' => 30000004
        ],
        [
            'id' => 5,
            'from_system_id' => 30000003,
            'to_system_id' => 30000005
        ],
        [
            'id' => 6,
            'from_system_id' => 30000006,
            'to_system_id' => 30000007
        ],
        [
            'id' => 7,
            'from_system_id' => 30000007,
            'to_system_id' => 30000001
        ],
        [
            'id' => 8,
            'from_system_id' => 30000008,
            'to_system_id' => 30000009
        ],
        [
            'id' => 9,
            'from_system_id' => 30000009,
            'to_system_id' => 30000010
        ],
        [
            'id' => 10,
            'from_system_id' => 30000006,
            'to_system_id' => 30000008
        ]
    ]
];
