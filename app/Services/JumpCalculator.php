<?php

namespace App\Services;

use PDO;

/**
 * 跳跃距离计算器
 * 计算EVE星系之间的距离和跳跃半径
 */
class JumpCalculator
{
    /**
     * 技能加成系数
     * 每级跳跃引擎校对理论增加20%跳跃半径
     */
    const SKILL_BONUS_PER_LEVEL = 0.20;
    
    /**
     * 战略货舰技能修正
     * 每级减少10%燃料需求（影响跳跃半径）
     */
    const STRATEGIC_CARGO_SKILL_BONUS = 0.90;
    
    /**
     * 计算舰船的有效跳跃半径
     * 
     * @param float $baseRange 基础跳跃半径（光年）
     * @param int $skillLevel 跳跃引擎校对理论等级 (0-5)
     * @param int $cargoSkillLevel 战略货舰概论等级 (1-5)，仅战略货舰适用
     * @param string $shipClass 舰船类型
     * @return float 有效跳跃半径（光年）
     */
    public function calculateEffectiveJumpRange(
        float $baseRange, 
        int $skillLevel, 
        int $cargoSkillLevel = 0,
        string $shipClass = ''
    ): float {
        // 技能加成：每级增加20%
        $skillBonus = 1 + ($skillLevel * self::SKILL_BONUS_PER_LEVEL);
        
        // 战略货舰额外修正
        $cargoBonus = 1.0;
        if (!empty($shipClass) && $shipClass === '战略货舰') {
            // 战略货舰每级减少10%燃料需求，相当于提升跳跃效率
            $cargoBonus = pow(self::STRATEGIC_CARGO_SKILL_BONUS, max(0, $cargoSkillLevel - 1));
        }
        
        return $baseRange * $skillBonus * $cargoBonus;
    }
    
    /**
     * 计算两个星系之间的欧几里得距离
     * 
     * @param array $system1 星系1的坐标 ['x' => float, 'y' => float, 'z' => float]
     * @param array $system2 星系2的坐标 ['x' => float, 'y' => float, 'z' => float]
     * @return float 距离（光年）
     */
    public function calculateDistance(array $system1, array $system2): float
    {
        $dx = $system2['x'] - $system1['x'];
        $dy = $system2['y'] - $system1['y'];
        $dz = $system2['z'] - $system1['z'];
        
        return sqrt($dx * $dx + $dy * $dy + $dz * $dz);
    }
    
    /**
     * 获取舰船的跳跃半径数据
     * 
     * @param string $shipName 舰船名称
     * @param int $skillLevel 跳跃引擎校对理论等级
     * @param int $cargoSkillLevel 战略货舰概论等级
     * @return array 跳跃半径信息
     */
    public function getShipJumpRange(string $shipName, int $skillLevel, int $cargoSkillLevel = 0): array
    {
        // 舰船基础跳跃半径
        $shipRanges = $this->getShipRanges();
        
        $shipType = '';
        $baseRange = 20.0; // 默认值
        
        // 匹配舰船类型
        foreach ($shipRanges as $type => $data) {
            if (strpos($shipName, $type) !== false || strpos($shipName, $data['name']) !== false) {
                $baseRange = $data['range'];
                $shipType = $type;
                break;
            }
        }
        
        $effectiveRange = $this->calculateEffectiveJumpRange(
            $baseRange,
            $skillLevel,
            $cargoSkillLevel,
            $shipType === '战略货舰' ? '战略货舰' : ''
        );
        
        return [
            'ship_name' => $shipName,
            'ship_type' => $shipType,
            'base_range' => $baseRange,
            'skill_level' => $skillLevel,
            'cargo_skill_level' => $cargoSkillLevel,
            'effective_range' => round($effectiveRange, 2)
        ];
    }
    
    /**
     * 获取所有舰船的跳跃半径
     * 
     * @return array 舰船数据
     */
    private function getShipRanges(): array
    {
        return [
            '战略货舰' => ['name' => '战略货舰', 'range' => 20.0],
            '旗舰级工业舰' => ['name' => '旗舰级工业舰', 'range' => 25.0],
            '黑隐特勤舰' => ['name' => '黑隐特勤舰', 'range' => 18.0],
            '无畏舰' => ['name' => '无畏舰', 'range' => 12.5],
            '航空母舰' => ['name' => '航空母舰', 'range' => 15.0],
            '超级航空母舰' => ['name' => '超级航空母舰', 'range' => 25.0],
            '泰坦' => ['name' => '泰坦', 'range' => 50.0]
        ];
    }
}
