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
