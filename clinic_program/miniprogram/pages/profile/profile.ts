import {
  Profile,
  snapshot,
  hasSession,
  requireLogin,
  logout,
  errorText,
} from "../../api/portal";
Page({
  data: {
    profile: null as Profile | null,
    loading: false,
    error: "",
    maskedPhone: "",
  },
  onShow() {
    this.load();
  },
  async load() {
    this.setData({ profile: null, error: "", loading: true });
    try {
      if (hasSession()) {
        const data = await snapshot();
        this.setData({
          profile: data.profile,
          maskedPhone: data.profile.phone.replace(
            /(\d{3})\d{4}(\d{4})/,
            "$1****$2",
          ),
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
  messages() {
    if (requireLogin()) wx.navigateTo({ url: "/pages/messages/messages" });
  },
  clinic() {
    wx.navigateTo({ url: "/pages/clinic/clinic" });
  },
  privacy() {
    wx.showModal({
      title: "个人信息与演示说明",
      content:
        "本原型使用虚构患者账号。仅能访问本人已发布的服务资料。预约、问题和理解反馈保存在项目后台，供本诊所授权岗位处理。退出登录会撤销当前会话。需要修改本人档案或删除数据时，请联系诊所工作人员。",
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
