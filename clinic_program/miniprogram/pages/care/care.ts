import {
  Item,
  Profile,
  errorText,
  hasSession,
  openItem,
  requireLogin,
  snapshot,
} from "../../api/portal";
import { isPositiveHistory } from "../../utils/format";

type RecordTab = "visit" | "care" | "question";

function formatShortDate(raw?: string | null): string {
  if (!raw) return "";
  const matched = raw.match(/(\d{4})-(\d{2})-(\d{2})/);
  if (matched) {
    return `${Number(matched[2])}月${Number(matched[3])}日`;
  }
  return raw.slice(0, 10);
}

Page({
  data: {
    profile: null as Profile | null,
    ageLabel: "",
    genderText: "未填写",
    allergySummary: "无记录",
    allergyPositive: false,
    latestVisitDate: "暂无",
    items: [] as Item[],
    visible: [] as Item[],
    filter: "visit" as RecordTab,
    loading: false,
    error: "",
    loggedIn: false,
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
    this.setData({
      loggedIn,
      error: "",
      loading: true,
    });
    if (!loggedIn) {
      this.setData({
        profile: null,
        items: [],
        visible: [],
        loading: false,
      });
      return;
    }

    try {
      const data = await snapshot();
      const p = data.profile || null;
      const items = (data.items || []).filter((i) =>
        ["visit", "care", "question"].includes(i.kind),
      );
      const registers = data.registers || [];

      let latestVisitDate = "暂无";
      const latestVisitItem = items.find((i) => i.kind === "visit");
      if (latestVisitItem?.visit_date || latestVisitItem?.created_at) {
        latestVisitDate = formatShortDate(
          latestVisitItem.visit_date || latestVisitItem.created_at,
        );
      } else if (registers.length > 0 && registers[0].visit_date) {
        latestVisitDate = formatShortDate(registers[0].visit_date);
      }

      const ageLabel =
        p && typeof p.age === "number" && p.age >= 0 ? `${p.age}岁` : "";
      const genderText =
        p?.gender === 2 ? "女" : p?.gender === 1 ? "男" : "未填写";
      const allergyRaw = (p?.allergy_history || "").trim();
      const allergyPositive = isPositiveHistory(allergyRaw);
      const allergySummary = allergyRaw
        ? allergyRaw.length > 6
          ? allergyRaw.slice(0, 6) + "…"
          : allergyRaw
        : "无过敏史";

      const filter = this.data.filter;
      this.setData({
        profile: p,
        ageLabel,
        genderText,
        allergySummary,
        allergyPositive,
        latestVisitDate,
        items,
        visible: items.filter((i) => i.kind === filter),
      });
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },

  filterItems(event: WechatMiniprogram.TouchEvent) {
    const filter = (event.currentTarget.dataset.filter || "visit") as RecordTab;
    this.setData({
      filter,
      visible: this.data.items.filter((i) => i.kind === filter),
    });
  },

  editProfile() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/profile-edit/profile-edit" });
    }
  },

  login() {
    requireLogin();
  },

  openItem,

  create(event: WechatMiniprogram.TouchEvent) {
    const kind = String(event.currentTarget.dataset.kind || "question");
    if (requireLogin()) {
      wx.navigateTo({ url: `/pages/form/form?kind=${kind}` });
    }
  },
});
