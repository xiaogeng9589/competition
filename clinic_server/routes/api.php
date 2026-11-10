<?php

/**
 * API 路由入口文件
 *
 * 路由按业务模块拆分到 routes/api/ 目录下的独立文件中：
 * - system.php  : 用户、角色权限、配置、日志、图片、消息
 * - clinic.php  : 诊所、科室、员工工资
 * - patient.php : 患者、挂号、就诊、预约、诊断、检查、处方、AI诊疗
 * - drug.php    : 药品、领用、GSP管理
 * - inventory.php : 统一库存、批次与出入库
 * - fee.php     : 费用、结算、报表、医保配置
 * - chat.php    : 实时聊天
 */

$routeDir = __DIR__ . '/api';

require $routeDir . '/system.php';
require $routeDir . '/clinic.php';
require $routeDir . '/patient.php';
require $routeDir . '/drug.php';
require $routeDir . '/inventory.php';
require $routeDir . '/fee.php';
require $routeDir . '/chat.php';

require $routeDir . '/execution.php';
require $routeDir . '/patient_portal.php';
