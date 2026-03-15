<?php

namespace App\Http\Controllers\Navigator;

use App\Http\Controllers\Controller;
use App\Services\JumpCalculator;
use App\Services\PathFinder;
use PDO;
use Illuminate\Http\Request;

/**
 * 星系间距离控制器
 * 计算两个星系之间的距离
 */
class DistanceController extends Controller
{
    protected PDO $db;
    protected JumpCalculator $calculator;
    
    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->calculator = new JumpCalculator();
    }
    
    /**
     * 显示距离计算器页面
     */
    public function index()
    {
        return view('navigator.distance');
    }
    
    /**
     * 计算距离
     */
    public function calculate(Request $request)
    {
        $startName = $request->input('start');
        $endName = $request->input('end');
        
        // 查询星系
        $stmt = $this->db->prepare("
            SELECT * FROM solar_systems 
            WHERE name LIKE ? OR system_name LIKE ?
        ");
        $stmt->execute(["%{$startName}%", "%{$startName}%"]);
        $startSystem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt->execute(["%{$endName}%", "%{$endName}%"]);
        $endSystem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$startSystem || !$endSystem) {
            return response()->json([
                'success' => false,
                'error' => '找不到星系'
            ]);
        }
        
        // 计算距离
        $distance = $this->calculator->calculateDistance($startSystem, $endSystem);
        
        return response()->json([
            'success' => true,
            'start' => $startSystem['name'],
            'end' => $endSystem['name'],
            'distance' => round($distance, 2),
            'coordinates' => [
                'start' => [$startSystem['x'], $startSystem['y'], $startSystem['z']],
                'end' => [$endSystem['x'], $endSystem['y'], $endSystem['z']]
            ]
        ]);
    }
}
