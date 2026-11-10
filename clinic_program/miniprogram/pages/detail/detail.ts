import {
  Item,
  snapshot,
  request,
  hasSession,
  requireLogin,
  errorText,
} from "../../api/portal";
Page({
  data: {
    id: 0,
    item: null as Item | null,
    loading: true,
    error: "",
    busy: false,
    loggedIn: false,
  },
  onLoad(options) {
    this.setData({ id: Number(options.id) });
  },
  onShow() {
    this.load();
  },
  async load() {
    this.setData({ loading: true, error: "", item: null, loggedIn: hasSession() });
    if (!hasSession()) {
      this.setData({ loading: false, error: "请先登录后查看" });
      return;
    }
    try {
      const data = await snapshot();
      const item = data.items.find((i) => i.id === this.data.id);
      if (!item) throw new Error("记录不存在或尚未发布");
      this.setData({ item });
      if (item.kind === "message" && !item.read_at)
        await request(`/items/${item.id}/action`, "POST", { action: "read" });
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },
  async applyAction(action: string) {
    if (this.data.busy || !requireLogin()) return;
    this.setData({ busy: true, error: "" });
    try {
      await request(`/items/${this.data.id}/action`, "POST", { action });
      await this.load();
      wx.showToast({ title: "已保存", icon: "success" });
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ busy: false });
    }
  },
  action(e: WechatMiniprogram.TouchEvent) {
    const action = e.currentTarget.dataset.action as string;
    if (action === "cancel") {
      wx.showModal({
        title: "取消预约申请",
        content: "取消后如仍需就诊，可以重新提交申请。",
        success: (r) => {
          if (r.confirm) this.applyAction(action);
        },
      });
    } else {
      this.applyAction(action);
    }
  },
  ask() {
    if (requireLogin())
      wx.navigateTo({ url: "/pages/form/form?kind=question" });
  },
  login() {
    requireLogin();
  },
});
