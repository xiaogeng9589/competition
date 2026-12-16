import {
  AvailableDate,
  DoctorOption,
  SlotOption,
  createRegister,
  errorText,
  getDoctors,
  getSlots,
  requireLogin,
  resolveAssetUrl,
} from "../../api/portal";

type DoctorView = DoctorOption & { initial: string; avatarUrl: string };

Page({
  data: {
    loading: true,
    slotsLoading: false,
    submitting: false,
    error: "",
    bookingEnabled: true,
    bookingMode: "period",
    doctors: [] as DoctorView[],
    selectedDoctorId: 0,
    selectedDoctorName: "",
    selectedDeptName: "",
    selectedFee: "0.00",
    dates: [] as AvailableDate[],
    selectedDate: "",
    slots: [] as SlotOption[],
    slotsReason: "",
    selectedPeriod: "" as "" | "am" | "pm" | "night",
    selectedTimes: [] as string[],
    selectedVisitTime: "",
    visitKind: "初诊" as "初诊" | "复诊",
    precheckNote: "",
  },

  preselectDoctorId: 0,

  onLoad(options?: Record<string, string | undefined>) {
    const incoming = Number(options?.doctor_id || 0);
    this.preselectDoctorId = Number.isInteger(incoming) && incoming > 0 ? incoming : 0;
    this.loadMeta();
  },

  async loadMeta() {
    this.setData({ loading: true, error: "" });
    try {
      const meta = await getDoctors();
      const doctors: DoctorView[] = (meta.doctors || []).map((d) => ({
        ...d,
        initial: (d.name || "医").slice(0, 1),
        avatarUrl: resolveAssetUrl(d.avatar),
      }));
      const matchedDoctor = this.preselectDoctorId
        ? doctors.find((d) => d.doctor_id === this.preselectDoctorId) || null
        : null;
      const firstDoctor = matchedDoctor || doctors[0] || null;
      const firstDate = meta.available_dates[0] || null;
      this.setData({
        bookingEnabled: meta.booking_enabled,
        bookingMode: meta.booking_mode,
        doctors,
        dates: meta.available_dates,
        selectedDoctorId: firstDoctor ? firstDoctor.doctor_id : 0,
        selectedDoctorName: firstDoctor ? firstDoctor.name : "",
        selectedDeptName: firstDoctor ? firstDoctor.dept_name : "",
        selectedFee: firstDoctor ? firstDoctor.fee : "0.00",
        selectedDate: firstDate ? firstDate.date : "",
      });
      if (meta.booking_enabled && firstDoctor && firstDate) {
        await this.loadSlots(firstDoctor.doctor_id, firstDate.date);
      }
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ loading: false });
    }
  },

  async loadSlots(doctorId: number, visitDate: string) {
    if (!doctorId || !visitDate) return;
    this.setData({
      slotsLoading: true,
      slots: [],
      slotsReason: "",
      selectedPeriod: "",
      selectedTimes: [],
      selectedVisitTime: "",
      error: "",
    });
    try {
      const res = await getSlots(doctorId, visitDate);
      const firstAvail = res.slots.find((s) => s.available) || null;
      this.setData({
        bookingMode: res.booking_mode || this.data.bookingMode,
        slots: res.slots,
        slotsReason: res.scheduled
          ? res.slots.length === 0
            ? "当天暂无可预约时段"
            : ""
          : res.reason || "该日期暂未排班",
        selectedPeriod: firstAvail ? firstAvail.period : "",
        selectedTimes: firstAvail ? firstAvail.times || [] : [],
        selectedVisitTime:
          firstAvail && firstAvail.times && firstAvail.times.length > 0
            ? firstAvail.times[0]
            : "",
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ slotsLoading: false });
    }
  },

  pickDoctor(e: WechatMiniprogram.TouchEvent) {
    const id = Number(e.currentTarget.dataset.id);
    const doc = this.data.doctors.find((d) => d.doctor_id === id);
    if (!doc || id === this.data.selectedDoctorId) return;
    this.setData({
      selectedDoctorId: doc.doctor_id,
      selectedDoctorName: doc.name,
      selectedDeptName: doc.dept_name,
      selectedFee: doc.fee,
    });
    this.loadSlots(doc.doctor_id, this.data.selectedDate);
  },

  pickDate(e: WechatMiniprogram.TouchEvent) {
    const date = String(e.currentTarget.dataset.date || "");
    if (!date || date === this.data.selectedDate) return;
    this.setData({ selectedDate: date });
    this.loadSlots(this.data.selectedDoctorId, date);
  },

  pickPeriod(e: WechatMiniprogram.TouchEvent) {
    const period = e.currentTarget.dataset.period as "am" | "pm" | "night";
    const slot = this.data.slots.find((s) => s.period === period);
    if (!slot || !slot.available) return;
    this.setData({
      selectedPeriod: period,
      selectedTimes: slot.times || [],
      selectedVisitTime:
        slot.times && slot.times.length > 0 ? slot.times[0] : "",
    });
  },

  pickTime(e: WechatMiniprogram.TouchEvent) {
    const time = String(e.currentTarget.dataset.time || "");
    this.setData({ selectedVisitTime: time });
  },

  pickVisitKind(e: WechatMiniprogram.TouchEvent) {
    const kind = e.currentTarget.dataset.kind as "初诊" | "复诊";
    this.setData({ visitKind: kind });
  },

  inputNote(e: WechatMiniprogram.TextareaInput) {
    this.setData({ precheckNote: e.detail.value || "" });
  },

  openAiDoctor() {
    if (requireLogin()) {
      wx.navigateTo({ url: "/pages/ai-doctor/ai-doctor" });
    }
  },

  async submit() {
    if (this.data.submitting || !this.data.selectedPeriod || !requireLogin()) {
      return;
    }
    const {
      selectedDoctorId,
      selectedDate,
      selectedPeriod,
      bookingMode,
      selectedVisitTime,
      visitKind,
      precheckNote,
    } = this.data;

    if (!selectedDoctorId) {
      this.setData({ error: "请先选择出诊医生" });
      return;
    }
    if (!selectedDate) {
      this.setData({ error: "请先选择就诊日期" });
      return;
    }
    if (bookingMode === "interval" && !selectedVisitTime) {
      this.setData({ error: "请选择具体的预约时间点" });
      return;
    }

    this.setData({ submitting: true, error: "" });
    try {
      const res = await createRegister({
        doctor_id: selectedDoctorId,
        visit_date: selectedDate,
        time_period: selectedPeriod,
        visit_time:
          bookingMode === "interval" ? selectedVisitTime : undefined,
        visit_kind: visitKind,
        precheck_note: precheckNote.trim() || undefined,
      });
      const reg = res.register;
      wx.showModal({
        title: "挂号成功",
        content: `排队号：${reg.queue_no}\n医生：${reg.doctor_name}（${reg.dept_name}）\n时间：${reg.visit_date} ${reg.period_label}${reg.visit_time ? " " + reg.visit_time : ""}\n请按时到诊所报到就诊。`,
        showCancel: false,
        confirmText: "查看挂号",
        success: () => {
          wx.switchTab({ url: "/pages/visits/visits" });
        },
      });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ submitting: false });
    }
  },
});
