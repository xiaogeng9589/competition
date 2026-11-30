import {
  Item,
  RegisterItem,
  cancelRegister,
  errorText,
  hasSession,
  openItem,
  requireLogin,
  snapshot,
} from "../../api/portal";
import { decorateRegister } from "../../utils/format";

type VisitFilter = "register" | "records";
type DecoratedRegister = RegisterItem & { tone: string; whenLabel: string };

Page({
  data: {
    registers: [] as DecoratedRegister[],
    records: [] as Item[],
    filter: "register" as VisitFilter,
    loading: true,
    error: "",
    loggedIn: false,
    busyId: 0,
  },

  onShow() {
    this.load();
  },

  async onPullDownRefresh() {
    await this.load();
    wx.stopPullDownRefresh();
  },

  async load() {
    const loggedIn = hasSession();
    this.setData({ loading: true, error: "", loggedIn });
    if (!loggedIn) {
      this.setData({
        loading: false,
        registers: [],
        records: [],
      });
      return;
    }
    try {
      const data = await snapshot();
      const records = (data.items || []).filter((i) =>
        ["visit", "precheck", "appointment"].includes(i.kind),
      );
      const registers = (data.registers || []).map((r) => decorateRegister(r));
      this.setData({ registers, records });
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },

  switchTab(e: WechatMiniprogram.TouchEvent) {
    const filter = e.currentTarget.dataset.filter as VisitFilter;
    if (filter && filter !== this.data.filter) {
      this.setData({ filter });
    }
  },

  goRegister() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/register/register" });
    }
  },

  goPrecheck() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/form/form?kind=precheck" });
    }
  },

  cancel(e: WechatMiniprogram.TouchEvent) {
    const id = Number(e.currentTarget.dataset.id);
    if (!id || this.data.busyId) return;
    wx.showModal({
      title: "确认取消挂号",
      content: "取消后该号源将立即释放，如需就诊可重新在线挂号。",
      success: async (r) => {
        if (!r.confirm) return;
        this.setData({ busyId: id, error: "" });
        try {
          await cancelRegister(id);
          wx.showToast({ title: "已取消挂号", icon: "success" });
          await this.load();
        } catch (err) {
          this.setData({ error: errorText(err) });
        } finally {
          this.setData({ busyId: 0 });
        }
      },
    });
  },

  login() {
    requireLogin();
  },

  openItem,
});
