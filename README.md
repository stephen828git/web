# 故宫博物院仿站 - 课程作业项目

## 📂 项目文件说明

本项目有 **两种使用方式**，请根据你的环境选择：

---

### 方式一：纯静态展示（无需任何环境，直接双击打开）

如果你只是想看网页效果，不需要安装任何东西：

1. 双击打开 `index_static.html` → 查看首页
2. 双击打开 `login_static.html` → 查看登录页
3. 双击打开 `register_static.html` → 查看注册页

**演示账号：** admin / admin123
（静态版的登录注册使用浏览器本地存储模拟，无需数据库）

---

### 方式二：完整动态版（需要 PHP + MySQL 环境）

如果需要完整的后台管理功能（增删改查），请按以下步骤操作：

#### 第1步：安装运行环境
下载并安装以下任一工具（推荐第一个）：
- **phpStudy（小皮面板）**：https://www.xp.cn/
- **XAMPP**：https://www.apachefriends.org/

#### 第2步：放置项目文件
将整个 `dpm` 文件夹放到网站根目录中：
- phpStudy 默认：`D:\phpstudy_pro\WWW\`
- XAMPP 默认：`C:\xampp\htdocs\`

#### 第3步：启动服务
打开 phpStudy/XAMPP，启动 **Apache** 和 **MySQL** 服务。

#### 第4步：一键安装数据库
打开浏览器，访问：
```
http://localhost/dpm/install.php
```
按照页面提示填写 MySQL 用户名和密码，点击"执行安装"即可自动创建数据库和示例数据。

#### 第5步：开始使用
安装完毕后访问：
```
http://localhost/dpm/index.php     → 前台首页
http://localhost/dpm/login.php     → 登录页面
http://localhost/dpm/admin.php     → 后台管理
```

**默认管理员账号：** admin / admin123

---

## 📋 功能清单

| 功能 | 页面 | 说明 |
|-----|------|------|
| 首页展示 | index.php | 轮播图、精选藏品、近期展览、参观信息 |
| 用户注册 | register.php | 账号注册 |
| 用户登录 | login.php | 账号登录 + 验证码 + 记住我 |
| 后台管理 | admin.php | 藏品/展览的增删改查 |
| 详情页面 | detail.php | 查看藏品/展览详细内容 |
| 退出登录 | logout.php | 销毁会话并跳转首页 |

---

## ⚠️ 常见问题

**Q: 登录页验证码不显示？**
A: 需要确保 PHP 已启用 GD 扩展。phpStudy 默认已启用。

**Q: 页面显示"数据库连接失败"？**
A: 请重新访问 `install.php` 执行安装，或检查 `connectSQL.php` 中的密码配置。

**Q: 页面打开是乱码/空白？**
A: 确保通过 `http://localhost/...` 访问，不要直接双击 `.php` 文件。

---

> 本网站为课程作业仿制，仅供学习使用。
> 设计参照：https://www.dpm.org.cn/
