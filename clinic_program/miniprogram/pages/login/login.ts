import { login, request, errorText } from "../../api/portal";
Page({
  data: {
    username: "patient_demo",
    password: "",
    agreed: false,
    busy: false,
    error: "",
    enabled: false,
  },
  async onLoad() {
    try {
      const r = await request<{ demo_enabled: boolean }>("/clinic");
      this.setData({ enabled: r.demo_enabled });
    } catch (e) {
      this.setData({ error: errorText(e) });
    }
  },
  username(e: WechatMiniprogram.Input) {
    this.setData({ username: e.detail.value });
  },
  password(e: WechatMiniprogram.Input) {
    this.setData({ password: e.detail.value });
  },
  consent(e: WechatMiniprogram.CustomEvent<{ checked: boolean }>) {
    this.setData({ agreed: e.detail.checked });
  },
  async submit() {
    if (this.data.busy) return;
    if (!this.data.agreed) {
      this.setData({ error: "请先阅读并同意本次演示的数据说明" });
      return;
    }
    if (!this.data.password) {
      this.setData({ error: "请输入演示密码" });
      return;
    }
    this.setData({ busy: true, error: "" });
    try {
      await login(this.data.username.trim(), this.data.password);
      wx.navigateBack({
        fail() {
          wx.switchTab({ url: "/pages/index/index" });
        },
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ busy: false });
    }
  },
});
