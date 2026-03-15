<?php

namespace App\Services;

use PDO;

/**
 * 路径查找器
 * 使用A*算法查找星系之间的最优路径
 */
class PathFinder
{
    /**
     * 数据库连接
     */
    private PDO $db;
    
    /**
     * 最大跳跃半径
     */
    private float $maxJumpRange;
    
    /**
     * 是否排除低安区
     */
    private bool $excludeLowSec = false;
    
    /**
     * 是否优先使用星门
     */
    private bool $preferStargates = false;
    
    /**
     * 构造函数
     * 
     * @param PDO $db 数据库连接
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }
    
    /**
     * 设置路径搜索参数
     * 
     * @param float $maxJumpRange 最大跳跃半径
     * @param bool $excludeLowSec 是否排除低安区
     * @param bool $preferStargates 是否优先使用星门
     * @return self
     */
    public function setOptions(
        float $maxJumpRange, 
        bool $excludeLowSec = false, 
        bool $preferStargates = false
    ): self {
        $this->maxJumpRange = $maxJumpRange;
        $this->excludeLowSec = $excludeLowSec;
        $this->preferStargates = $preferStargates;
        
        return $this;
    }
    
    /**
     * 使用A*算法查找路径
     * 
     * @param int $startSystemId 起始星系ID
     * @param int $endSystemId 目标星系ID
     * @return array 路径信息
     */
    public function findPath(int $startSystemId, int $endSystemId): array
    {
        // 获取起始和目标星系信息
        $startSystem = $this->getSystem($startSystemId);
        $endSystem = $this->getSystem($endSystemId);
        
        if (!$startSystem || !$endSystem) {
            return [
                'success' => false,
                'error' => '找不到起始或目标星系',
                'path' => []
            ];
        }
        
        // A*算法实现
        $openSet = [$startSystemId];
        $closedSet = [];
        $cameFrom = [];
        $gScore = [$startSystemId => 0];
        $fScore = [$startSystemId => $this->heuristic($startSystem, $endSystem)];
        
        while (!empty($openSet)) {
            // 找到fScore最小的节点
            $currentId = $this->getMinFScore($openSet, $fScore);
            
            if ($currentId === $endSystemId) {
                // 找到路径，重构路径
                $path = $this->reconstructPath($cameFrom, $endSystemId);
                
                return [
                    'success' => true,
                    'start' => $startSystem,
                    'end' => $endSystem,
                    'path' => $path,
                    'total_jumps' => count($path) - 1,
                    'total_distance' => $this->calculateTotalDistance($path)
                ];
            }
            
            // 从开放集移除
            $key = array_search($currentId, $openSet);
            if ($key !== false) {
                unset($openSet[$key]);
            }
            $openSet = array_values($openSet);
            
            // 加入关闭集
            $closedSet[] = $currentId;
            
            // 获取邻居节点
            $neighbors = $this->getNeighbors($currentId);
            
            foreach ($neighbors as $neighborId) {
                // 如果在关闭集中，跳过
                if (in_array($neighborId, $closedSet)) {
                    continue;
                }
                
                // 如果需要排除低安区
                if ($this->excludeLowSec) {
                    $neighborSystem = $this->getSystem($neighborId);
                    if ($neighborSystem && $neighborSystem['security'] < 0.5) {
                        continue;
                    }
                }
                
                // 计算 tentative gScore
                $currentSystem = $this->getSystem($currentId);
                $neighborSystem = $this->getSystem($neighborId);
                
                $distance = $this->calculateDistance($currentSystem, $neighborSystem);
                $tentativeGScore = $gScore[$currentId] + $distance;
                
                // 检查是否找到更好的路径
                if (!isset($gScore[$neighborId]) || $tentativeGScore < $gScore[$neighborId]) {
                    $cameFrom[$neighborId] = $currentId;
                    $gScore[$neighborId] = $tentativeGScore;
                    $fScore[$neighborId] = $tentativeGScore + $this->heuristic($neighborSystem, $endSystem);
                    
                    // 如果不在开放集中，加入
                    if (!in_array($neighborId, $openSet)) {
                        $openSet[] = $neighborId;
                    }
                }
            }
        }
        
        // 没有找到路径
        return [
            'success' => false,
            'error' => '找不到从 ' . $startSystem['name'] . ' 到 ' . $endSystem['name'] . ' 的路径',
            'path' => []
        ];
    }
    
    /**
     * 获取星系的邻居节点（可跳跃的星系）
     * 
     * @param int $systemId 星系ID
     * @return array 邻居星系ID列表
     */
    private function getNeighbors(int $systemId): array
    {
        $query = "
            SELECT s2.id 
            FROM solar_systems s1
            JOIN solar_systems s2 ON (
                (s2.x - s1.x) * (s2.x - s1.x) + 
                (s2.y - s1.y) * (s2.y - s1.y) + 
                (s2.z - s1.z) * (s2.z - s1.z)
            ) <= ?
            AND s2.id != s1.id
            WHERE s1.id = ?
        ";
        
        if ($this->preferStargates) {
            // 优先考虑星门连接
            $query = "
                (SELECT to_system_id as id FROM stargates WHERE from_system_id = ?)
                UNION
                (SELECT from_system_id as id FROM stargates WHERE to_system_id = ?)
                UNION
                (SELECT s2.id FROM solar_systems s1
                 JOIN solar_systems s2 ON (
                    (s2.x - s1.x) * (s2.x - s1.x) + 
                    (s2.y - s1.y) * (s2.y - s1.y) + 
                    (s2.z - s1.z) * (s2.z - s1.z)
                 ) <= ? * ?
                 AND s2.id != s1.id
                 WHERE s1.id = ?)
            ";
            
            $stmt = $this->db->prepare($query);
            $rangeSquared = $this->maxJumpRange * $this->maxJumpRange;
            $stmt->execute([$systemId, $systemId, $rangeSquared, $rangeSquared, $systemId]);
        } else {
            $stmt = $this->db->prepare($query);
            $rangeSquared = $this->maxJumpRange * $this->maxJumpRange;
            $stmt->execute([$rangeSquared, $systemId]);
        }
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * A*启发函数：估算距离
     * 
     * @param array $current 当前星系
     * @param array $target 目标星系
     * @return float 估算距离
     */
    private function heuristic(array $current, array $target): float
    {
        return $this->calculateDistance($current, $target);
    }
    
    /**
     * 重构路径
     * 
     * @param array $cameFrom 前驱节点
     * @param int $endId 目标节点
     * @return array 路径
     */
    private function reconstructPath(array $cameFrom, int $endId): array
    {
        $path = [$endId];
        $current = $endId;
        
        while (isset($cameFrom[$current])) {
            $current = $cameFrom[$current];
            array_unshift($path, $current);
        }
        
        return $path;
    }
    
    /**
     * 获取最小fScore的节点
     * 
     * @param array $openSet 开放集
     * @param array $fScore fScore数组
     * @return int 节点ID
     */
    private function getMinFScore(array $openSet, array $fScore): int
    {
        $minId = null;
        $minValue = PHP_INT_MAX;
        
        foreach ($openSet as $id) {
            if (isset($fScore[$id]) && $fScore[$id] < $minValue) {
                $minValue = $fScore[$id];
                $minId = $id;
            }
        }
        
        return $minId;
    }
    
    /**
     * 获取星系信息
     * 
     * @param int $id 星系ID
     * @return array|null 星系信息
     */
    private function getSystem(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM solar_systems WHERE id = ?");
        $stmt->execute([$id]);
        $system = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $system ? $system : null;
    }
    
    /**
     * 计算两个星系之间的距离
     * 
     * @param array $system1 星系1
     * @param array $system2 星系2
     * @return float 距离
     */
    private function calculateDistance(array $system1, array $system2): float
    {
        $dx = $system2['x'] - $system1['x'];
        $dy = $system2['y'] - $system1['y'];
        $dz = $system2['z'] - $system1['z'];
        
        return sqrt($dx * $dx + $dy * $dy + $dz * $dz);
    }
    
    /**
     * 计算路径总距离
     * 
     * @param array $path 路径
     * @return float 总距离
     */
    private function calculateTotalDistance(array $path): float
    {
        $totalDistance = 0;
        
        for ($i = 0; $i < count($path) - 1; $i++) {
            $current = $this->getSystem($path[$i]);
            $next = $this->getSystem($path[$i + 1]);
            
            if ($current && $next) {
                $totalDistance += $this->calculateDistance($current, $next);
            }
        }
        
        return round($totalDistance, 2);
    }
    
    /**
     * 获取路径的详细信息
     * 
     * @param array $path 路径
     * @return array 带详细信息的路径
     */
    public function getPathDetails(array $path): array
    {
        $details = [];
        
        for ($i = 0; $i < count($path) - 1; $i++) {
            $from = $this->getSystem($path[$i]);
            $to = $this->getSystem($path[$i + 1]);
            
            if ($from && $to) {
                $distance = $this->calculateDistance($from, $to);
                
                $details[] = [
                    'from' => $from,
                    'to' => $to,
                    'distance' => round($distance, 2)
                ];
            }
        }
        
        return $details;
    }
}
