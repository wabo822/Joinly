# JoinLy 简化版（PHP + MySQL）

[Version française](README.md)

这是给 ISEP **APP Info** 课程用的 JoinLy 简化版：活动报名网站，技术栈与课上一致（HTML5、CSS、过程式 PHP、mysqli 预处理、MySQL/InnoDB/utf8mb4）。

线上演示：[https://joinly.wangjiahan.com](https://joinly.wangjiahan.com)
不要改 [https://isep.wangjiahan.com](https://isep.wangjiahan.com) 上的原版 JoinLy（Flask + PostgreSQL）。

## 作业要求对照

课程强制项来自《Livret organisation détaillée APP Informatique – 2026-2027 – S5》第 6–7 页的「cahier des charges」（优先级 élevée 必须完成）。原项目也写在 [docs/cahier-des-charges-joinly.md](https://github.com/wabo822/G1Dlab_joinly/blob/main/docs/cahier-des-charges-joinly.md)（F01–F12，以及活动相关的 J01–J07）。

本版本覆盖这些高优先级项：首页、带不同资料类型的注册、登录与退出、资料编辑、公开 FAQ、页脚中的 CGU 与法律声明、按关键字搜索、管理用户与权限（含停用账户）、管理 FAQ / CGU / 法律声明、联系表单。另保留活动目录、详情、发布与修改、报名与取消、查看报名名单。

未做中低优先级项：忘记密码邮件、站内信、多语言、无障碍专项、真正的付款。列表页只用一个关键字搜索（标题、描述或城市），不再做单独的城市 / 类别 / 日期筛选和分页。

## 在 XAMPP 里打开

使用带 mysqli 的 PHP 8.2 或更新版本。演示账号已经验证邮箱。要实际发送注册验证码，请按 [部署说明](.deploy/README.md) 配置 PHPMailer 和 SMTP。

1. 把整个 `joinly-simple` 文件夹复制到 XAMPP 的网站目录：
   - Windows：`C:\xampp\htdocs\joinly-simple`
   - macOS：`/Applications/XAMPP/htdocs/joinly-simple`
   - Linux：`/opt/lampp/htdocs/joinly-simple`
2. 打开 XAMPP，启动 **Apache** 和 **MySQL**。
3. 打开 phpMyAdmin：[http://localhost/phpmyadmin](http://localhost/phpmyadmin)
4. 新数据库只需导入 `sql/schema.sql`，其中包含演示账号、活动、论坛主题和回复。已有数据库请先备份，按编号顺序只执行 `sql/migrations/` 下尚未应用的迁移。如果之前已经启用了兴趣选择和邮箱验证，本次只运行一次 [003_groupes_forum.sql](sql/migrations/003_groupes_forum.sql)。这会给原有每笔报名记 1 人，将原有普通成员角色的协会设为组织者，并创建空的论坛表。它会同步三条默认 FAQ 答案，保留已经改写的内容。
5. 在浏览器打开：[http://localhost/joinly-simple/](http://localhost/joinly-simple/)

如果网页提示无法连接数据库，检查 Apache / MySQL 是否已启动，或按你的 XAMPP 设置修改 `config.php`（默认是 `localhost`、用户 `root`、密码为空、数据库 `joinly_simple`）。

## 演示账号

密码都是 `demo123`（仅供作业演示）。

| 邮箱 | 角色 | 说明 |
|---|---|---|
| `alice@demo.fr` | 参与者（membre） | 已报名几场活动 |
| `bob@demo.fr` | 组织者 | 发布了巴黎、马赛的活动 |
| `asso@demo.fr` | 组织者（协会） | 发布了里昂、枫丹白露的活动 |
| `admin@demo.fr` | 管理员 | 可进入管理页和统计面板 |

## 这个版本做了什么

- 首页介绍，并展示 3 场即将开始的活动
- 活动列表：用紧凑搜索栏搜索标题、描述或城市（GET 表单）
- 活动详情：地点、时间、剩余名额
- 注册 / 登录 / 退出
- 编辑姓名、资料类型和密码。注册验证后，邮箱和账号 ID 只读。修改资料类型不会更改管理员授予的角色。
- 首次登录通过图片卡片选择兴趣（活动分类），之后可在「我的账户」里修改
- 首页和活动列表上的「为你推荐」，依据已保存的兴趣
- 协会注册时自动获得组织者角色，可以组织活动，也可以在其他人的活动中填报实际人数。个人和企业每次报名占 1 个名额。取消报名会一次释放整笔名额。
- 余位、名单、推荐和统计按实际人数计算。报名和缩减容量时，事务先锁定同一场活动，避免超额。
- Forum 讨论区（F17、F20）支持公开浏览主题。登录后可发帖、回复。管理员可删除某条回复或整个主题及其回复。
- 组织者发布或修改活动、查看已报名名单、删除自己的活动
- 管理首页分开链接到用户与权限、活动、FAQ、法律页面、联系消息、论坛管理和统计面板。
- FAQ、联系、CGU、法律声明（页脚可进入）

## 对照线上 JoinLy，这里故意没有的功能

- Stripe 支付、退款、席位预留
- 活动提醒、带二维码的门票邮件
- Google 登录
- 排行榜
- 收藏活动、关注组织者
- 活动评价与评论
- 地图（Leaflet / GPS 坐标）
- 门票短码、二维码检票
- DeepSeek 聊天助手、MCP
- 头像 / 封面 / 海报上传
- 取消政策、站内通知
- CSV 导出、审计日志、以他人身份查看、法律页历史版本
- 密码重置邮件、速率限制
- 按热度、价格、评分排序

## 文件说明

```text
joinly-simple/
├── index.php                 首页
├── activites.php             活动列表与搜索
├── activite.php              活动详情
├── inscription.php           注册表单
├── traitement_inscription.php
├── connexion.php             登录表单
├── traitement_connexion.php
├── deconnexion.php
├── compte.php                我的账户与资料编辑
├── traitement_profil.php
├── traitement_inscription_activite.php   报名或取消
├── organisateur.php          组织者空间（含报名名单）
├── creer_activite.php        发布或修改活动
├── traitement_creer_activite.php
├── traitement_supprimer_activite.php
├── forum.php                 主题、回复和管理员删除操作
├── admin.php                 管理首页
├── admin_commun.php          各后台页面共用的权限检查
├── admin_*.php               用户、活动、FAQ、法律页面和消息
├── dashboard.php             管理统计面板（数字与图表）
├── traitement_admin.php
├── faq.php
├── contact.php
├── traitement_contact.php
├── cgu.php
├── mentions.php
├── config.php                数据库连接与共用函数
├── css/style.css             外部样式表
├── js/dashboard.js           统计面板的 Chart.js 图表
├── img/                      标志
├── sql/schema.sql            建库、建表、演示数据
└── README.md
```

搜索使用 GET，写入操作使用 POST。PHP 验证提交内容，通过 mysqli 预处理语句写入，输出时用 `htmlspecialchars` 转义。兴趣选择和密码规则在服务器端也会校验。关闭 JavaScript 后仍能查看统计数字和表格。

## 清单外、但这里不得不用的写法

课上 PHP Partie 1 / Atelier **还没有讲**下面这些，但登录和多页面共用连接少不了它们。作业答辩时可以主动说明：

1. **`require "config.php"`**  
   Partie 1 没有教 `include` / `require`。为了不把数据库连接复制到每个文件里，各页面用这一行引入 `config.php`。
2. **`session_start()` 和 `$_SESSION`**  
   Cookie / Session 的具体写法要等 PHP Partie 2（课表在 2026-12-04）。这里只用最简单的做法：登录成功后把用户编号、姓名和角色放进 `$_SESSION`，退出时 `unset` 再 `session_destroy()`。论坛与后台表单提交后使用 HTTP 303 跳转，刷新页面不会重复提交。
3. **密码哈希**
   注册和改密码时用 `password_hash` 生成并保存哈希，登录时用 `password_verify` 校验。符合 bcrypt 长度限制（72 字节）的旧明文密码会在成功登录后自动转成哈希。
4. **`get_result()` / `fetch_assoc()`**  
   Atelier 只示范了预处理 **插入**。要列出活动或用户，读取 `SELECT` 的结果时用了 mysqli 的 `get_result` 和 `fetch_assoc`（XAMPP 默认可用）。部分页面还使用 `mysqli::execute_query()` 执行参数化查询。
5. **JavaScript、`json_encode` 和 Chart.js（仅统计面板）**  
   课程以 HTML、CSS 和 PHP 为主。只在 `dashboard.php` 里从 CDN 加载 Chart.js 4.4.1，用来画环形图（按角色的用户）、柱状图（每月预订名额）和横向条形图（按城市的活动）。PHP 先准备好数组，`json_encode` 转成 JavaScript 能读的数据，再由 `js/dashboard.js` 调用 `new Chart(...)`。没有用 AJAX，数字已经写在页面里。关闭 JavaScript 时，卡片和表格仍然可以看。

其它都尽量留在清单里：语义 HTML、外部 CSS（变量、Flex、Grid、`@media`、`transition`、`:focus-visible`）、过程式 PHP、mysqli 预处理、InnoDB 外键、JOIN、子查询、`GROUP BY`、首页的 `LIMIT 3`。
