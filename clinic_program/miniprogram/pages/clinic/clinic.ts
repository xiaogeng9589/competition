import { Clinic, errorText, getClinic } from "../../api/portal";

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
    error: "",
    loading: true,
  },
  onLoad() {
    this.load();
  },
  async load() {
    this.setData({ error: "", loading: true });
    try {
      const result = await getClinic();
      this.setData({
        clinic: result.clinic,
        scopes: splitScopes(result.clinic?.scope),
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ loading: false });
    }
  },
  call() {
    const phone = this.data.clinic?.phone;
    if (phone) wx.makePhoneCall({ phoneNumber: phone });
    else wx.showToast({ title: "诊所暂未提供电话", icon: "none" });
  },
  copy() {
    const address = this.data.clinic?.address;
    if (address) wx.setClipboardData({ data: address });
  },
});
