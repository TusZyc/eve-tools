-- EVE Jump Navigator Database Schema
-- 这个文件包含所有必要的数据库表结构

-- 星系表
CREATE TABLE solar_systems (
    id INT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT '星系名称或ID',
    system_name VARCHAR(100) COMMENT '本地名称',
    region_id INT COMMENT '区域ID',
    region_name VARCHAR(100) COMMENT '区域名称',
    constellation_id INT COMMENT '星座ID',
    constellation_name VARCHAR(100) COMMENT '星座名称',
    x FLOAT NOT NULL COMMENT 'X坐标（光年）',
    y FLOAT NOT NULL COMMENT 'Y坐标（光年）',
    z FLOAT NOT NULL COMMENT 'Z坐标（光年）',
    security FLOAT NOT NULL DEFAULT 0 COMMENT '安全度（-1.0 到 1.0）',
    faction_id INT COMMENT '势力ID',
    radius FLOAT COMMENT '星系半径（公里）',
    jump_gate_count INT DEFAULT 0 COMMENT '星门数量',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_region (region_id),
    INDEX idx_coords (x, y, z),
    INDEX idx_security (security)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='EVE星系数据表';

-- 舰船类型表
CREATE TABLE ship_types (
    id INT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT '舰船名称',
    type_name VARCHAR(100) NOT NULL COMMENT '舰船类型（如：战略货舰、泰坦等）',
    base_jump_range FLOAT NOT NULL COMMENT '基础跳跃半径（光年）',
    ship_class VARCHAR(50) NOT NULL COMMENT '舰船等级（A/C/G/M）',
    description TEXT COMMENT '舰船描述',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_class (ship_class),
    INDEX idx_type (type_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='舰船类型和跳跃半径';

-- 星门连接表
CREATE TABLE stargates (
    id INT PRIMARY KEY,
    from_system_id INT NOT NULL COMMENT '起始星系ID',
    to_system_id INT NOT NULL COMMENT '目标星系ID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_system_id) REFERENCES solar_systems(id),
    FOREIGN KEY (to_system_id) REFERENCES solar_systems(id),
    INDEX idx_from (from_system_id),
    INDEX idx_to (to_system_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='星门连接表';

-- 数据版本表
CREATE TABLE data_versions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    version VARCHAR(20) NOT NULL COMMENT '数据版本号',
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'deprecated', 'testing') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_version (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='数据版本控制表';

-- 预计算的星系对距离表（用于加速查询）
CREATE TABLE system_distances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_system_id INT NOT NULL,
    to_system_id INT NOT NULL,
    distance FLOAT NOT NULL COMMENT '距离（光年）',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pair (from_system_id, to_system_id),
    FOREIGN KEY (from_system_id) REFERENCES solar_systems(id),
    FOREIGN KEY (to_system_id) REFERENCES solar_systems(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='预计算距离表';

-- 插入示例舰船数据
INSERT INTO ship_types (id, name, type_name, base_jump_range, ship_class, description) VALUES
(1, '战略货舰 - A - 方舟级', '战略货舰', 20.0, 'A', '战略货舰基础型号'),
(2, '战略货舰 - C - 奥鸟级', '战略货舰', 20.0, 'C', '战略货舰中级型号'),
(3, '战略货舰 - G - 安莎尔级', '战略货舰', 20.0, 'G', '战略货舰高级型号'),
(4, '战略货舰 - M - 游牧者级', '战略货舰', 20.0, 'M', '战略货舰终极型号'),
(5, '战略货舰 - U - 座头鲸级', '战略货舰', 20.0, 'U', '战略货舰终极型号'),
(6, '旗舰级工业舰 - U - 长须鲸级', '旗舰级工业舰', 25.0, 'U', '旗舰级工业舰'),
(7, '黑隐特勤舰 - A - 救世级', '黑隐特勤舰', 18.0, 'A', '黑隐特勤舰基础型号'),
(8, '黑隐特勤舰 - C - 寡妇级', '黑隐特勤舰', 18.0, 'C', '黑隐特勤舰中级型号'),
(9, '黑隐特勤舰 - G - 罪恶级', '黑隐特勤舰', 18.0, 'G', '黑隐特勤舰高级型号'),
(10, '黑隐特勤舰 - M - 黑豹级', '黑隐特勤舰', 18.0, 'M', '黑隐特勤舰终极型号'),
(11, '无畏舰 - A - 神示级', '无畏舰', 12.5, 'A', '无畏舰基础型号'),
(12, '无畏舰 - C - 凤凰级', '无畏舰', 12.5, 'C', '无畏舰中级型号'),
(13, '无畏舰 - G - 莫洛级', '无畏舰', 12.5, 'G', '无畏舰高级型号'),
(14, '无畏舰 - M - 纳迦法级', '无畏舰', 12.5, 'M', '无畏舰终极型号'),
(15, '航空母舰 - A - 执政官级', '航空母舰', 15.0, 'A', '航空母舰基础型号'),
(16, '航空母舰 - C - 奇美拉级', '航空母舰', 15.0, 'C', '航空母舰中级型号'),
(17, '航空母舰 - G - 绝念级', '航空母舰', 15.0, 'G', '航空母舰高级型号'),
(18, '航空母舰 - M - 尼铎格尔级', '航空母舰', 15.0, 'M', '航空母舰终极型号'),
(19, '超级航空母舰 - A - 万古级', '超级航空母舰', 25.0, 'A', '超级航空母舰基础型号'),
(20, '超级航空母舰 - C - 飞龙级', '超级航空母舰', 25.0, 'C', '超级航空母舰中级型号'),
(21, '超级航空母舰 - G - 夜神级', '超级航空母舰', 25.0, 'G', '超级航空母舰高级型号'),
(22, '超级航空母舰 - M - 冥府级', '超级航空母舰', 25.0, 'M', '超级航空母舰终极型号'),
(23, '泰坦 - A - 神使级', '泰坦', 50.0, 'A', '泰坦基础型号'),
(24, '泰坦 - C - 勒维亚坦级', '泰坦', 50.0, 'C', '泰坦中级型号'),
(25, '泰坦 - G - 俄洛巴斯级', '泰坦', 50.0, 'G', '泰坦高级型号'),
(26, '泰坦 - M - 拉格纳洛克级', '泰坦', 50.0, 'M', '泰坦终极型号');

-- 创建数据版本记录
INSERT INTO data_versions (version, status) VALUES ('v26.2.3', 'active');
