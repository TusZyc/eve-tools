<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>星系间距离 | EVE Jump Navigation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        . nav-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
        }
        .search-box {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .result-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
        }
    </style>
</head>
<body>
    <!-- 导航栏 -->
    <nav class="nav-bar">
        <div class="container">
            <div class="d-flex align-items-center">
                <i class="bi bi-geo-alt me-2"></i>
                <h3 class="mb-0">EVE Jump Navigation</h3>
            </div>
            <div class="mt-2 mt-md-0">
                <a href="/" class="text-white me-3">首页</a>
                <a href="/a2b_distance" class="text-white me-3">星系距离</a>
                <a href="/one_jump_reachable" class="text-white me-3">一跳可达</a>
                <a href="/jump_path_layout" class="text-white">路径规划</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="search-box">
                    <h2 class="text-center mb-4"><i class="bi bi-ruler"></i> 星系间距离计算器</h2>
                    
                    <form id="distanceForm" class="row g-3">
                        <div class="col-md-6">
                            <label for="startSystem" class="form-label">起始星系</label>
                            <input type="text" class="form-control" id="startSystem" 
                                   placeholder="输入起始星系名称或ID" required>
                        </div>
                        <div class="col-md-6">
                            <label for="endSystem" class="form-label">目标星系</label>
                            <input type="text" class="form-control" id="endSystem" 
                                   placeholder="输入目标星系名称或ID" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100 btn-lg">
                                <i class="bi bi-calculator"></i> 计算距离
                            </button>
                        </div>
                    </form>
                    
                    <div id="result" class="mt-4" style="display: none;">
                        <div class="card result-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5>起始星系</h5>
                                        <p class="mb-1" id="resultStartName"></p>
                                        <small class="text-white-50" id="resultStartCoords"></small>
                                    </div>
                                    <div class="col-md-6">
                                        <h5>目标星系</h5>
                                        <p class="mb-1" id="resultEndName"></p>
                                        <small class="text-white-50" id="resultEndCoords"></small>
                                    </div>
                                </div>
                                <hr class="border-white">
                                <div class="text-center">
                                    <h2 class="display-4 mb-3">
                                        <i class="bi bi-arrows-angle-expand"></i> <span id="resultDistance">0</span> 光年
                                    </h2>
                                    <p class="mb-0">直线距离</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('distanceForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const start = document.getElementById('startSystem').value;
            const end = document.getElementById('endSystem').value;
            
            try {
                const response = await fetch('/api/distance/calculate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ start, end })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('result').style.display = 'block';
                    document.getElementById('resultStartName').textContent = data.start;
                    document.getElementById('resultStartCoords').textContent = 
                        `坐标: ${data.coordinates.start.join(', ')}`;
                    document.getElementById('resultEndName').textContent = data.end;
                    document.getElementById('resultEndCoords').textContent = 
                        `坐标: ${data.coordinates.end.join(', ')}`;
                    document.getElementById('resultDistance').textContent = data.distance;
                } else {
                    alert('错误: ' + data.error);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('计算失败，请重试');
            }
        });
    </script>
</body>
</html>
