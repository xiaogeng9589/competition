import {
  Clinic,
  errorText,
  getClinic,
  photoTypeLabel,
  resolveAssetUrl,
} from "../../api/portal";

interface ClinicPhotoView {
  url: string;
  label: string;
}

function splitScopes(scope?: string): string[] {
  if (!scope) return [];
  return scope
    .split(/[、,，\s]+/)
    .map((s) => s.trim())
    .filter(Boolean);
}

function buildPhotos(clinic: Clinic | null): ClinicPhotoView[] {
  const list = clinic?.clinic_photos || [];
  const photos: ClinicPhotoView[] = [];
  for (const item of list) {
    const url = resolveAssetUrl(item.url);
    if (!url) continue;
    photos.push({ url, label: photoTypeLabel(item.type) });
  }
  return photos;
}

Page({
  data: {
    clinic: null as Clinic | null,
    scopes: [] as string[],
    photos: [] as ClinicPhotoView[],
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
        photos: buildPhotos(result.clinic),
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ loading: false });
    }
  },
  previewPhoto(e: WechatMiniprogram.TouchEvent) {
    const urls = this.data.photos.map((p) => p.url);
    if (!urls.length) return;
    const idx = Number(e.currentTarget.dataset.index || 0);
    wx.previewImage({
      current: urls[idx] || urls[0],
      urls,
    });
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
