# 本地 Docker 实时更新

在本目录运行：

首次拉取代码时，先准备本地环境文件：

```powershell
Copy-Item .env.example .env
Copy-Item clinic_server/.env.example clinic_server/.env
Copy-Item clinic_web/.env.example clinic_web/.env
```

填写根目录 `.env` 的数据库密码，并在后端 `.env` 中配置对应的数据库连接、应用密钥与本地服务参数。前端 `.env` 中的锁屏密钥也需要替换为本地值。本地环境文件与数据库导出不提交到 Git；表结构和基础配置由迁移及 Seeder 管理。

```powershell
docker compose -f compose.yaml -f compose.dev.yaml up --build --watch
```

打开 http://localhost:3006。保持上述命令运行，Compose 会将前端源码同步到容器，Vite 自动热更新；Laravel 源码已挂载，修改普通接口代码后重新发请求即可生效。首次构建前端镜像需要安装依赖。只有 3006 端口对本机开放。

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

需要恢复静态构建模式时，运行 `docker compose -f compose.yaml up -d --build`。
