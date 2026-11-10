import { Clinic, request, errorText } from "../../api/portal";
Page({
  data: { clinic: null as Clinic | null, error: "", loading: true },
  onLoad() {
    this.load();
  },
  async load() {
    this.setData({ error: "", loading: true });
    try {
      const result = await request<{ clinic: Clinic }>("/clinic");
      this.setData({ clinic: result.clinic });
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
