export function maskPhone(phone?: string | null): string {
  const s = (phone || "").trim();
  if (!s) return "";
  return s.replace(/(\d{3})\d{4}(\d{4})/, "$1****$2");
}

export function weekdayLabel(dateStr: string): string {
  const parts = dateStr.split("-").map((n) => Number(n));
  if (parts.length !== 3 || parts.some((n) => Number.isNaN(n))) return "";
  const [y, m, d] = parts;
  const date = new Date(y, m - 1, d);
  const names = ["周日", "周一", "周二", "周三", "周四", "周五", "周六"];
  return names[date.getDay()] || "";
}

export function registerTone(status: number): string {
  if (status === 1) return "primary";
  if (status === 2) return "success";
  if (status === 5) return "warn";
  return "gray";
}

export function decorateRegister<
  T extends {
    visit_date: string;
    period_label: string;
    visit_time: string | null;
    status: number;
  },
>(reg: T): T & { tone: string; whenLabel: string } {
  const mmdd = reg.visit_date ? reg.visit_date.slice(5, 10) : "";
  const wd = reg.visit_date ? weekdayLabel(reg.visit_date) : "";
  const timePart = reg.visit_time ? ` ${reg.visit_time}` : "";
  return {
    ...reg,
    tone: registerTone(reg.status),
    whenLabel: `${mmdd} ${wd} ${reg.period_label}${timePart}`.trim(),
  };
}

export function isPositiveHistory(text?: string | null): boolean {
  const s = (text || "").trim();
  if (!s) return false;
  if (s.startsWith("无") || s.includes("待核实")) return false;
  return true;
}
