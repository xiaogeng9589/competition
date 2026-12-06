import {
  AiConsultationScenario,
  AiDoctorMessage,
  AiDoctorPayload,
  cachedClinic,
  errorText,
  getAiDoctorSession,
  requestAiDoctorHandoff,
  requireLogin,
  resolveAssetUrl,
  resumeAiDoctor,
  sendAiDoctorMessage,
} from "../../api/portal";

type DecoratedMsg = AiDoctorMessage & {
  senderLabel: string;
  timeLabel: string;
};

const DEFAULT_SCENARIOS: AiConsultationScenario[] = [
  {
    key: "pre_visit",
    label: "诊前导诊",
    desc: "不舒服先问问怎么看诊",
    prompt: "我最近有点不舒服，准备来诊所看看，就诊前需要先了解或准备什么？",
  },
  {
    key: "medication",
    label: "诊后问药",
    desc: "服药时间、漏服与间隔",
    prompt: "我想问一下诊后开的药应该怎么吃，饭前还是饭后，漏服怎么办？",
  },
  {
    key: "diet_care",
    label: "饮食忌口",
    desc: "日常饮食与居家调护",
    prompt: "恢复期间饮食有什么需要忌口的，日常居家怎么调理恢复更快？",
  },
  {
    key: "symptom_check",
    label: "症状反馈",
    desc: "服药后恢复情况与复诊判断",
    prompt: "我吃了两天药，症状减轻了一些但还有点轻微反复，想反馈一下，接下来该怎么观察、什么时候需要复诊？",
  },
];

function nowTimeLabel(): string {
  const d = new Date();
  const hh = String(d.getHours()).padStart(2, "0");
  const mm = String(d.getMinutes()).padStart(2, "0");
  return `${hh}:${mm}`;
}

function decorateMessages(list: AiDoctorMessage[]): DecoratedMsg[] {
  return (list || []).map((m) => ({
    ...m,
    senderLabel:
      m.sender_type === "patient"
        ? "我"
        : m.sender_type === "staff"
          ? m.sender_name || "医生"
          : "AI 助手",
    timeLabel: (m.created_at || "").slice(11, 16),
  }));
}

function buildSimpleStatus(payload: AiDoctorPayload): string {
  const s = payload.session;
  const name = (payload.doctor?.name || "医生").trim();
  if (s.status === "handoff_pending") {
    return `已通知${name}，请稍候回复`;
  }
  if (s.status === "human_active") {
    return `${s.assigned_staff_name || name}正在亲自回复您`;
  }
  return `AI 先帮您解答，随时可找${name}`;
}

Page({
  data: {
    loading: true,
    sending: false,
    thinking: false,
    error: "",
    sessionStatus: "ai" as "ai" | "handoff_pending" | "human_active" | "resolved",
    simpleStatus: "AI 先帮您解答，随时可找医生",
    doctorName: "本诊所医师",
    doctorTitle: "主治医师",
    doctorAvatar: "",
    doctorInitial: "医",
    scenarios: DEFAULT_SCENARIOS as AiConsultationScenario[],
    activeScenario: "" as "" | AiConsultationScenario["key"],
    messages: [] as DecoratedMsg[],
    inputText: "",
    scrollTarget: "msg-bottom",
    clinicPhone: "",
  },

  pollTimer: 0 as unknown as number,

  onLoad() {
    if (!requireLogin()) return;
    const clinic = cachedClinic();
    this.setData({ clinicPhone: clinic?.phone || "" });
    this.loadSession(false);
  },

  onShow() {
    if (!requireLogin()) return;
    this.startPolling();
  },

  onHide() {
    this.stopPolling();
  },

  onUnload() {
    this.stopPolling();
  },

  startPolling() {
    this.stopPolling();
    this.pollTimer = setInterval(() => {
      if (
        !this.data.sending &&
        (this.data.sessionStatus === "handoff_pending" ||
          this.data.sessionStatus === "human_active")
      ) {
        this.loadSession(true);
      }
    }, 5000) as unknown as number;
  },

  stopPolling() {
    if (this.pollTimer) {
      clearInterval(this.pollTimer);
      this.pollTimer = 0;
    }
  },

  applyPayload(payload: AiDoctorPayload) {
    const msgs = decorateMessages(payload.messages);
    const last = msgs[msgs.length - 1];
    const doc = payload.doctor;
    const doctorName = (doc?.name || "本诊所医师").trim();
    const scenarios =
      payload.scenarios && payload.scenarios.length > 0
        ? payload.scenarios
        : DEFAULT_SCENARIOS;
    this.setData({
      sessionStatus: payload.session.status,
      simpleStatus: buildSimpleStatus(payload),
      doctorName,
      doctorTitle: (doc?.title || "主治医师").trim(),
      doctorAvatar: resolveAssetUrl(doc?.avatar),
      doctorInitial: doctorName.slice(0, 1) || "医",
      scenarios,
      messages: msgs,
      scrollTarget: last ? `msg-${last.id}` : "msg-bottom",
    });
  },

  async loadSession(silent = false) {
    if (!silent) {
      this.setData({ loading: true, error: "" });
    }
    try {
      const payload = await getAiDoctorSession();
      this.applyPayload(payload);
    } catch (e) {
      if (!silent) {
        this.setData({ error: errorText(e) });
      }
    } finally {
      if (!silent) {
        this.setData({ loading: false });
      }
    }
  },

  onInput(e: WechatMiniprogram.Input) {
    this.setData({ inputText: e.detail.value || "" });
  },

  tapScenario(e: WechatMiniprogram.TouchEvent) {
    const rawKey = String(e.currentTarget.dataset.key || "").trim();
    const prompt = String(e.currentTarget.dataset.prompt || "").trim();
    if (!prompt || this.data.sending) return;
    const key = (
      ["pre_visit", "medication", "diet_care", "symptom_check"].includes(rawKey)
        ? rawKey
        : ""
    ) as "" | AiConsultationScenario["key"];
    this.setData({ activeScenario: key });
    this.dispatchMessage(prompt, key || undefined);
  },

  send() {
    const content = this.data.inputText.trim();
    if (!content || this.data.sending) return;
    this.dispatchMessage(content, this.data.activeScenario || undefined);
  },

  async dispatchMessage(content: string, scenario?: AiConsultationScenario["key"]) {
    const prevMessages = this.data.messages;
    const optimisticMsg: DecoratedMsg = {
      id: -Date.now(),
      sender_type: "patient",
      sender_name: "我",
      content,
      is_red_card: false,
      source_tag: "",
      created_at: "",
      senderLabel: "我",
      timeLabel: nowTimeLabel(),
    };
    const showThinking =
      this.data.sessionStatus === "ai" || this.data.sessionStatus === "resolved";

    this.setData({
      sending: true,
      thinking: showThinking,
      error: "",
      inputText: "",
      messages: [...prevMessages, optimisticMsg],
      scrollTarget: showThinking ? "msg-thinking" : `msg-${optimisticMsg.id}`,
    });

    try {
      const payload = await sendAiDoctorMessage(content, scenario);
      this.applyPayload(payload);
    } catch (e) {
      this.setData({
        messages: prevMessages,
        inputText: content,
        error: errorText(e),
      });
    } finally {
      this.setData({ sending: false, thinking: false });
    }
  },

  async handoff() {
    if (this.data.sending) return;
    this.setData({ sending: true, error: "" });
    try {
      const payload = await requestAiDoctorHandoff();
      this.applyPayload(payload);
      wx.showToast({ title: "已转接本诊所医师", icon: "none" });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ sending: false });
    }
  },

  async resumeAi() {
    if (this.data.sending) return;
    this.setData({ sending: true, error: "" });
    try {
      const payload = await resumeAiDoctor();
      this.applyPayload(payload);
      wx.showToast({ title: "已恢复 AI 身边医生", icon: "none" });
    } catch (e) {
      this.setData({ error: errorText(e) });
    } finally {
      this.setData({ sending: false });
    }
  },

  callClinic() {
    const phone = this.data.clinicPhone;
    if (phone) wx.makePhoneCall({ phoneNumber: phone });
  },
});
