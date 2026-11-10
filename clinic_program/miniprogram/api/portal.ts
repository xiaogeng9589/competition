export const API_BASE = "http://127.0.0.1:3006/api/patient-portal";
const TOKEN_KEY = "guizhen.patient.token";
export interface Clinic {
  name: string;
  address: string;
  phone: string;
  hours: string;
  description: string;
}
export interface Profile {
  name: string;
  phone: string;
  gender: number;
  allergy_history: string;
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
}
export interface Snapshot {
  profile: Profile;
  items: Item[];
}
interface Envelope<T> {
  code: number;
  data: T;
  msg?: string;
  message?: string;
}
export const hasSession = () => Boolean(wx.getStorageSync(TOKEN_KEY));
export const clearSession = () => wx.removeStorageSync(TOKEN_KEY);
export function request<T>(
  path: string,
  method: "GET" | "POST" = "GET",
  data?: object,
): Promise<T> {
  const token = wx.getStorageSync(TOKEN_KEY);
  return new Promise((resolve, reject) => {
    wx.request<Envelope<T>>({
      url: API_BASE + path,
      method,
      data,
      header: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Authorization: token ? `Bearer ${token}` : "",
      },
      timeout: 15000,
      success(res) {
        if (res.statusCode === 401) clearSession();
        if (res.statusCode >= 200 && res.statusCode < 300)
          resolve(res.data.data);
        else
          reject(
            new Error(
              res.data.msg || res.data.message || "服务暂时不可用，请稍后重试",
            ),
          );
      },
      fail() {
        reject(new Error("无法连接诊所服务，请检查网络后重试"));
      },
    });
  });
}
export async function login(username: string, password: string) {
  const data = await request<{ token: string }>("/login", "POST", {
    username,
    password,
  });
  wx.setStorageSync(TOKEN_KEY, data.token);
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
export async function snapshot(): Promise<Snapshot> {
  const data = await request<Snapshot>("/me");
  data.items = data.items.map((item) => ({
    ...item,
    statusLabel:
      item.kind === "appointment" && item.status === "pending"
        ? "待诊所确认"
        : labels[item.status] || item.status,
    dateLabel: item.visit_date
      ? `${item.visit_date} ${item.period === "am" ? "上午" : "下午"}`
      : item.created_at.slice(0, 10),
  }));
  return data;
}
export function errorText(error: unknown) {
  return error instanceof Error ? error.message : "操作失败，请重试";
}
export function openItem(event: WechatMiniprogram.TouchEvent) {
  wx.navigateTo({
    url: `/pages/detail/detail?id=${event.currentTarget.dataset.id}`,
  });
}
