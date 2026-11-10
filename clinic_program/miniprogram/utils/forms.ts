export type FormKind = "appointment" | "precheck" | "question";
export const formConfig: Record<
  FormKind,
  { title: string; description: string; label: string; placeholder: string }
> = {
  appointment: {
    title: "预约就诊",
    description:
      "留下期望时间，诊所核实后回复。本申请不占用号源，也不会生成候诊号。",
    label: "就诊需求",
    placeholder: "希望看什么问题？是否有期望的医师？",
  },
  precheck: {
    title: "就诊前补充",
    description: "帮助医师提前了解情况，提交内容不替代正式病历。",
    label: "您的情况",
    placeholder: "请描述主要不适、持续时间、既往史、过敏情况及正在使用的药品。",
  },
  question: {
    title: "向诊所提问",
    description: "诊所工作人员处理后，回复会显示在问题详情中。",
    label: "想咨询的问题",
    placeholder: "哪一条注意事项不清楚？请描述需要帮助的地方。",
  },
};
export function localDate(date: Date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}
export function validateForm(
  kind: FormKind,
  content: string,
  date: string,
  start: string,
  end: string,
) {
  if (content.trim().length < 2) return "请至少填写两个字，描述您的需求";
  if (content.length > 2000) return "内容不能超过2000字";
  if (kind === "appointment" && (!date || date < start || date > end))
    return "请选择未来14天内的期望日期";
  return "";
}
