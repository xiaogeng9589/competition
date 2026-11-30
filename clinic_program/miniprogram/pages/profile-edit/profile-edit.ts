import {
  errorText,
  hasSession,
  requireLogin,
  snapshot,
  updateProfile,
} from "../../api/portal";
import { maskPhone } from "../../utils/format";
import { localDate } from "../../utils/forms";

Page({
  data: {
    loading: true,
    saving: false,
    error: "",
    name: "",
    maskedPhone: "",
    gender: 1,
    birthDate: "",
    maxDate: localDate(new Date()),
    address: "",
    allergyHistory: "",
    pastHistory: "",
    allergyPresets: ["无已知过敏史", "青霉素", "头孢类", "磺胺类", "海鲜"],
    pastPresets: ["无特殊既往史", "高血压", "糖尿病", "哮喘", "胃炎"],
  },

  onLoad() {
    if (!requireLogin()) return;
    this.load();
  },

  async load() {
    if (!hasSession()) {
      this.setData({ loading: false, error: "请先登录" });
      return;
    }
    this.setData({ loading: true, error: "" });
    try {
      const data = await snapshot();
      const p = data.profile;
      this.setData({
        name: p.name || "",
        maskedPhone: maskPhone(p.phone),
        gender: p.gender === 2 ? 2 : 1,
        birthDate: p.birth_date || "",
        address: p.address || "",
        allergyHistory: p.allergy_history || "",
        pastHistory: p.past_history || "",
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ loading: false });
    }
  },

  pickGender(e: WechatMiniprogram.TouchEvent) {
    this.setData({ gender: Number(e.currentTarget.dataset.gender) === 2 ? 2 : 1 });
  },

  pickBirthDate(e: WechatMiniprogram.PickerChange) {
    this.setData({ birthDate: String(e.detail.value || "") });
  },

  inputAddress(e: WechatMiniprogram.Input) {
    this.setData({ address: e.detail.value || "" });
  },

  inputAllergy(e: WechatMiniprogram.TextareaInput) {
    this.setData({ allergyHistory: e.detail.value || "" });
  },

  inputPast(e: WechatMiniprogram.TextareaInput) {
    this.setData({ pastHistory: e.detail.value || "" });
  },

  appendAllergy(e: WechatMiniprogram.TouchEvent) {
    const tag = String(e.currentTarget.dataset.tag || "");
    if (!tag) return;
    if (tag === "无已知过敏史") {
      this.setData({ allergyHistory: tag });
      return;
    }
    const cur = this.data.allergyHistory.trim();
    if (!cur || cur === "无已知过敏史" || cur === "演示档案，过敏史待核实") {
      this.setData({ allergyHistory: tag });
      return;
    }
    if (cur.includes(tag)) return;
    this.setData({ allergyHistory: `${cur}、${tag}` });
  },

  appendPast(e: WechatMiniprogram.TouchEvent) {
    const tag = String(e.currentTarget.dataset.tag || "");
    if (!tag) return;
    if (tag === "无特殊既往史") {
      this.setData({ pastHistory: tag });
      return;
    }
    const cur = this.data.pastHistory.trim();
    if (!cur || cur === "无特殊既往史") {
      this.setData({ pastHistory: tag });
      return;
    }
    if (cur.includes(tag)) return;
    this.setData({ pastHistory: `${cur}、${tag}` });
  },

  async save() {
    if (this.data.saving || !requireLogin()) return;
    this.setData({ saving: true, error: "" });
    try {
      await updateProfile({
        gender: this.data.gender,
        birth_date: this.data.birthDate || undefined,
        address: this.data.address.trim(),
        allergy_history: this.data.allergyHistory.trim(),
        past_history: this.data.pastHistory.trim(),
      });
      wx.showToast({ title: "档案已保存", icon: "success" });
      setTimeout(() => wx.navigateBack(), 500);
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ saving: false });
    }
  },
});
