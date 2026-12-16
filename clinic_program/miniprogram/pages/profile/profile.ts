import {
  Profile,
  errorText,
  hasSession,
  logout,
  requireLogin,
  snapshot,
} from "../../api/portal";
import { isPositiveHistory, maskPhone } from "../../utils/format";

Page({
  data: {
    profile: null as Profile | null,
    loading: false,
    error: "",
    maskedPhone: "",
    avatarChar: "?",
    genderText: "未填写",
    ageText: "未填写",
    ageShortText: "未填写",
    allergyPositive: false,
    registerCount: 0,
  },

  onShow() {
    this.load();
  },

  async load() {
    this.setData({ profile: null, error: "", loading: true });
    try {
      if (hasSession()) {
        const data = await snapshot();
        const p = data.profile;
        const name = (p.name || "").trim();
        let ageText = "未填写";
        if (typeof p.age === "number" && p.age >= 0 && p.birth_date) {
          ageText = `${p.age} 岁 · ${p.birth_date}`;
        } else if (typeof p.age === "number" && p.age >= 0) {
          ageText = `${p.age} 岁`;
        } else if (p.birth_date) {
          ageText = p.birth_date;
        }
        let ageShortText = "未填写";
        if (typeof p.age === "number" && p.age >= 0) {
          ageShortText = `${p.age} 岁`;
        } else if (p.birth_date) {
          ageShortText = p.birth_date;
        }
        this.setData({
          profile: p,
          avatarChar: name ? name.slice(-1) : "患",
          maskedPhone: maskPhone(p.phone),
          genderText: p.gender === 2 ? "女" : p.gender === 1 ? "男" : "未填写",
          ageText,
          ageShortText,
          allergyPositive: isPositiveHistory(p.allergy_history),
          registerCount: (data.registers || []).filter((r) => r.status !== 4)
            .length,
        });
      }
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ loading: false });
    }
  },

  async onPullDownRefresh() {
    await this.load();
    wx.stopPullDownRefresh();
  },

  login() {
    requireLogin();
  },

  editProfile() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/profile-edit/profile-edit" });
    }
  },

  visits() {
    wx.switchTab({ url: "/pages/visits/visits" });
  },

  openAiDoctor() {
    if (requireLogin()) wx.navigateTo({ url: "/pages/ai-doctor/ai-doctor" });
  },

  messages() {
    if (requireLogin()) wx.navigateTo({ url: "/pages/messages/messages" });
  },

  clinic() {
    wx.navigateTo({ url: "/pages/clinic/clinic" });
  },

  privacy() {
    wx.showModal({
      title: "隐私与演示说明",
      content:
        "仅访问本人已绑定的诊所健康档案与挂号资料，严禁自动认领他人档案，也不展示内部未核实病历草稿。自助完善的过敏史与既往史将同步诊所工作台，姓名与手机号变更需由诊所核实。",
      showCancel: false,
    });
  },

  logout() {
    wx.showModal({
      title: "退出登录",
      content: "退出后将无法查看个人就诊资料，是否继续？",
      success: async (r) => {
        if (!r.confirm) return;
        try {
          await logout();
          await this.load();
        } catch (e) {
          this.setData({ error: errorText(e) });
        }
      },
    });
  },
});
