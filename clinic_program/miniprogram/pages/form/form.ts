import { request, requireLogin, errorText } from "../../api/portal";
import {
  FormKind,
  formConfig,
  localDate,
  validateForm,
} from "../../utils/forms";

Page({
  data: {
    kind: "appointment" as FormKind,
    config: formConfig.appointment,
    content: "",
    date: "",
    start: "",
    end: "",
    period: 0,
    periods: ["上午", "下午"],
    busy: false,
    error: "",
  },
  onLoad(options) {
    const kind = options.kind as FormKind;
    if (!formConfig[kind]) {
      wx.navigateBack();
      return;
    }
    const today = new Date();
    const end = new Date();
    end.setDate(end.getDate() + 14);
    this.setData({
      kind,
      config: formConfig[kind],
      start: localDate(today),
      end: localDate(end),
    });
    wx.setNavigationBarTitle({ title: formConfig[kind].title });
  },
  input(e: WechatMiniprogram.TextareaInput) {
    this.setData({ content: e.detail.value || "" });
  },
  dateChange(e: WechatMiniprogram.PickerChange) {
    this.setData({ date: String(e.detail.value) });
  },
  periodChange(e: WechatMiniprogram.PickerChange) {
    this.setData({ period: Number(e.detail.value) });
  },
  async submit() {
    if (this.data.busy || !requireLogin()) return;
    const { kind, content, date, period, start, end } = this.data;
    const error = validateForm(kind, content, date, start, end);
    if (error) {
      this.setData({ error });
      return;
    }
    this.setData({ busy: true, error: "" });
    try {
      const result = await request<{ id: number }>("/items", "POST", {
        kind,
        content: content.trim(),
        ...(kind === "appointment"
          ? { visit_date: date, period: period === 0 ? "am" : "pm" }
          : {}),
      });
      wx.redirectTo({ url: `/pages/detail/detail?id=${result.id}` });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ busy: false });
    }
  },
});
