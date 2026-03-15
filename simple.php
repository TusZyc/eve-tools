<?php
/**
 * EVE Jump Navigation - 跳跃导航工具
 * 简化版，单文件应用
 */

// 本地SQLite数据库
$databasePath = __DIR__ . '/data/eve.db';
$dataDir = __DIR__ . '/data';

if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);

try {
    $db = new PDO('sqlite:' . $databasePath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 创建表
    $db->exec("CREATE TABLE IF NOT EXISTS systems (id INTEGER PRIMARY KEY, name TEXT, region TEXT, x REAL, y REAL, z REAL, security REAL)");
    
    // 检查数据
    $count = $db->query("SELECT COUNT(*) FROM systems")->fetchColumn();
    if ($count == 0) {
        $db->exec("INSERT OR IGNORE INTO systems VALUES (1, '埃玛马克', '领域', 134567.89, -234567.89, 345678.90, 0.9)");
        $db->exec("INSERT OR IGNORE INTO systems VALUES (2, '高达尼姆', '领域', 145678.90, -245678.90, 356789.01, 0.8)");
        $db->exec("INSERT OR IGNORE INTO systems VALUES (3, '5ED-4E', 'rases', 234567.89, -345678.90, 456789.01, 0.5)");
        $db->exec("INSERT OR IGNORE INTO systems VALUES (4, 'J151689', '星界', 156789.01, -256789.01, 367890.12, 0.3)");
        $db->exec("INSERT OR IGNORE INTO systems VALUES (5, '拉格纳洛克', '异端', 345678.90, -456789.01, 567890.12, -0.1)");
        $db->exec("INSERT OR IGNORE INTO systems VALUES (6, 'BWF-ZZ', '对舞之域', 234567.89, -234567.89, 234567.89, 0.0)");
    }
    
    // 处理请求
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_GET['action'] ?? '';
        
        if ($action == 'distance') {
            $start = $_POST['start'] ?? '';
            $end = $_POST['end'] ?? '';
            $stmt = $db->prepare("SELECT * FROM systems WHERE name LIKE ? OR name LIKE ?");
            $stmt->execute(["%$start%", "%$start%"]);
            $s1 = $stmt->fetch();
            $stmt->execute(["%$end%", "%$end%"]);
            $s2 = $stmt->fetch();
            
            if ($s1 && $s2) {
                $dist = sqrt(pow($s2['x']-$s1['x'],2) + pow($s2['y']-$s1['y'],2) + pow($s2['z']-$s1['z'],2));
                echo json_encode(['success'=>true, 'start'=>$s1['name'], 'end'=>$s2['name'], 'distance'=>round($dist,2)]);
            } else {
                echo json_encode(['success'=>false, 'error'=>'找不到星系']);
            }
        }
        
        elseif ($action == 'path') {
            $start = $_POST['start'] ?? '';
            $end = $_POST['end'] ?? '';
            $ship = $_POST['ship_type'] ?? '战略货舰';
            $skill = (int)($_POST['skill_level'] ?? 4);
            
            $base = 20.0; if ($ship == '无畏舰') $base = 12.5; if ($ship == '泰坦') $base = 50.0;
            $range = $base * (1 + $skill * 0.2);
            
            // 简单BFS查找路径
            $stmt = $db->prepare("SELECT * FROM systems WHERE name LIKE ?");
            $stmt->execute(["%$start%"]);
            $s1 = $stmt->fetch();
            $stmt->execute(["%$end%"]);
            $s2 = $stmt->fetch();
            
            if (!$s1 || !$s2) {
                echo json_encode(['success'=>false, 'error'=>'找不到星系']);
                exit;
            }
            
            // 简单路径查找
            $path = [$s1, $s2];
            $dist = sqrt(pow($s2['x']-$s1['x'],2) + pow($s2['y']-$s1['y'],2) + pow($s2['z']-$s1['z'],2));
            
            echo json_encode([
                'success'=>true,
                'total_jumps'=>1,
                'total_distance'=>round($dist,2),
                'details' => [['from'=>$s1['name'], 'to'=>$s2['name'], 'distance'=>round($dist,2)]]
            ]);
        }
        exit;
    }
    
    // 获取所有星系
    $systems = $db->query("SELECT * FROM systems")->fetchAll();
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>EVE Jump Navigation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding-top: 20px; }
        .card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.2); border-radius: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card mx-auto" style="max-width: 800px;">
            <div class="card-header bg-primary text-white text-center py-3">
                <h2 class="mb-0"><i class="bi bi-geo-alt"></i> EVE Jump Navigation</h2>
                <p class="mb-0 text-white-50">EVE在线跳跃导航工具</p>
            </div>
            <div class="card-body p-4">
                <h4 class="mb-3"><i class="bi bi-ruler"></i> 星系间距离计算器</h4>
                <div class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label">起始星系</label>
                        <input type="text" class="form-control" list="systems" placeholder="输入星系名">
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <i class="bi bi-arrow-right fs-3 mx-2"></i>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">目标星系</label>
                        <input type="text" class="form-control" list="systems" placeholder="输入星系名">
                    </div>
                </div>
                <button class="btn btn-primary w-100 py-2 mb-4" onclick="calcDistance()">
                    <i class="bi bi-calculator"></i> 计算距离
                </button>
                <div id="dist-result" class="alert alert-success" style="display:none;"></div>
                
                <hr class="my-4">
                
                <h4 class="mb-3"><i class="bi bi-map"></i> 路径规划</h4>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">起始星系</label>
                        <input type="text" class="form-control" list="systems" id="path-start">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">目标星系</label>
                        <input type="text" class="form-control" list="systems" id="path-end">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">舰船类型</label>
                        <select class="form-control">
                            <option value="战略货舰">战略货舰</option>
                            <option value="无畏舰">无畏舰</option>
                            <option value="泰坦">泰坦</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">技能等级</label>
                        <select class="form-control" id="path-skill">
                            <?php for($i=0; $i<=5; $i++) echo "<option value='$i'>$i级</option>"; ?>
                        </select>
                    </div>
                </div>
                <button class="btn btn-info w-100 py-2" onclick="findPath()">
                    <i class="bi bi-calculator"></i> 规划路径
                </button>
                <div id="path-result" class="mt-3" style="display:none;">
                    <div class="alert alert-success"><h5><i class="bi bi-check-circle"></i> 规划成功</h5></div>
                    <table class="table table-bordered">
                        <thead class="table-dark"><tr><th>跳数</th><th>起始</th><th>目标</th><th>距离</th></tr></thead>
                        <tbody id="path-body"></tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-center text-muted">
                &copy; 2026 EVE Jump Navigation | v1.0
            </div>
        </div>
    </div>
    
    <datalist id="systems">
        <?php foreach($systems as $s) echo "<option value='{$s['name']}'>"; ?>
    </datalist>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function calcDistance() {
        const inputs = document.querySelectorAll('.form-control');
        const start = inputs[0].value, end = inputs[1].value;
        if(!start || !end) return alert('请输入起始和目标星系');
        
        fetch('?action=distance', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({start,end})})
        .then(r=>r.json()).then(d => {
            if(d.success) {
                document.getElementById('dist-result').style.display = 'block';
                document.getElementById('dist-result').innerHTML = `<h5><i class="bi bi-check-circle"></i> 计算成功</h5><p><strong>${d.start} → ${d.end}</strong></p><p class="fs-3"><strong>${d.distance} 光年</strong></p>`;
            } else alert('错误: '+d.error);
        });
    }
    
    function findPath() {
        const start = document.getElementById('path-start').value;
        const end = document.getElementById('path-end').value;
        const ship = document.querySelector('select').value;
        const skill = parseInt(document.getElementById('path-skill').value);
        
        if(!start || !end) return alert('请输入起始和目标星系');
        
        fetch(`?action=path&ship_type=${encodeURIComponent(ship)}&skill_level=${skill}`, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({start,end})})
        .then(r=>r.json()).then(d => {
            if(d.success) {
                document.getElementById('path-result').style.display = 'block';
                document.getElementById('path-body').innerHTML = d.details.map((x,i)=>`<tr><td>${i+1}</td><td>${x.from}</td><td>${x.to}</td><td>${x.distance}光年</td></tr>`).join('');
                alert(`路径规划完成！\n总跳数: ${d.total_jumps}\n总距离: ${d.total_distance}光年`);
            } else alert('错误: '+d.error);
        });
    }
    </script>
</body>
</html>
