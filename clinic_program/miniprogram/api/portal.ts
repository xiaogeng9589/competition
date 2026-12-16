export const API_BASE = "http://127.0.0.1:3006/api/patient-portal";
const API_ORIGIN = API_BASE.replace(/\/api\/patient-portal\/?$/, "");
const TOKEN_KEY = "guizhen.patient.token";
const CLINIC_KEY = "portal.clinic";
const CLINIC_ID_KEY = "portal.clinic_id";

export interface ClinicPhoto {
  url: string;
  type: "front" | "interior" | "other";
}

export interface Clinic {
  id?: number;
  name: string;
  short_name?: string;
  scope?: string;
  address: string;
  phone: string;
  hours: string;
  description: string;
  logo?: string;
  audit_status?: number;
  medical_institution_code?: string;
  clinic_photos?: ClinicPhoto[];
  front_photo?: string;
}

export function resolveAssetUrl(url?: string | null): string {
  const trimmed = (url || "").trim();
  if (!trimmed) return "";
  if (/^(https?:|data:|wxfile:)/i.test(trimmed)) return trimmed;
  return `${API_ORIGIN}${trimmed.startsWith("/") ? "" : "/"}${trimmed}`;
}

export function photoTypeLabel(type?: string): string {
  if (type === "front") return "门面照片";
  if (type === "interior") return "室内照片";
  return "其他照片";
}

export interface Profile {
  id?: number;
  name: string;
  phone: string;
  gender: number;
  age?: number | null;
  birth_date?: string;
  address?: string;
  allergy_history: string;
  past_history?: string;
}

export interface DoctorOption {
  doctor_id: number;
  name: string;
  avatar?: string;
  gender?: number;
  title?: string;
  dept_id: number;
  dept_name: string;
  fee: string;
  on_duty_today?: boolean;
}

export interface AvailableDate {
  date: string;
  short: string;
  label: string;
  weekday: string;
}

export interface DoctorsPayload {
  booking_enabled: boolean;
  booking_mode: string;
  booking_interval: number;
  release_days: number;
  available_dates: AvailableDate[];
  doctors: DoctorOption[];
}

export interface SlotOption {
  period: "am" | "pm" | "night";
  label: string;
  time_range: string;
  max: number;
  used: number;
  remaining: number;
  available: boolean;
  reason?: string | null;
  times: string[];
}

export interface SlotsPayload {
  scheduled: boolean;
  booking_enabled: boolean;
  booking_mode: string;
  reason?: string | null;
  slots: SlotOption[];
}

export interface RegisterItem {
  id: number;
  queue_no: string;
  doctor_id: number;
  doctor_name: string;
  dept_id: number;
  dept_name: string;
  visit_date: string;
  time_period: "am" | "pm" | "night";
  period_label: string;
  visit_time: string | null;
  visit_kind: string;
  fee: string;
  status: number;
  status_label: string;
  ahead_count: number;
  can_cancel: boolean;
  cancel_reason: string | null;
  register_time: string;
  tone?: string;
  whenLabel?: string;
}

export interface Item {
  id: number;
  kind: string;
  title: string;
  content: string;
  status: string;
  visit_date: string | null;
  period: string | null;
  reply: string | null;
  read_at: string | null;
  created_at: string;
  statusLabel?: string;
  dateLabel?: string;
  tone?: string;
}

export interface Snapshot {
  profile: Profile;
  items: Item[];
  registers?: RegisterItem[];
  active_queue?: RegisterItem | null;
  upcoming_register?: RegisterItem | null;
}

interface Envelope<T> {
  code: number;
  data: T;
  msg?: string;
  message?: string;
  errors?: Record<string, string[]>;
}

export const hasSession = () => Boolean(wx.getStorageSync(TOKEN_KEY));
export const clearSession = () => wx.removeStorageSync(TOKEN_KEY);

export function getClinicId(): number | null {
  try {
    const raw = Number(wx.getStorageSync(CLINIC_ID_KEY));
    return Number.isInteger(raw) && raw > 0 ? raw : null;
  } catch {
    return null;
  }
}

export function setClinicId(id: number) {
  if (!Number.isInteger(id) || id <= 0) return;
  const prev = getClinicId();
  if (typeof wx !== "undefined" && wx.setStorageSync) {
    wx.setStorageSync(CLINIC_ID_KEY, id);
  }
  if (prev && prev !== id) {
    clearSession();
  }
}

export function request<T>(
  path: string,
  method: "GET" | "POST" | "PUT" = "GET",
  data?: object,
  timeout = 15000,
): Promise<T> {
  const token = wx.getStorageSync(TOKEN_KEY);
  const clinicId = getClinicId();
  const header: Record<string, string> = {
    Accept: "application/json",
    "Content-Type": "application/json",
    Authorization: token ? `Bearer ${token}` : "",
  };
  if (clinicId) {
    header["X-Clinic-Id"] = String(clinicId);
  }
  return new Promise((resolve, reject) => {
    wx.request<Envelope<T>>({
      url: API_BASE + path,
      method,
      data,
      header,
      timeout,
      success(res) {
        if (res.statusCode === 401) clearSession();
        if (res.statusCode >= 200 && res.statusCode < 300) {
          resolve(res.data.data);
        } else {
          const firstFieldError = res.data?.errors
            ? Object.values(res.data.errors).flat()[0]
            : "";
          reject(
            new Error(
              firstFieldError ||
                res.data?.msg ||
                res.data?.message ||
                "服务暂时不可用，请稍后重试",
            ),
          );
        }
      },
      fail() {
        reject(new Error("无法连接诊所服务，请检查网络后重试"));
      },
    });
  });
}

export async function getClinic(): Promise<{
  clinic: Clinic;
  demo_enabled: boolean;
}> {
  const res = await request<{ clinic: Clinic; demo_enabled: boolean }>(
    "/clinic",
  );
  if (typeof wx !== "undefined" && wx.setStorageSync && res.clinic) {
    wx.setStorageSync(CLINIC_KEY, res.clinic);
  }
  return res;
}

export function cachedClinic(): Clinic | null {
  try {
    const c = wx.getStorageSync(CLINIC_KEY);
    return c && typeof c === "object" && c.name ? (c as Clinic) : null;
  } catch {
    return null;
  }
}

export function clinicTitle(c: Clinic | null): string {
  return (c?.short_name || "").trim() || (c?.name || "").trim() || "诊所服务";
}

export function applyClinicTitle(c: Clinic | null) {
  if (typeof wx !== "undefined" && wx.setNavigationBarTitle) {
    wx.setNavigationBarTitle({ title: clinicTitle(c) });
  }
}

export async function login(username: string, password: string) {
  const data = await request<{ token: string }>("/login", "POST", {
    username,
    password,
  });
  wx.setStorageSync(TOKEN_KEY, data.token);
}

export async function phoneLogin(
  phone: string,
  code: string,
  name?: string,
): Promise<{
  token: string;
  is_new: boolean;
  clinic_id: number;
  patient_id: number;
}> {
  const data = await request<{
    token: string;
    is_new: boolean;
    clinic_id: number;
    patient_id: number;
  }>("/phone-login", "POST", {
    phone,
    code,
    ...(name && name.trim() ? { name: name.trim() } : {}),
  });
  wx.setStorageSync(TOKEN_KEY, data.token);
  return data;
}

export async function wechatPhoneLogin(code: string): Promise<{
  token: string;
  is_new: boolean;
  clinic_id: number;
  patient_id: number;
  phone?: string;
  demo_fallback?: boolean;
}> {
  const data = await request<{
    token: string;
    is_new: boolean;
    clinic_id: number;
    patient_id: number;
    phone?: string;
    demo_fallback?: boolean;
  }>("/wechat-phone-login", "POST", { code });
  wx.setStorageSync(TOKEN_KEY, data.token);
  return data;
}

export async function logout() {
  await request("/logout", "POST");
  clearSession();
}

export function requireLogin(): boolean {
  if (hasSession()) return true;
  wx.navigateTo({ url: "/pages/login/login" });
  return false;
}

const labels: Record<string, string> = {
  pending: "待诊所处理",
  cancelled: "已取消",
  published: "已发布",
  understood: "已理解",
  needs_help: "待解释",
  replied: "诊所已回复",
};

function itemTone(status: string): string {
  if (status === "pending" || status === "needs_help") return "warn";
  if (status === "replied" || status === "understood") return "success";
  if (status === "cancelled") return "gray";
  return "primary";
}

export async function snapshot(): Promise<Snapshot> {
  const data = await request<Snapshot>("/me");
  data.items = (data.items || []).map((item) => ({
    ...item,
    statusLabel:
      item.kind === "appointment" && item.status === "pending"
        ? "待诊所确认"
        : labels[item.status] || item.status,
    dateLabel: item.visit_date
      ? `${item.visit_date} ${item.period === "am" ? "上午" : "下午"}`
      : item.created_at.slice(0, 10),
    tone: itemTone(item.status),
  }));
  data.registers = data.registers || [];
  return data;
}

export function getDoctors(): Promise<DoctorsPayload> {
  return request<DoctorsPayload>("/doctors");
}

export function getSlots(
  doctorId: number,
  visitDate: string,
): Promise<SlotsPayload> {
  return request<SlotsPayload>(
    `/slots?doctor_id=${doctorId}&visit_date=${encodeURIComponent(visitDate)}`,
  );
}

export function getRegisters(): Promise<{ list: RegisterItem[] }> {
  return request<{ list: RegisterItem[] }>("/registers");
}

export function createRegister(payload: {
  doctor_id: number;
  visit_date: string;
  time_period: "am" | "pm" | "night";
  visit_time?: string;
  visit_kind?: "初诊" | "复诊";
  precheck_note?: string;
}): Promise<{ register: RegisterItem }> {
  return request<{ register: RegisterItem }>("/registers", "POST", payload);
}

export function cancelRegister(
  id: number,
  reason?: string,
): Promise<{ register: RegisterItem }> {
  return request<{ register: RegisterItem }>(`/registers/${id}/cancel`, "POST", {
    reason: reason || "患者小程序自助取消",
  });
}

export function updateProfile(payload: {
  gender?: number;
  birth_date?: string;
  address?: string;
  allergy_history?: string;
  past_history?: string;
}): Promise<{ profile: Profile }> {
  return request<{ profile: Profile }>("/profile", "PUT", payload);
}

export interface AiDoctorMessage {
  id: number;
  sender_type: "patient" | "ai" | "staff" | "system";
  sender_name: string;
  sender_avatar?: string;
  content: string;
  is_red_card: boolean;
  source_tag: string;
  created_at: string;
}

export interface AiDoctorSession {
  id: number;
  status: "ai" | "handoff_pending" | "human_active" | "resolved";
  red_card_flag: boolean;
  red_card_reason: string;
  assigned_staff_name: string;
}

export interface AiDoctorProfile {
  name: string;
  avatar: string;
  title: string;
  dept_name: string;
}

export interface AiConsultationScenario {
  key: "pre_visit" | "medication" | "diet_care" | "symptom_check";
  label: string;
  desc: string;
  prompt: string;
}

export interface AiDoctorPayload {
  session: AiDoctorSession;
  doctor?: AiDoctorProfile;
  ai_model?: string;
  scenarios?: AiConsultationScenario[];
  quick_questions: string[];
  messages: AiDoctorMessage[];
}

export function getAiDoctorSession(): Promise<AiDoctorPayload> {
  return request<AiDoctorPayload>("/ai-doctor/session");
}

export function sendAiDoctorMessage(
  content: string,
  scenario?: AiConsultationScenario["key"],
): Promise<AiDoctorPayload> {
  return request<AiDoctorPayload>(
    "/ai-doctor/messages",
    "POST",
    scenario ? { content, scenario } : { content },
    40000,
  );
}

export function requestAiDoctorHandoff(reason?: string): Promise<AiDoctorPayload> {
  return request<AiDoctorPayload>("/ai-doctor/handoff", "POST", reason ? { reason } : {});
}

export function errorText(error: unknown) {
  return error instanceof Error ? error.message : "操作失败，请重试";
}

export function openItem(event: WechatMiniprogram.TouchEvent) {
  wx.navigateTo({
    url: `/pages/detail/detail?id=${event.currentTarget.dataset.id}`,
  });
}
