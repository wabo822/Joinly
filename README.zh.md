# JoinLy 简化版（PHP + MySQL）

[Version française](README.md)

这是给 ISEP **APP Info** 课程用的 JoinLy 简化版：活动报名网站，技术栈与课上一致（HTML5、CSS、过程式 PHP、mysqli 预处理、MySQL/InnoDB/utf8mb4）。

线上演示：[https://isep2.wangjiahan.com](https://isep2.wangjiahan.com)  
不要改 [https://isep.wangjiahan.com](https://isep.wangjiahan.com) 上的原版 JoinLy（Flask + PostgreSQL）。

## 作业要求对照

课程强制项来自《Livret organisation détaillée APP Informatique – 2026-2027 – S5》第 6–7 页的「cahier des charges」（优先级 élevée 必须完成）。原项目也写在 [docs/cahier-des-charges-joinly.md](https://github.com/wabo822/G1Dlab_joinly/blob/main/docs/cahier-des-charges-joinly.md)（F01–F12，以及活动相关的 J01–J07）。

本版本覆盖这些高优先级项：首页、带不同资料类型的注册、登录与退出、资料编辑、公开 FAQ、页脚中的 CGU 与法律声明、按关键字搜索、管理用户与权限（含停用账户）、管理 FAQ / CGU / 法律声明、联系表单。另保留活动目录、详情、发布与修改、报名与取消、查看报名名单。

未做中低优先级项：忘记密码邮件、站内信、论坛、多语言、无障碍专项、真正的付款。列表页只用一个关键字搜索（标题、描述或城市），不再做单独的城市 / 类别 / 日期筛选和分页。

## 在 XAMPP 里打开

1. 把整个 `joinly-simple` 文件夹复制到 XAMPP 的网站目录：
   - Windows：`C:\xampp\htdocs\joinly-simple`
   - macOS：`/Applications/XAMPP/htdocs/joinly-simple`
   - Linux：`/opt/lampp/htdocs/joinly-simple`
2. 打开 XAMPP，启动 **Apache** 和 **MySQL**。
3. 打开 phpMyAdmin：[http://localhost/phpmyadmin](http://localhost/phpmyadmin)
4. 点「导入」，选择本目录里的 `sql/schema.sql`，再执行。  
   这个文件会建立数据库 `joinly_simple`、业务表和外键，并写入演示数据。  
   如果库已经存在，再执行 `sql/migrations/002_centres_interet.sql`。已有账号不会重新看到这一步。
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
- 活动列表：用关键字搜索标题、描述或城市（GET 表单）
- 活动详情：地点、时间、剩余名额
- 注册 / 登录 / 退出
- 编辑个人资料（姓名、邮箱、资料类型、可选改密码）
- 首次登录选择兴趣（活动分类），之后可在「我的账户」里修改
- 首页和活动列表上的「为你推荐」，依据已保存的兴趣
- 报名与取消报名（名额用子查询计算）
- 组织者发布或修改活动、查看已报名名单、删除自己的活动
- 管理页：用户与权限、停用或重新启用账户、FAQ、CGU 与法律声明、联系消息、活动列表、统计面板（数字与图表）
- FAQ、联系、CGU、法律声明（页脚可进入）

## 对照线上 JoinLy，这里故意没有的功能

- Stripe 支付、退款、席位预留
- 邮件（确认码、提醒、带二维码的门票邮件）
- Google 登录
- 排行榜
- 收藏活动、关注组织者
- 评价与评论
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
├── admin.php                 管理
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

表单都是 `method="post"`（搜索除外，用 GET），在对应的 `traitement_*.php` 里用 `isset`、非空和 `trim` 校验，再用 `mysqli` 的 `prepare` 和 `bind_param` 访问数据库（没有用户输入的查询直接用 `query`）。页面输出用 `htmlspecialchars`。管理统计面板的 JavaScript 用来画 Chart.js 图表。兴趣页有一小段脚本：没选标签时「下一步」保持不可用；关掉 JavaScript 后表单仍以 POST 提交，服务器会拒绝空选择。即使禁用 JavaScript，面板上的数字卡片和表格仍然可以看。

## 清单外、但这里不得不用的写法

课上 PHP Partie 1 / Atelier **还没有讲**下面这些，但登录和多页面共用连接少不了它们。作业答辩时可以主动说明：

1. **`require "config.php"`**  
   Partie 1 没有教 `include` / `require`。为了不把数据库连接复制到每个文件里，各页面用这一行引入 `config.php`。
2. **`session_start()` 和 `$_SESSION`**  
   Cookie / Session 的具体写法要等 PHP Partie 2（课表在 2026-12-04）。这里只用最简单的做法：登录成功后把用户编号、姓名和角色放进 `$_SESSION`，退出时 `unset` 再 `session_destroy()`。没有用 `header("Location: ...")` 跳转，成功或失败都在当前页显示说明，再给一个返回链接（和 Atelier 的处理页一样）。
3. **密码哈希**
   注册和改密码时用 `password_hash` 生成并保存哈希，登录时用 `password_verify` 校验。符合 bcrypt 长度限制（72 字节）的旧明文密码会在成功登录后自动转成哈希。
4. **`get_result()` / `fetch_assoc()`**  
   Atelier 只示范了预处理 **插入**。要列出活动或用户，读取 `SELECT` 的结果时用了 mysqli 的 `get_result` 和 `fetch_assoc`（XAMPP 默认可用）。循环用 `while`，不用 `foreach`。
5. **JavaScript、`json_encode` 和 Chart.js（仅统计面板）**  
   课程以 HTML、CSS 和 PHP 为主。只在 `dashboard.php` 里从 CDN 加载 Chart.js 4.4.1，用来画环形图（按角色的用户）、柱状图（按月报名）和横向条形图（按城市的活动）。PHP 先准备好数组，`json_encode` 转成 JavaScript 能读的数据，再由 `js/dashboard.js` 调用 `new Chart(...)`。没有用 AJAX，数字已经写在页面里。关闭 JavaScript 时，卡片和表格仍然可以看。

其它都尽量留在清单里：语义 HTML、外部 CSS（变量、Flex、Grid、`@media`、`transition`、`:focus-visible`）、过程式 PHP、mysqli 预处理、InnoDB 外键、JOIN、子查询、`GROUP BY`、首页的 `LIMIT 3`。
