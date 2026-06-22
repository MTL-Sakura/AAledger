# AA 记账网页版

一个适合宝塔面板部署的轻量 AA 记账工具。管理员创建账本和参与人，每个参与人获得自己的专属链接，只能修改自己名下的账目。

## 部署

服务器建议使用 PHP 7.3 或更高版本，并开启 PDO MySQL 与 mbstring 扩展。

1. 将代码部署到：

   ```text
   /www/wwwroot/aa.snowmoon1824.top
   ```

2. 在宝塔里把网站运行目录设置为：

   ```text
   /public
   ```

3. 复制环境配置：

   ```bash
   cp .env.example .env
   ```

   然后把 `.env` 中的 `DB_PASSWORD` 和 `APP_SETUP_TOKEN` 改成真实值。`.env` 已加入 `.gitignore`，不要提交到 Git。

4. 导入数据库结构：

   ```bash
   mysql -u aa_snowmoon1824 -p aa_snowmoon1824 < database/schema.sql
   ```

5. 宝塔 Nginx 伪静态建议：

   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   ```

6. 首次访问：

   ```text
   https://aa.snowmoon1824.top/admin/setup
   ```

   输入 `.env` 中的 `APP_SETUP_TOKEN`，创建第一个管理员账号。创建后该入口会自动关闭。

## 功能

- 管理员登录
- 创建账本
- 设置账本名称和参与人
- 为每个参与人生成专属编辑链接
- 管理员可编辑所有账目和参与人名单
- 参与人只能编辑自己名下的账目
- 支出/收入分开选择，金额始终输入正数
- 自动计算总额、人均、差值和最终转账建议
