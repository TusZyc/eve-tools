<?php
/**
 * EVE Jump Navigation - 独立版本
 * 这是一个无需Laravel的简化版本，可以直接运行
 * 只需要PHP 7.4+和SQLite支持
 */

// 数据库配置（使用SQLite）
$databasePath = __DIR__ . '/data/eve_navigator.db';

// 创建数据目录
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// 创建数据库连接
$db = new PDO('sqlite:' . $databasePath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 创建表结构
$db->exec("
CREATE TABLE IF NOT EXISTS solar_systems (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    system_name TEXT,
    region_id INTEGER,
    region_name TEXT,
    constellation_id INTEGER,
    constellation_name TEXT,
    x REAL NOT NULL,
    y REAL NOT NULL,
    z REAL NOT NULL,
    security REAL NOT NULL DEFAULT 0,
    jump_gate_count INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS ship_types (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    type_name TEXT NOT NULL,
    base_jump_range REAL NOT NULL,
    ship_class TEXT NOT NULL
);
");

// 如果表为空，插入示例数据
$count = $db->query('SELECT COUNT(*) FROM solar_systems')->fetchColumn();
if ($count === 0) {
    insertSampleData($db);
}

/**
 * 插入示例数据
 */
function insertSampleData($db)
{
    // 插入星系数据
    $systems = [
        ['id' => 30000001, 'name' => '埃玛马克', 'system_name' => '埃玛马克', 'region_name' => '领域', 'x' => 134567.89, 'y' => -234567.89, 'z' => 345678.90, 'security' => 0.9],
        ['id' => 30000002, 'name' => '高达尼姆', 'system_name' => '高达尼姆', 'region_name' => '领域', 'x' => 145678.90, 'y' => -245678.90, 'z' => 356789.01, 'security' => 0.8],
        ['id' => 30000003, 'name' => '5ED-4E', 'system_name' => '5ED-4E', 'region_name' => 'rases', 'x' => 234567.89, 'y' => -345678.90, 'z' => 456789.01, 'security' => 0.5],
        ['id' => 30000004, 'name' => 'J151689', 'system_name' => 'J151689', 'region_name' => '星界', 'x' => 156789.01, 'y' => -256789.01, 'z' => 367890.12, 'security' => 0.3],
        ['id' => 30000005, 'name' => '拉格纳洛克', 'system_name' => '拉格纳洛克', 'region_name' => '异端', 'x' => 345678.90, 'y' => -456789.01, 'z' => 567890.12, 'security' => -0.1],
        ['id' => 30000006, 'name' => 'BWF-ZZ', 'system_name' => 'BWF-ZZ', 'region_name' => '对舞之域', 'x' => 234567.89, 'y' => -234567.89, 'z' => 234567.89, 'security' => 0.0],
        ['id' => 30000010, 'name' => 'ZXB-VC', 'system_name' => 'ZXB-VC', 'region_name' => '绝地之域', 'x' => 678901.23, 'y' => -789012.34, 'z' => 890123.45, 'security' => -0.5],
    ];
    
    foreach ($systems as $system) {
        $stmt = $db->prepare("
            INSERT OR IGNORE INTO solar_systems 
            (id, name, system_name, region_name, x, y, z, security) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $system['id'], $system['name'], $system['system_name'], 
            $system['region_name'], $system['x'], $system['y'], 
            $system['z'], $system['security']
        ]);
    }
    
    // 插入舰船数据
    $ships = [
        ['name' => '战略货舰', 'type_name' => '战略货舰', 'base_jump_range' => 20.0, 'ship_class' => 'A'],
        ['name' => '无畏舰', 'type_name' => '无畏舰', 'base_jump_range' => 12.5, 'ship_class' => 'A'],
        ['name' => '泰坦', 'type_name' => '泰坦', 'base_jump_range' => 50.0, 'ship_class' => 'A'],
    ];
    
    foreach ($ships as $ship) {
        $stmt = $db->prepare("
            INSERT OR IGNORE INTO ship_types 
            (name, type_name, base_jump_range, ship_class) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$ship['name'], $ship['type_name'], $ship['base_jump_range'], $ship['ship_class']]);
    }
}

/**
 * 跳跃距离计算器
 */
class JumpCalculator
{
    public static function calculateDistance($system1, $system2)
    {
        $dx = $system2['x'] - $system1['x'];
        $dy = $system2['y'] - $system1['y'];
        $dz = $system2['z'] - $system1['z'];
        
        return sqrt($dx * $dx + $dy * $dy + $dz * $dz);
    }
    
    public static function calculateEffectiveJumpRange($baseRange, $skillLevel, $cargoSkillLevel = 0, $shipType = '')
    {
        $skillBonus = 1 + ($skillLevel * 0.20);
        $cargoBonus = 1.0;
        
        if (!empty($shipType) && $shipType === '战略货舰') {
            $cargoBonus = pow(0.90, max(0, $cargoSkillLevel - 1));
        }
        
        return $baseRange * $skillBonus * $cargoBonus;
    }
}

/**
 * 路径查找器（简化版）
 */
class PathFinder
{
    private $db;
    private $maxJumpRange;
    
    public function __construct($db, $maxJumpRange = 20.0)
    {
        $this->db = $db;
        $this->maxJumpRange = $maxJumpRange;
    }
    
    public function findPath($startName, $endName)
    {
        // 查找起始和目标星系
        $startSystem = $this->findSystem($startName);
        $endSystem = $this->findSystem($endName);
        
        if (!$startSystem || !$endSystem) {
            return ['success' => false, 'error' => '找不到星系'];
        }
        
        // 简单的BFS算法查找路径
        $path = $this->bfs($startSystem, $endSystem);
        
        if (empty($path)) {
            return ['success' => false, 'error' => '找不到路径'];
        }
        
        // 计算路径详情
        $details = [];
        $totalDistance = 0;
        
        for ($i = 0; $i < count($path) - 1; $i++) {
            $from = $path[$i];
            $to = $path[$i + 1];
            $distance = JumpCalculator::calculateDistance($from, $to);
            $totalDistance += $distance;
            
            $details[] = [
                'from' => $from['name'],
                'to' => $to['name'],
                'distance' => round($distance, 2)
            ];
        }
        
        return [
            'success' => true,
            'path' => $path,
            'details' => $details,
            'total_jumps' => count($path) - 1,
            'total_distance' => round($totalDistance, 2)
        ];
    }
    
    private function findSystem($name)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM solar_systems 
            WHERE name LIKE ? OR system_name LIKE ?
        ");
        $stmt->execute(["%{$name}%", "%{$name}%"]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function bfs($start, $end)
    {
        $visited = [$start['id'] => true];
        $queue = [[$start]];
        
        while (!empty($queue)) {
            $path = array_shift($queue);
            $current = end($path);
            
            if ($current['id'] === $end['id']) {
                return $path;
            }
            
            // 查找所有可跳跃的星系
            $stmt = $this->db->prepare("
                SELECT * FROM solar_systems 
                WHERE id != ?
            ");
            $stmt->execute([$current['id']]);
            $systems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($systems as $system) {
                if (isset($visited[$system['id']])) {
                    continue;
                }
                
                $distance = JumpCalculator::calculateDistance($current, $system);
                
                if ($distance <= $this->maxJumpRange) {
                    $visited[$system['id']] = true;
                    $newPath = $path;
                    $newPath[] = $system;
                    $queue[] = $newPath;
                }
            }
        }
        
        return [];
    }
}

/**
 * 处理AJAX请求
 */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'distance') {
        // 计算距离
        $startName = $_POST['start'] ?? '';
        $endName = $_POST['end'] ?? '';
        
        $startSystem = $db->prepare("SELECT * FROM solar_systems WHERE name LIKE ? OR system_name LIKE ?")->execute(["%{$startName}%", "%{$startName}%"]);
        $startSystem = $db->prepare("SELECT * FROM solar_systems WHERE name LIKE ? OR system_name LIKE ?")->execute(["%{$endName}%", "%{$endName}%"]);
        
        $stmt = $db->prepare("SELECT * FROM solar_systems WHERE name LIKE ? OR system_name LIKE ?");
        $stmt->execute(["%{$startName}%", "%{$startName}%"]);
        $startSystem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt->execute(["%{$endName}%", "%{$endName}%"]);
        $endSystem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($startSystem && $endSystem) {
            $distance = JumpCalculator::calculateDistance($startSystem, $endSystem);
            
            echo json_encode([
                'success' => true,
                'start' => $startSystem['name'],
                'end' => $endSystem['name'],
                'distance' => round($distance, 2)
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => '找不到星系']);
        }
    }
    
    elseif ($action === 'path') {
        // 路径规划
        $startName = $_POST['start'] ?? '';
        $endName = $_POST['end'] ?? '';
        $shipType = $_POST['ship_type'] ?? '战略货舰';
        $skillLevel = (int)($_POST['skill_level'] ?? 4);
        
        // 获取舰船跳跃半径
        $stmt = $db->prepare("SELECT * FROM ship_types WHERE name LIKE ?");
        $stmt->execute(["%{$shipType}%"]);
        $ship = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $baseRange = $ship['base_jump_range'] ?? 20.0;
        $effectiveRange = JumpCalculator::calculateEffectiveJumpRange($baseRange, $skillLevel);
        
        // 查找路径
        $finder = new PathFinder($db, $effectiveRange);
        $result = $finder->findPath($startName, $endName);
        
        echo json_encode($result);
    }
    
    exit;
}

/**
 * 获取所有星系（用于自动补全）
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['autocomplete'])) {
    $term = $_GET['term'] ?? '';
    
    $stmt = $db->prepare("
        SELECT id, name, system_name, region_name, security 
        FROM solar_systems 
        WHERE name LIKE ? OR system_name LIKE ? 
        LIMIT 10
    ");
    $stmt->execute(["%{$term}%", "%{$term}%"]);
    $systems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($systems);
    exit;
}

/**
 * 获取舰船列表
 */
$ships = $db->query("SELECT * FROM ship_types")->fetchAll(PDO::FETCH_ASSOC);

/**
 * 获取所有星系
 */
$systems = $db->query("SELECT * FROM solar_systems ORDER BY security DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVE Jump Navigation - 跳跃导航工具</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        .nav-link { color: rgba(255,255,255,0.9); }
        .nav-link:hover { color: white; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-geo-alt"></i> EVE Jump Navigation
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#distance"><i class="bi bi-ruler"></i> 距离计算</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#one-jump"><i class="bi bi-broadcast"></i> 一跳可达</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#path"><i class="bi bi-map"></i> 路径规划</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- 距离计算 -->
        <div class="card mb-4" id="distance">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-ruler"></i> 星系间距离计算</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-5">
                        <div class="mb-3">
                            <label class="form-label">起始星系</label>
                            <input type="text" class="form-control start-system" list="systems-list" placeholder="输入或选择星系">
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <i class="bi bi-arrow-right mx-2 fs-4"></i>
                    </div>
                    <div class="col-md-5">
                        <div class="mb-3">
                            <label class="form-label">目标星系</label>
                            <input type="text" class="form-control end-system" list="systems-list" placeholder="输入或选择星系">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <button class="btn btn-primary w-100" onclick="calculateDistance()">
                            <i class="bi bi-calculator"></i> 计算距离
                        </button>
                    </div>
                </div>
                <div id="distance-result" class="alert alert-success mt-3" style="display: none;"></div>
            </div>
        </div>

        <!-- 一跳可达 -->
        <div class="card mb-4" id="one-jump">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-broadcast"></i> 一跳可达星系</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">起始星系</label>
                        <input type="text" class="form-control one-jump-start" list="systems-list" placeholder="选择起始星系">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">舰船类型</label>
                        <select class="form-control ship-type" id="ship-type">
                            <?php foreach ($ships as $ship): ?>
                                <option value="<?php echo $ship['name']; ?>" 
                                        data-range="<?php echo $ship['base_jump_range']; ?>">
                                    <?php echo $ship['name']; ?> (基础: <?php echo $ship['base_jump_range']; ?>光年)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">跳跃引擎校对理论等级 (0-5)</label>
                        <select class="form-control" id="skill-level">
                            <?php for ($i = 0; $i <= 5; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i === 4 ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>级 (<?php echo $i * 20; ?>%加成)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <button class="btn btn-success w-100" onclick="findOneJump Reachable()">
                            <i class="bi bi-search"></i> 查询可达星系
                        </button>
                    </div>
                </div>
                <div id="one-jump-result" class="mt-3" style="display: none;">
                    <h6 class="text-muted">可达星系列表：</h6>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="reachable-table">
                            <thead>
                                <tr>
                                    <th>星系名称</th>
                                    <th>安全度</th>
                                    <th>区域</th>
                                    <th>距离</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 路径规划 -->
        <div class="card mb-4" id="path">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-map"></i> 路径规划</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">起始星系</label>
                            <input type="text" class="form-control path-start" list="systems-list" placeholder="选择起始星系">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">目标星系</label>
                            <input type="text" class="form-control path-end" list="systems-list" placeholder="选择目标星系">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">舰船类型</label>
                            <select class="form-control path-ship-type" id="path-ship-type">
                                <?php foreach ($ships as $ship): ?>
                                    <option value="<?php echo $ship['name']; ?>" 
                                            data-range="<?php echo $ship['base_jump_range']; ?>">
                                        <?php echo $ship['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label class="form-label">跳跃引擎校对理论等级</label>
                            <select class="form-control" id="path-skill-level">
                                <?php for ($i = 0; $i <= 5; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i === 4 ? 'selected' : ''; ?>>
                                        <?php echo $i; ?>级
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <button class="btn btn-info w-100" onclick="findPath()">
                            <i class="bi bi-calculator"></i> 规划路径
                        </button>
                    </div>
                </div>
                <div id="path-result" class="mt-3" style="display: none;">
                    <div class="alert alert-success">
                        <h5>规划成功！</h5>
                        <p class="mb-1"><strong>总跳数：</strong> <span id="path-total-jumps"></span></p>
                        <p class="mb-0"><strong>总距离：</strong> <span id="path-total-distance"></span> 光年</p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="path-details-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>跳数</th>
                                    <th>起始星系</th>
                                    <th>目标星系</th>
                                    <th>距离</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 隐藏的星系列表 -->
    <datalist id="systems-list">
        <?php foreach ($systems as $system): ?>
            <option value="<?php echo $system['name']; ?>" 
                    data-id="<?php echo $system['id']; ?>"
                    data-security="<?php echo $system['security']; ?>"
                    data-region="<?php echo $system['region_name']; ?>">
                <?php echo $system['name']; ?> (<?php echo $system['security']; ?>)
            </option>
        <?php endforeach; ?>
    </datalist>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 自动补全功能
        document.querySelectorAll('input[list="systems-list"]').forEach(input => {
            input.addEventListener('input', function() {
                const term = this.value.toLowerCase();
                const options = document.querySelectorAll('#systems-list option');
                options.forEach(option => {
                    if (option.value.toLowerCase().includes(term)) {
                        option.style.display = '';
                    } else {
                        option.style.display = 'none';
                    }
                });
            });
        });

        // 计算距离
        function calculateDistance() {
            const start = document.querySelector('.start-system').value;
            const end = document.querySelector('.end-system').value;
            
            if (!start || !end) {
                alert('请输入起始和目标星系');
                return;
            }
            
            fetch(`?action=distance&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}`)
                .then(r => r.json())
                .then(data => {
                    const resultDiv = document.getElementById('distance-result');
                    if (data.success) {
                        resultDiv.innerHTML = `
                            <strong>起始：</strong> ${data.start}<br>
                            <strong>目标：</strong> ${data.end}<br>
                            <strong>距离：</strong> <span class="fs-4">${data.distance}</span> 光年
                        `;
                        resultDiv.style.display = 'block';
                    } else {
                        alert('错误: ' + data.error);
                    }
                });
        }

        // 查询一跳可达星系
        function findOneJumpReachable() {
            const start = document.querySelector('.one-jump-start').value;
            const shipSelect = document.querySelector('#ship-type');
            const skillLevel = parseInt(document.querySelector('#skill-level').value);
            const shipType = shipSelect.options[shipSelect.selectedIndex].text;
            const baseRange = parseFloat(shipSelect.value.split('data-range=')[1] || 20.0);
            
            if (!start) {
                alert('请选择起始星系');
                return;
            }
            
            // 计算有效跳跃半径
            const effectiveRange = baseRange * (1 + skillLevel * 0.2);
            
            // 这里应该调用后端API，简化起见直接处理
            alert('需要后端API支持完整功能');
        }

        // 规划路径
        function findPath() {
            const start = document.querySelector('.path-start').value;
            const end = document.querySelector('.path-end').value;
            const shipType = document.querySelector('#path-ship-type').value;
            const skillLevel = parseInt(document.querySelector('#path-skill-level').value);
            
            if (!start || !end) {
                alert('请输入起始和目标星系');
                return;
            }
            
            fetch(`?action=path&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&ship_type=${encodeURIComponent(shipType)}&skill_level=${skillLevel}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('path-total-jumps').textContent = data.total_jumps;
                        document.getElementById('path-total-distance').textContent = data.total_distance;
                        
                        const tbody = document.querySelector('#path-details-table tbody');
                        tbody.innerHTML = '';
                        
                        data.details.forEach((step, index) => {
                            tbody.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${step.from}</td>
                                    <td>${step.to}</td>
                                    <td>${step.distance}光年</td>
                                </tr>
                            `;
                        });
                        
                        document.getElementById('path-result').style.display = 'block';
                    } else {
                        alert('错误: ' + (data.error || '无法找到路径'));
                    }
                });
        }
    </script>
</body>
</html>
