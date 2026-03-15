#!/bin/bash

# 下载GitHub仓库ZIP包并部署
REPO_URL="https://github.com/TusZyc/eve-tools/archive/refs/heads/master.zip"
DEPLOY_DIR="/var/www/jump"
SERVER_USER="root"
SERVER_IP="47.116.211.186"

echo "====================================="
echo "EVE Jump Navigation 部署脚本"
echo "====================================="

# 1. 下载ZIP包
echo ""
echo "[1/4] 下载代码包..."
ssh -i "d:/Qoder-work/.qoder/openclaw.pem" -o StrictHostKeyChecking=no $SERVER_USER@$SERVER_IP "
    cd /tmp
    rm -f eve-tools-master.zip
    wget -O eve-tools-master.zip $REPO_URL
    ls -lh eve-tools-master.zip
"

echo ""
echo "[2/4] 创建部署目录..."
ssh -i "d:/Qoder-work/.qoder/openclaw.pem" -o StrictHostKeyChecking=no $SERVER_USER@$SERVER_IP "
    mkdir -p $DEPLOY_DIR
    cd $DEPLOY_DIR
    rm -rf *
"

echo ""
echo "[3/4] 解压代码到部署目录..."
ssh -i "d:/Qoder-work/.qoder/openclaw.pem" -o StrictHostKeyChecking=no $SERVER_USER@$SERVER_IP "
    cd $DEPLOY_DIR
    unzip -q /tmp/eve-tools-master.zip
    mv eve-tools-master/* ./
    rm -rf eve-tools-master
    ls -la
"

echo ""
echo "[4/4] 设置文件权限..."
ssh -i "d:/Qoder-work/.qoder/openclaw.pem" -o StrictHostKeyChecking=no $SERVER_USER@$SERVER_IP "
    cd $DEPLOY_DIR
    chmod -R 755 app database resources
    chown -R www-data:www-data .
    ls -la
"

echo ""
echo "====================================="
echo "部署完成！"
echo "====================================="
echo ""
echo "访问地址: http://$SERVER_IP"
echo "项目路径: $DEPLOY_DIR"
echo ""
echo "下一步:"
echo "1. 访问 http://$SERVER_IP 查看网站"
echo "2. 如需要数据库: mysql -u root -p -e 'CREATE DATABASE eve_navigator;'"
echo "3. 导入数据: mysql -u root -p eve_navigator < $DEPLOY_DIR/database/schema.sql"
