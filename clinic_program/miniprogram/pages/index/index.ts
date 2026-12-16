import {
  Clinic,
  DoctorOption,
  RegisterItem,
  applyClinicTitle,
  cachedClinic,
  errorText,
  getClinic,
  getDoctors,
  hasSession,
  photoTypeLabel,
  requireLogin,
  resolveAssetUrl,
  setClinicId,
  snapshot,
} from "../../api/portal";
import { decorateRegister } from "../../utils/format";

type DecoratedRegister = RegisterItem & { tone: string; whenLabel: string };

interface ClinicPhotoView {
  url: string;
  type: string;
  label: string;
}

interface DoctorCardView extends DoctorOption {
  avatarUrl: string;
  initial: string;
  title: string;
  on_duty_today: boolean;
  tone: string;
}

interface ServiceEntry {
  key: string;
  name: string;
  char: string;
  tone: string;
  badge?: number;
  soon?: boolean;
}

const DOCTOR_TONES = ["mint", "peach", "lavender", "mint"];

function timeGreeting(): string {
  const hour = new Date().getHours();
  if (hour < 11) return "早安";
  if (hour < 14) return "午安";
  if (hour < 18) return "下午好";
  return "晚上好";
}

function buildServices(careCount: number, unreadMessages: number): ServiceEntry[] {
  return [
    { key: "register", name: "我的挂号", char: "号", tone: "green" },
    { key: "precheck", name: "诊前补充", char: "诊", tone: "orange" },
    { key: "profile", name: "健康档案", char: "档", tone: "purple" },
    { key: "messages", name: "消息通知", char: "信", tone: "gray", badge: unreadMessages },
    { key: "care", name: "诊后服务", char: "护", tone: "teal", badge: careCount },
    { key: "clinic", name: "诊所信息", char: "院", tone: "green" },
    { key: "ai", name: "AI 问诊", char: "AI", tone: "orange" },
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

function buildClinicPhotos(clinic: Clinic | null): ClinicPhotoView[] {
  const list = clinic?.clinic_photos || [];
  const photos: ClinicPhotoView[] = [];
  for (const item of list) {
    const url = resolveAssetUrl(item.url);
    if (!url) continue;
    photos.push({
      url,
      type: item.type || "other",
      label: photoTypeLabel(item.type),
    });
  }
  if (!photos.length && clinic?.front_photo) {
    const url = resolveAssetUrl(clinic.front_photo);
    if (url) {
      photos.push({ url, type: "front", label: "诊所门面" });
    }
  }
  return photos;
}

function clinicInitialOf(clinic: Clinic | null): string {
  const name = (clinic?.short_name || clinic?.name || "诊").trim();
  return name.slice(0, 1) || "诊";
}

Page({
  data: {
    greeting: timeGreeting(),
    patientName: "",
    clinic: null as Clinic | null,
    clinicInitial: "诊",
    photos: [] as ClinicPhotoView[],
    currentPhoto: 0,
    scopes: [] as string[],
    visibleScopes: [] as string[],
    extraScopeCount: 0,
    doctors: [] as DoctorCardView[],
    onDutyCount: 0,
    activeQueue: null as DecoratedRegister | null,
    upcomingRegister: null as DecoratedRegister | null,
    careCount: 0,
    unreadMessages: 0,
    loggedIn: false,
    loading: true,
    error: "",
    services: buildServices(0, 0),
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
      const scopes = splitScopes(cached.scope);
      this.setData({
        clinic: cached,
        clinicInitial: clinicInitialOf(cached),
        photos: buildClinicPhotos(cached),
        currentPhoto: 0,
        scopes,
        visibleScopes: scopes.slice(0, 6),
        extraScopeCount: Math.max(0, scopes.length - 6),
      });
      applyClinicTitle(cached);
    }
  },

  onShow() {
    this.setData({ greeting: timeGreeting() });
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
      const [clinicRes, doctorsRes] = await Promise.all([
        getClinic(),
        getDoctors().catch(() => null),
      ]);
      const clinic = clinicRes.clinic;
      const doctors: DoctorCardView[] = (doctorsRes?.doctors || []).map((d, idx) => ({
        ...d,
        avatarUrl: resolveAssetUrl(d.avatar),
        initial: (d.name || "医").slice(0, 1),
        title: (d.title || "执业医师").trim(),
        on_duty_today: Boolean(d.on_duty_today),
        tone: DOCTOR_TONES[idx % DOCTOR_TONES.length],
      }));
      const onDutyCount = doctors.filter((d) => d.on_duty_today).length;

      const scopes = splitScopes(clinic?.scope);
      this.setData({
        clinic,
        clinicInitial: clinicInitialOf(clinic),
        photos: buildClinicPhotos(clinic),
        currentPhoto: 0,
        scopes,
        visibleScopes: scopes.slice(0, 6),
        extraScopeCount: Math.max(0, scopes.length - 6),
        doctors,
        onDutyCount,
      });
      applyClinicTitle(clinic);

      if (hasSession()) {
        const data = await snapshot();
        const careCount = data.items.filter(
          (i) => i.kind === "care" && i.status !== "understood",
        ).length;
        const unreadMessages = data.items.filter(
          (i) => i.kind === "message" && !i.read_at,
        ).length;
        this.setData({
          patientName: data.profile?.name || "",
          careCount,
          unreadMessages,
          activeQueue: data.active_queue
            ? decorateRegister(data.active_queue)
            : null,
          upcomingRegister: data.upcoming_register
            ? decorateRegister(data.upcoming_register)
            : null,
          services: buildServices(careCount, unreadMessages),
        });
      } else {
        this.setData({
          patientName: "",
          careCount: 0,
          unreadMessages: 0,
          services: buildServices(0, 0),
        });
      }
    } catch (e) {
      this.setData({ error: errorText(e), loggedIn: hasSession() });
    } finally {
      this.setData({ loading: false });
    }
  },

  onPhotoChange(e: WechatMiniprogram.SwiperChange) {
    this.setData({ currentPhoto: Number(e.detail.current || 0) });
  },

  previewClinicPhoto(e: WechatMiniprogram.TouchEvent) {
    const urls = this.data.photos.map((p) => p.url);
    if (!urls.length) return;
    const idx = Number(e.currentTarget.dataset.index || 0);
    wx.previewImage({
      current: urls[idx] || urls[0],
      urls,
    });
  },

  onDoctorPhotoTap(e: WechatMiniprogram.TouchEvent) {
    const avatar = String(e.currentTarget.dataset.avatar || "");
    const doctorId = Number(e.currentTarget.dataset.id || 0);
    if (avatar) {
      const urls = this.data.doctors
        .map((d) => d.avatarUrl)
        .filter((u): u is string => Boolean(u));
      wx.previewImage({
        current: avatar,
        urls: urls.length ? urls : [avatar],
      });
      return;
    }
    if (doctorId && requireLogin()) {
      wx.navigateTo({ url: `/pages/register/register?doctor_id=${doctorId}` });
    }
  },

  bookDoctor(e: WechatMiniprogram.TouchEvent) {
    const doctorId = Number(e.currentTarget.dataset.id || 0);
    if (!requireLogin()) return;
    const url = doctorId
      ? `/pages/register/register?doctor_id=${doctorId}`
      : "/pages/register/register";
    wx.navigateTo({ url });
  },

  callClinic() {
    const phone = this.data.clinic?.phone;
    if (phone) wx.makePhoneCall({ phoneNumber: phone });
  },

  copyAddress() {
    const address = this.data.clinic?.address;
    if (address) wx.setClipboardData({ data: address });
  },

  openClinicDetail() {
    wx.navigateTo({ url: "/pages/clinic/clinic" });
  },

  openMessages() {
    if (!requireLogin()) return;
    wx.navigateTo({ url: "/pages/messages/messages" });
  },

  openAiDoctor() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/ai-doctor/ai-doctor" });
    }
  },

  openCare() {
    wx.switchTab({ url: "/pages/care/care" });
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
    } else if (key === "ai") {
      if (requireLogin()) wx.navigateTo({ url: "/pages/ai-doctor/ai-doctor" });
    } else {
      wx.showToast({ title: "功能建设中，敬请期待", icon: "none" });
    }
  },
});
