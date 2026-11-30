import {
  cachedClinic,
  clinicTitle,
  errorText,
  getClinic,
  phoneLogin,
} from "../../api/portal";

Page({
  data: {
    clinicName: clinicTitle(null),
    phone: "",
    code: "",
    name: "",
    agreed: true,
    busy: false,
    error: "",
    enabled: false,
    demoPhones: [
      { label: "小禾 19900000901", phone: "19900000901" },
      { label: "星禾 19900003008", phone: "19900003008" },
    ],
  },

  async onLoad() {
    const cached = cachedClinic();
    if (cached) {
      this.setData({ clinicName: clinicTitle(cached) });
    }
    try {
      const r = await getClinic();
      this.setData({
        enabled: r.demo_enabled,
        clinicName: clinicTitle(r.clinic),
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    }
  },

  inputPhone(e: WechatMiniprogram.Input) {
    this.setData({ phone: (e.detail.value || "").trim() });
  },

  inputCode(e: WechatMiniprogram.Input) {
    this.setData({ code: (e.detail.value || "").trim() });
  },

  inputName(e: WechatMiniprogram.Input) {
    this.setData({ name: e.detail.value || "" });
  },

  fillDemo(e: WechatMiniprogram.TouchEvent) {
    const phone = String(e.currentTarget.dataset.phone || "");
    if (!phone) return;
    this.setData({ phone, code: "123456", error: "" });
  },

  sendCode() {
    if (!/^1\d{10}$/.test(this.data.phone)) {
      this.setData({ error: "请先输入正确的11位手机号" });
      return;
    }
    this.setData({ code: "123456", error: "" });
    wx.showToast({ title: "演示验证码：123456", icon: "none" });
  },

  toggleConsent() {
    this.setData({ agreed: !this.data.agreed });
  },

  async submit() {
    if (this.data.busy || !this.data.enabled) return;
    if (!this.data.agreed) {
      this.setData({ error: "请先阅读并同意演示数据说明" });
      return;
    }
    if (!/^1\d{10}$/.test(this.data.phone)) {
      this.setData({ error: "请输入正确的11位手机号" });
      return;
    }
    if (!this.data.code) {
      this.setData({ error: "请输入验证码（演示验证码为 123456）" });
      return;
    }

    this.setData({ busy: true, error: "" });
    try {
      const res = await phoneLogin(
        this.data.phone,
        this.data.code,
        this.data.name,
      );
      if (res.is_new) {
        wx.showModal({
          title: "已自动建档",
          content: "已为您在当前诊所建立基础健康档案，是否立即完善性别、出生日期与过敏史？",
          confirmText: "去完善",
          cancelText: "稍后",
          success: (r) => {
            if (r.confirm) {
              wx.redirectTo({ url: "/pages/profile-edit/profile-edit" });
            } else {
              wx.navigateBack({
                fail() {
                  wx.switchTab({ url: "/pages/index/index" });
                },
              });
            }
          },
        });
      } else {
        wx.navigateBack({
          fail() {
            wx.switchTab({ url: "/pages/index/index" });
          },
        });
      }
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ busy: false });
    }
  },
});
