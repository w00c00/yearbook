# 同学录 - 同仁市第三完全小学2027届1班

一个简单可爱的同学录网站，支持实名注册、管理员后台管理。

## 功能特性

- ✅ 实名注册（需回答验证问题）
- ✅ 班主任验证
- ✅ 查看同学信息
- ✅ 编辑个人资料（生日、电话、微信、毕业留言）
- ✅ 上传微信二维码
- ✅ 管理后台（删除错误注册、修改网站设置）
- ✅ 萌系UI设计

## 快速部署

### 方式一：Docker 部署

```bash
# 1. 复制项目
git clone <仓库地址> yearbook
cd yearbook

# 2. 复制并修改配置
cp config.example.php config.php
# 编辑 config.php，修改 JWT_SECRET

# 3. 启动
docker-compose up -d

# 4. 访问
# 前台：http://localhost:8080/static/index.html
# 管理后台：http://localhost:8080/static/admin/index.html
# 默认管理员：admin / admin123
```

### 方式二：Nginx + PHP 部署

```bash
# 1. 将项目复制到网站目录
sudo cp -r yearbook /var/www/

# 2. 配置 Nginx（参考 nginx.conf.example）

# 3. 设置权限
sudo chown -R www-data:www-data /var/www/yearbook
sudo chmod -R 755 /var/www/yearbook

# 4. 重启服务
sudo systemctl restart nginx php-fpm
```

## 配置说明

首次使用前，请进行以下配置：

1. **修改密钥**：编辑 `config.php`，修改 `JWT_SECRET` 为随机字符串
2. **设置验证问题**：登录管理后台 → 网站设置，修改注册验证问题和答案
3. **修改管理员密码**：登录管理后台后修改默认密码

## 目录结构

```
yearbook/
├── api/              # PHP API 接口
│   ├── register.php  # 注册
│   ├── login.php     # 登录
│   ├── students.php  # 同学列表
│   ├── profile.php   # 个人资料
│   ├── upload.php    # 文件上传
│   ├── settings.php  # 网站设置
│   └── admin_*.php   # 管理后台接口
├── static/           # 前台页面
│   ├── index.html    # 登录/注册
│   ├── students.html # 同学录
│   ├── profile.html  # 个人资料
│   └── admin/        # 管理后台
├── data/             # SQLite 数据库（自动创建）
├── uploads/          # 上传文件目录
├── config.php        # 配置文件（不提交）
├── config.example.php # 配置模板
└── docker-compose.yml # Docker 部署
```

## 技术栈

- 后端：PHP 8.1 + SQLite
- 前端：原生 HTML/CSS/JS（零依赖）
- 认证：JWT
- 部署：Docker / Nginx

## 注意事项

- 请及时修改默认管理员密码
- 生产环境请配置 HTTPS
- 定期备份 `data/yearbook.db` 数据库文件
