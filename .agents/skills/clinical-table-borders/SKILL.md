---
name: clinical-table-borders
description: 修复或实现桂诊云诊所管家处方、收费等可编辑表格的单层边框，覆盖 Element Plus 输入框、下拉框、数量框和搜索框的悬停与聚焦状态；普通独立表单不适用。
---

# 可编辑表格单层边框

表格单元格负责分隔线，嵌入控件不再绘制一圈独立边框。用户要求处方区不出现双重边框，悬停与点击采用主题背景高亮。修改收费等同类网格时遵循同一规则。

## 实现要点

- 明确每条线的绘制者：相邻单元格只由一侧绘制分隔线，外框由卡片绘制。避免上下相邻区域同时添加边框。
- 在业务表格容器内用 `:deep(.el-input__wrapper)`、`:deep(.el-select__wrapper)` 去除 `border`、`box-shadow`、`outline` 和圆角，包括默认、hover、`.is-focus` 与 `.is-focused`。不要全局取消独立表单和弹窗的控件边框。
- Element Plus 默认边框和焦点圈通常是 inset box-shadow；只设置 `border: 0` 无法消除它。项目全局样式还会用 `!important` 设置 select 的 min-height，局部规则须在实际计算样式中确认生效。
- 输入控件根节点撑满单元格高度，内部 wrapper 高度为 `100%`。Flex 单元格可让直接控件 `align-self: stretch; height: auto`；数量框嵌套的 `.el-input` 也需要 `height: 100%`。
- 不通过 inset 阴影重新添加选中边框。使用 `--el-color-primary-light-9` 等主题变量表达 hover、focus，保留键盘聚焦的可见提示。
- 搜索框、分组序号、皮试、剂量及单位、数量、用法、频次、疗程和中药剂数/服用量都属于检查范围，不能只修用户截图中的单个控件。

示例（限定在相应业务容器内，结合现有样式调整）：

```scss
.editable-grid :deep(.el-input__wrapper),
.editable-grid :deep(.el-select__wrapper) {
  box-sizing: border-box;
  height: 100%;
  min-height: 0 !important;
  border: 0 !important;
  border-radius: 0 !important;
  outline: none !important;
  box-shadow: none !important;
  background: transparent;
}
.editable-grid :deep(.el-input__wrapper:hover),
.editable-grid :deep(.el-input__wrapper.is-focus),
.editable-grid :deep(.el-select__wrapper:hover),
.editable-grid :deep(.el-select__wrapper.is-focused) {
  background: var(--el-color-primary-light-9);
}
```

## 验证

在浏览器中逐类验证普通、悬停和点击/键盘聚焦三个状态，覆盖亮色、暗色及窄屏。检查计算样式的 box-shadow 为 none、边框宽度为零、outline-style 为 none；outline-width 在 style 为 none 时仍可能非零，不代表存在可见描边。

检查 wrapper 与所属控件高度一致，宽度差仅来自预期的单元格分隔线。点击下拉框的外层 wrapper，避免测试被内部占位文本覆盖的透明 input。确认选择、输入、键盘搜索、分组及金额计算继续工作。

现有实现位于 `clinic_web/src/views/outpatient/components/PrescriptionEditor.vue`、`PrescriptionDrugRows.vue` 和 `InfusionPrescriptionRows.vue`。完成构建后按 `docker-dev-demo-ops` 规范同步运行容器或重建演示镜像，再验证用户访问的页面。
