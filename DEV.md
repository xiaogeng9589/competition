# 本地 Docker 实时更新

## 演示镜像模式

在项目目录执行：

```powershell
docker compose -f compose.yaml -f compose.demo.yaml up -d --build
docker compose -f compose.yaml -f compose.demo.yaml exec -T clinic_php php artisan optimize
```

演示入口为 http://127.0.0.1:3006，使用 Nginx 提供前端构建产物。前后端代码打包进镜像，PHP 启用 OPcache，运行时不挂载 Windows 源码目录。数据库、Redis 和上传文件继续使用原有命名卷，保留现有演示数据。

前端构建通过 BuildKit secret 读取本地 `.env`，后端配置通过 `env_file` 注入，不将本地环境文件打包进镜像。修改代码后再次运行上述命令重建镜像。查看运行状态：

```powershell
docker compose -f compose.yaml -f compose.demo.yaml ps
```

恢复开发模式时使用下文的 `compose.dev.yaml` 启动命令。

在本目录运行：

首次拉取代码时，先准备本地环境文件：

```powershell
Copy-Item .env.example .env
Copy-Item clinic_server/.env.example clinic_server/.env
Copy-Item clinic_web/.env.example clinic_web/.env
```

填写根目录 `.env` 的数据库密码，并在后端 `.env` 中配置对应的数据库连接、应用密钥与本地服务参数。前端 `.env` 中的锁屏密钥也需要替换为本地值。本地环境文件与数据库导出不提交到 Git；表结构和基础配置由迁移及 Seeder 管理。

```powershell
.\scripts\docker-compose.ps1 -f compose.yaml -f compose.dev.yaml up --build --watch
```

打开 http://localhost:3006。保持上述命令运行，Compose 会将前端源码同步到容器，Vite 自动热更新；Laravel 源码已挂载，修改普通接口代码后重新发请求即可生效。首次构建前端镜像需要安装依赖。只有应用网关 3006 端口对本机开放；MySQL 仅绑定本机回环地址。

查看启动状态：

```powershell
docker compose -f compose.yaml -f compose.dev.yaml ps
docker compose -f compose.yaml -f compose.dev.yaml logs -f clinic_web
```

修改前端依赖后，更新锁文件并在容器内同步依赖：

```powershell
docker compose -f compose.yaml -f compose.dev.yaml exec clinic_web pnpm install --frozen-lockfile
docker compose -f compose.yaml -f compose.dev.yaml restart clinic_web
```

修改 Laravel 配置或路由缓存后，清除缓存；修改 Reverb 服务代码后重启该进程：

```powershell
docker compose -f compose.yaml -f compose.dev.yaml exec clinic_php php artisan optimize:clear
docker compose -f compose.yaml -f compose.dev.yaml restart clinic_reverb
```

需要恢复静态构建模式时，运行 `.\scripts\docker-compose.ps1 -f compose.yaml up -d --build`。

## 本机命令行启动前端

Docker 服务保持运行，在 `clinic_web` 目录执行 `pnpm dev`。本机 Vite 优先使用 3006；被 Docker 网关或其他程序占用时，会自动尝试后续端口，并在启动输出中显示实际地址。API 通过 Docker 的 3006 入口访问后端。

Docker 网关占用本机 3006，容器内 Vite 固定使用 80，并通过 `clinic_nginx:80` 访问后端。容器内 Vite 使用 80 可确保网关正常转发到前端。

## 使用 Navicat 查看 Docker MySQL

MySQL 容器内部使用 3306。启动脚本优先将它映射到本机 `127.0.0.1:3306`；如果端口已占用，会自动选择后续可用端口，并在启动输出中告知实际端口。映射只对本机开放。Navicat 连接主机填 `127.0.0.1`，端口填启动输出里的端口，用户名填 `clinic_app`，数据库选 `clinic_db`，密码使用 `clinic_server/.env` 中的 `DB_PASSWORD`。

## 患者端小程序（2026-11-10）

患者端目录为 `clinic_program/`，使用微信原生 TypeScript 与 TDesign Miniprogram 1.18.0。

### 启动

1. 在 `clinic_program` 运行 `npm ci`，微信开发者工具导入该项目根目录，然后执行“工具 → 构建 npm”。已配置 `packNpmRelationList`，构建产物不提交 Git。
2. 后端运行迁移 `php artisan migrate`。仅在比赛演示环境设置 `PATIENT_PORTAL_DEMO_ENABLED=true`，执行 `php artisan config:clear` 及 `php artisan db:seed --class=PatientPortalDemoSeeder`。配置模板默认关闭演示登录。
3. 当前模拟器 API 为 `http://127.0.0.1:3006/api/patient-portal`，在 `clinic_program/miniprogram/api/portal.ts` 集中配置。本地开发需在开发者工具关闭请求域名校验；真机须改为可达的局域网地址，正式发布须配置合法 HTTPS 域名。
4. 演示账号 `patient_demo`（小禾）及 `patient_other`（小安），密码均为 `PatientDemo2026!`。账号与档案由 Seeder 显式绑定，禁止通过输入姓名或手机号自动认领既有患者资料。

### 已实现的基础流程

首页诊所信息 → 演示登录 → 预约申请/取消、就诊前补充 → 管理端患者档案右侧“患者端服务” → 回复患者；管理端可向指定患者发布已核实的就诊摘要、诊后事项、消息，患者查看并提交理解状态或问题反馈。回复后在小程序下拉刷新或重新进入详情即可查看。

预约属于意向申请，不锁定号源、不生成现场排队号。工作人员须另行核实排班并在既有挂号工作台办理。尚未接入微信手机号/短信登录、正式档案绑定、在线支付、订阅通知、自动候诊和 AI 问答。

### 模块边界

- `miniprogram/api/portal.ts`：统一请求、会话、数据类型、响应转换和错误处理。
- `miniprogram/utils/list-page.ts`：列表页加载、筛选、登录状态和刷新复用。
- `miniprogram/utils/forms.ts`：表单定义、日期与校验规则。
- `miniprogram/components/`：TDesign 上层业务卡片、加载/空/错误状态。
- `PatientPortalService`：患者身份与归属查询、事务去重、状态流转及员工处理；Controller 处理校验与响应。
- 独立 `patient_portal_*` 表记录患者会话及可发布资料，不直接暴露内部病历/AI草稿。员工接口继续使用既有工作空间与 `PATIENT_VIEW` / `PATIENT_EDIT` 权限。

### 检查与边界

- `cd clinic_program; npm run typecheck; npm test`（npm 测试须先在开发者工具构建 npm）。
- 后端开发依赖齐全时：`php vendor/bin/pest tests/Feature/PatientPortalTest.php`，使用 phpunit.xml 的 SQLite 内存库。Windows 本机需要启用 `pdo_sqlite` 与 `sqlite3`。
- 已通过：6 项后端测试/41 断言、4 项前端测试、TypeScript、WXML 编译、TDesign npm 构建、管理端类型检查及 Vite 构建、真实 HTTP 登录/提交/隔离/退出联调。
- 微信开发者工具自动预览停在原 AppID 权限获取，未完成模拟器视觉/交互验收与真机测试；需有该 AppID 权限的开发者工具账号再编译验收。
- 本机当前容器没有源码绑定，新增后端文件与管理端构建产物已复制到运行容器。重建环境需使用更新后的仓库构建镜像，不要使用旧镜像覆盖新接口。
