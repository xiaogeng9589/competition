import {
  Clinic,
  RegisterItem,
  applyClinicTitle,
  cachedClinic,
  errorText,
  getClinic,
  hasSession,
  requireLogin,
  setClinicId,
  snapshot,
} from "../../api/portal";
import { decorateRegister } from "../../utils/format";

type DecoratedRegister = RegisterItem & { tone: string; whenLabel: string };

interface ServiceEntry {
  key: string;
  name: string;
  char: string;
  tone: string;
  badge?: number;
  soon?: boolean;
}

function buildServices(careCount: number): ServiceEntry[] {
  return [
    { key: "register", name: "我的挂号", char: "号", tone: "blue" },
    { key: "precheck", name: "诊前补充", char: "诊", tone: "orange" },
    { key: "profile", name: "健康档案", char: "档", tone: "purple" },
    { key: "care", name: "诊后服务", char: "护", tone: "teal", badge: careCount },
    { key: "messages", name: "消息通知", char: "信", tone: "blue" },
    { key: "clinic", name: "诊所信息", char: "院", tone: "green" },
    { key: "ai", name: "AI 健康助手", char: "AI", tone: "gray", soon: true },
    { key: "report", name: "检查报告", char: "报", tone: "gray", soon: true },
  ];
}

function splitScopes(scope?: string): string[] {
  if (!scope) return [];
  return scope
    .split(/[、,，\s]+/)
    .map((s) => s.trim())
    .filter(Boolean);
}

Page({
  data: {
    clinic: null as Clinic | null,
    scopes: [] as string[],
    activeQueue: null as DecoratedRegister | null,
    upcomingRegister: null as DecoratedRegister | null,
    loggedIn: false,
    loading: true,
    error: "",
    services: buildServices(0),
  },

  onLoad(options?: Record<string, string | undefined>) {
    let incomingId = Number(options?.clinic_id || 0);
    if (!incomingId && options?.scene) {
      const decoded = decodeURIComponent(options.scene);
      const m = decoded.match(/(?:clinic_id|c)=(\d+)/);
      if (m) incomingId = Number(m[1]);
    }
    if (Number.isInteger(incomingId) && incomingId > 0) {
      setClinicId(incomingId);
    }
    const cached = cachedClinic();
    if (cached && (!incomingId || cached.id === incomingId)) {
      this.setData({
        clinic: cached,
        scopes: splitScopes(cached.scope),
      });
      applyClinicTitle(cached);
    }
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
      activeQueue: null,
      upcomingRegister: null,
    });
    try {
      const res = await getClinic();
      this.setData({
        clinic: res.clinic,
        scopes: splitScopes(res.clinic?.scope),
      });
      applyClinicTitle(res.clinic);

      if (hasSession()) {
        const data = await snapshot();
        const careCount = data.items.filter(
          (i) => i.kind === "care" && i.status !== "understood",
        ).length;
        this.setData({
          activeQueue: data.active_queue
            ? decorateRegister(data.active_queue)
            : null,
          upcomingRegister: data.upcoming_register
            ? decorateRegister(data.upcoming_register)
            : null,
          services: buildServices(careCount),
        });
      } else {
        this.setData({ services: buildServices(0) });
      }
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },

  callClinic() {
    const phone = this.data.clinic?.phone;
    if (phone) wx.makePhoneCall({ phoneNumber: phone });
  },

  copyAddress() {
    const address = this.data.clinic?.address;
    if (address) wx.setClipboardData({ data: address });
  },

  book() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/register/register" });
    }
  },

  visits() {
    wx.switchTab({ url: "/pages/visits/visits" });
  },

  login() {
    requireLogin();
  },

  openService(e: WechatMiniprogram.TouchEvent) {
    const key = String(e.currentTarget.dataset.key || "");
    if (key === "register") {
      wx.switchTab({ url: "/pages/visits/visits" });
    } else if (key === "precheck") {
      if (requireLogin()) wx.navigateTo({ url: "/pages/form/form?kind=precheck" });
    } else if (key === "profile") {
      if (requireLogin()) wx.navigateTo({ url: "/pages/profile-edit/profile-edit" });
    } else if (key === "care") {
      wx.switchTab({ url: "/pages/care/care" });
    } else if (key === "messages") {
      if (requireLogin()) wx.navigateTo({ url: "/pages/messages/messages" });
    } else if (key === "clinic") {
      wx.navigateTo({ url: "/pages/clinic/clinic" });
    } else {
      wx.showToast({ title: "功能建设中，敬请期待", icon: "none" });
    }
  },
});
