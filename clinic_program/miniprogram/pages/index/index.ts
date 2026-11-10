import {
  Clinic,
  Item,
  request,
  snapshot,
  hasSession,
  requireLogin,
  openItem,
  errorText,
} from "../../api/portal";
Page({
  data: {
    clinic: null as Clinic | null,
    current: null as Item | null,
    loggedIn: false,
    loading: true,
    error: "",
    careCount: 0,
  },
  onShow() {
    this.load();
  },
  async onPullDownRefresh() {
    await this.load();
    wx.stopPullDownRefresh();
  },
  async load() {
    this.setData({
      loading: true,
      error: "",
      loggedIn: hasSession(),
      current: null,
      careCount: 0,
    });
    try {
      const result = await request<{ clinic: Clinic }>("/clinic");
      this.setData({ clinic: result.clinic });
      if (hasSession()) {
        const data = await snapshot();
        this.setData({
          current:
            data.items.find(
              (i) => i.kind === "appointment" && i.status === "pending",
            ) || null,
          careCount: data.items.filter(
            (i) => i.kind === "care" && i.status !== "understood",
          ).length,
        });
      }
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },
  book() {
    if (requireLogin())
      wx.navigateTo({ url: "/pages/form/form?kind=appointment" });
  },
  precheck() {
    if (requireLogin())
      wx.navigateTo({ url: "/pages/form/form?kind=precheck" });
  },
  visits() {
    wx.switchTab({ url: "/pages/visits/visits" });
  },
  care() {
    wx.switchTab({ url: "/pages/care/care" });
  },
  messages() {
    if (requireLogin()) wx.navigateTo({ url: "/pages/messages/messages" });
  },
  clinic() {
    wx.navigateTo({ url: "/pages/clinic/clinic" });
  },
  login() {
    requireLogin();
  },
  openItem,
});
