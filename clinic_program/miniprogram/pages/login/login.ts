import {
  cachedClinic,
  clinicTitle,
  errorText,
  getClinic,
  phoneLogin,
  wechatPhoneLogin,
} from "../../api/portal";

function initialOf(name: string): string {
  const clean = (name || "").trim();
  return clean.slice(0, 1) || "诊";
}

Page({
  data: {
    clinicName: clinicTitle(null),
    clinicInitial: initialOf(clinicTitle(null)),
    phone: "",
    code: "",
    name: "",
    agreed: true,
    busy: false,
    error: "",
    enabled: false,
    showSmsLogin: false,
    demoPhones: [
      { label: "小禾 19900000901", phone: "19900000901" },
      { label: "星禾 19900003008", phone: "19900003008" },
    ],
  },

  async onLoad() {
    const cached = cachedClinic();
    if (cached) {
      const title = clinicTitle(cached);
      this.setData({ clinicName: title, clinicInitial: initialOf(title) });
    }
    try {
      const r = await getClinic();
      const title = clinicTitle(r.clinic);
      this.setData({
        enabled: r.demo_enabled,
        clinicName: title,
        clinicInitial: initialOf(title),
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    }
  },

  promptConsent() {
    this.setData({ error: "请先勾选下方的服务协议与隐私保护说明" });
    wx.showToast({ title: "请先同意协议说明", icon: "none" });
  },

  toggleSmsPanel() {
    this.setData({
      showSmsLogin: !this.data.showSmsLogin,
      error: "",
    });
  },

  finishLogin(isNew: boolean, demoFallback = false) {
    if (demoFallback) {
      wx.showToast({ title: "演示环境已模拟微信授权登录", icon: "none" });
    }
    if (isNew) {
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
      return;
    }
    wx.navigateBack({
      fail() {
        wx.switchTab({ url: "/pages/index/index" });
      },
    });
  },

  async onGetPhoneNumber(e: WechatMiniprogram.ButtonGetPhoneNumber) {
    if (this.data.busy) return;
    if (!this.data.agreed) {
      this.promptConsent();
      return;
    }

    const detail = (e.detail || {}) as { errMsg?: string; code?: string };
    const errMsg = String(detail.errMsg || "");
    const wxCode = String(detail.code || "");

    if (!wxCode) {
      if (errMsg.includes("deny") || errMsg.includes("cancel")) {
        this.setData({ error: "已取消微信手机号授权，您也可以点击下方使用其他手机号登录" });
        return;
      }
      // 开发者工具测试号或未认证小程序无 getPhoneNumber 权限时，平滑展开手机号登录并提示
      this.setData({
        showSmsLogin: true,
        error: "当前小程序账号暂未开通微信手机号组件权限（需已认证非个人小程序），已为您切换至手机号登录",
      });
      return;
    }

    this.setData({ busy: true, error: "" });
    try {
      const res = await wechatPhoneLogin(wxCode);
      this.finishLogin(res.is_new, Boolean(res.demo_fallback));
    } catch (err) {
      this.setData({
        error: errorText(err),
        showSmsLogin: true,
      });
    } finally {
      this.setData({ busy: false });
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
    this.setData({ agreed: !this.data.agreed, error: "" });
  },

  async submit() {
    if (this.data.busy || !this.data.enabled) return;
    if (!this.data.agreed) {
      this.promptConsent();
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
      this.finishLogin(res.is_new);
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ busy: false });
    }
  },
});
