import type { HerbalRegimen, PrescriptionKind } from '../components/prescriptionTypes'

export type TemplateScope = 'personal' | 'clinic' | 'classic' | 'verified'
export type EditableTemplateScope = 'personal' | 'clinic'

export interface TemplateFolder {
  id: string
  name: string
}

export interface TemplateDrugSpec {
  drugId?: number
  drugName: string
  spec?: string
  kind: PrescriptionKind
  quantity: number
  unit?: string
  usage?: string
  dosage?: number | string
  dosageUnit?: string
  frequency?: string
  days?: number
  groupNo?: number
  dropRate?: string
  skinTest?: string
  remark?: string
  price?: number
}

export interface TemplateServiceSpec {
  id?: number
  name: string
  quantity: number
  unit?: string
  price?: number
  frequency?: string
  days?: number
  remark?: string
}

export interface PrescriptionTemplateRecord {
  id: string
  scope: TemplateScope
  folderId: string
  name: string
  medicineSystem: 'western' | 'tcm'
  indication: string // 主治
  applicableDisease: string // 适用疾病（西医） / 功用（中医）
  modification: string // 加减
  source?: string // 来源（经典方剂 / 临床验方）
  items: TemplateDrugSpec[]
  services?: TemplateServiceSpec[]
  herbalRegimen?: Partial<HerbalRegimen>
}

export interface ScopeTemplateStore {
  folders: TemplateFolder[]
  templates: PrescriptionTemplateRecord[]
}

export const TEMPLATE_SCOPE_TABS: Array<{
  key: TemplateScope
  label: string
  editable: boolean
}> = [
  { key: 'personal', label: '个人模板', editable: true },
  { key: 'clinic', label: '诊所通用', editable: true },
  { key: 'classic', label: '经典方剂', editable: false },
  { key: 'verified', label: '临床验方', editable: false }
]

export const DEFAULT_PERSONAL_FOLDERS: TemplateFolder[] = [
  { id: 'pf-respiratory', name: '呼吸道' },
  { id: 'pf-cold', name: '感冒发烧' },
  { id: 'pf-tcm', name: '中医' },
  { id: 'pf-stomach', name: '胃部疾病' },
  { id: 'pf-default', name: '默认目录' }
]

export const DEFAULT_CLINIC_FOLDERS: TemplateFolder[] = [
  { id: 'cf-respiratory', name: '呼吸感冒' },
  { id: 'cf-digestive', name: '消化胃肠' },
  { id: 'cf-skin', name: '皮肤过敏' },
  { id: 'cf-chronic', name: '慢病管理' },
  { id: 'cf-tcm', name: '中医饮片' },
  { id: 'cf-default', name: '默认目录' }
]

export const CLASSIC_FOLDERS: TemplateFolder[] = [
  { id: 'cl-jiebiao', name: '解表剂' },
  { id: 'cl-qingre', name: '清热剂' },
  { id: 'cl-qushi', name: '祛湿剂' },
  { id: 'cl-zhike', name: '止咳平喘' },
  { id: 'cl-hejie', name: '和解剂' },
  { id: 'cl-buyi', name: '补益剂' }
]

export const VERIFIED_FOLDERS: TemplateFolder[] = [
  { id: 'vf-respiratory', name: '呼吸科' },
  { id: 'vf-digestive', name: '消化科' },
  { id: 'vf-pediatrics', name: '儿科' },
  { id: 'vf-dermatology', name: '皮肤科' },
  { id: 'vf-ent', name: '耳鼻喉科' },
  { id: 'vf-gynecology', name: '妇科' }
]

const herb = (
  drugName: string,
  quantity: number,
  remark?: string
): TemplateDrugSpec => ({
  drugName,
  kind: 'herbal',
  quantity,
  unit: 'g',
  ...(remark ? { remark } : {})
})

export function buildDefaultPersonalTemplates(): PrescriptionTemplateRecord[] {
  return [
    {
      id: 'personal-cough-basic',
      scope: 'personal',
      folderId: 'pf-respiratory',
      name: '咳嗽',
      medicineSystem: 'western',
      indication: '急性上呼吸道感染、支气管炎引起的咳嗽咳痰',
      applicableDisease: '急性支气管炎、咽炎',
      modification: '痰黏难咳可联用雾化吸入；确认无青霉素过敏史后使用阿莫西林',
      items: [
        {
          drugName: '阿莫西林胶囊',
          spec: '0.25g*24粒/盒',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 2,
          dosageUnit: '粒',
          frequency: '每日三次',
          days: 5
        },
        {
          drugName: '盐酸氨溴索口服溶液',
          spec: '100ml/瓶',
          kind: 'western',
          quantity: 1,
          unit: '瓶',
          usage: '口服',
          dosage: 10,
          dosageUnit: 'ml',
          frequency: '每日三次',
          days: 5
        },
        {
          drugName: '复方鲜竹沥液',
          spec: '10ml*6支/盒',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '支',
          frequency: '每日三次',
          days: 4
        }
      ]
    },
    {
      id: 'personal-cold-fever',
      scope: 'personal',
      folderId: 'pf-cold',
      name: '普通感冒退热方',
      medicineSystem: 'western',
      indication: '急性上呼吸道感染、发热头痛、鼻塞流涕、周身酸痛',
      applicableDisease: '普通感冒、上呼吸道感染',
      modification: '体温≥38.5℃时临时加服布洛芬片',
      items: [
        {
          drugName: '复方氨酚烷胺片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日两次',
          days: 3
        },
        {
          drugName: '连花清瘟胶囊',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 4,
          dosageUnit: '粒',
          frequency: '每日三次',
          days: 3
        },
        {
          drugName: '维生素C片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日三次',
          days: 5
        }
      ]
    },
    {
      id: 'personal-tcm-cough',
      scope: 'personal',
      folderId: 'pf-tcm',
      name: '止咳宣肺饮片方',
      medicineSystem: 'tcm',
      indication: '外感风寒咳嗽、咽痒痰多、痰白清稀或黏滞不爽',
      applicableDisease: '宣肺散寒、化痰止咳',
      modification: '咽痛加射干6g；痰热偏重加黄芩9g',
      herbalRegimen: {
        form: '饮片',
        doses: 3,
        usage: '煎服',
        dailyDoses: 1,
        frequency: '1日2次',
        volume: 200
      },
      items: [
        herb('紫菀(优质)', 10),
        herb('款冬花(优质)', 10),
        herb('苦杏仁', 9, '捣碎'),
        herb('陈皮(优质)', 9),
        herb('生姜', 6),
        herb('炙甘草(优质)', 6)
      ]
    },
    {
      id: 'personal-gastritis',
      scope: 'personal',
      folderId: 'pf-stomach',
      name: '抑酸护胃常用方',
      medicineSystem: 'western',
      indication: '上腹隐痛、反酸烧心、餐后饱胀、消化不良',
      applicableDisease: '慢性胃炎、功能性消化不良',
      modification: '合并腹泻可改配蒙脱石散',
      items: [
        {
          drugName: '奥美拉唑肠溶胶囊',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '粒',
          frequency: '每日一次',
          days: 14,
          remark: '早餐前30分钟整粒吞服'
        },
        {
          drugName: '健胃消食片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '嚼服',
          dosage: 3,
          dosageUnit: '片',
          frequency: '每日三次',
          days: 7
        }
      ]
    }
  ]
}

export function buildDefaultClinicTemplates(): PrescriptionTemplateRecord[] {
  return [
    {
      id: 'clinic-uri-fever',
      scope: 'clinic',
      folderId: 'cf-respiratory',
      name: '普通感冒 · 退热缓解方',
      medicineSystem: 'western',
      indication: '急性上呼吸道感染、发热头痛、鼻塞流涕、周身酸痛',
      applicableDisease: '急性上呼吸道感染',
      modification: '高热持续不退需复查血常规',
      items: [
        {
          drugName: '复方氨酚烷胺片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日两次',
          days: 3
        },
        {
          drugName: '连花清瘟胶囊',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 4,
          dosageUnit: '粒',
          frequency: '每日三次',
          days: 3
        },
        {
          drugName: '维生素C片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日三次',
          days: 5
        }
      ]
    },
    {
      id: 'clinic-wind-heat-throat',
      scope: 'clinic',
      folderId: 'cf-respiratory',
      name: '风热感冒 · 咽痛清热方',
      medicineSystem: 'western',
      indication: '风热外感、咽喉肿痛、口干咳嗽、微热',
      applicableDisease: '急性咽炎、风热感冒',
      modification: '体温≥38.5℃或明显头痛时加服布洛芬片',
      items: [
        {
          drugName: '复方感冒灵颗粒',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '冲服',
          dosage: 1,
          dosageUnit: '袋',
          frequency: '每日三次',
          days: 3
        },
        {
          drugName: '复方金银花颗粒',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '冲服',
          dosage: 1,
          dosageUnit: '袋',
          frequency: '每日三次',
          days: 3
        },
        {
          drugName: '布洛芬片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '必要时',
          days: 3,
          remark: '体温≥38.5℃或明显头痛时服用'
        }
      ]
    },
    {
      id: 'clinic-gastroenteritis',
      scope: 'clinic',
      folderId: 'cf-digestive',
      name: '急性胃肠炎 · 止泻补液方',
      medicineSystem: 'western',
      indication: '急性胃肠炎、水样腹泻、恶心呕吐伴轻度脱水',
      applicableDisease: '急性胃肠炎',
      modification: '蒙脱石散需空腹温水搅匀服用，与其他药物间隔2小时',
      items: [
        {
          drugName: '蒙脱石散',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '冲服',
          dosage: 1,
          dosageUnit: '袋',
          frequency: '每日三次',
          days: 3,
          remark: '空腹温水搅匀服用，与其他药物间隔2小时'
        },
        {
          drugName: '口服补液盐散',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '冲服',
          dosage: 1,
          dosageUnit: '袋',
          frequency: '每日两次',
          days: 3
        },
        {
          drugName: '藿香正气口服液',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '支',
          frequency: '每日两次',
          days: 3
        }
      ]
    },
    {
      id: 'clinic-allergic-rhinitis',
      scope: 'clinic',
      folderId: 'cf-skin',
      name: '过敏性鼻炎 / 荨麻疹抗敏方',
      medicineSystem: 'western',
      indication: '过敏性鼻炎（喷嚏流清涕）、急性荨麻疹或皮肤过敏瘙痒',
      applicableDisease: '过敏性鼻炎、急性荨麻疹',
      modification: '外用乳膏薄涂患处，避免长期大面积及面部使用',
      items: [
        {
          drugName: '氯雷他定片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日一次',
          days: 6
        },
        {
          drugName: '维生素C片',
          kind: 'western',
          quantity: 1,
          unit: '盒',
          usage: '口服',
          dosage: 2,
          dosageUnit: '片',
          frequency: '每日两次',
          days: 7
        },
        {
          drugName: '复方醋酸地塞米松乳膏',
          kind: 'external',
          quantity: 1,
          unit: '支',
          usage: '外用',
          dosage: 1,
          dosageUnit: '次',
          frequency: '每日两次',
          days: 7,
          remark: '薄涂患处'
        }
      ]
    },
    {
      id: 'clinic-eczema-care',
      scope: 'clinic',
      folderId: 'cf-skin',
      name: '湿疹 / 干性皮炎外用修护方',
      medicineSystem: 'western',
      indication: '亚急性/慢性湿疹、皮肤干燥皲裂、轻度红斑瘙痒',
      applicableDisease: '慢性湿疹、干性皮炎',
      modification: '瘙痒剧烈可联用口服氯雷他定片',
      items: [
        {
          drugName: '氧化锌软膏',
          kind: 'external',
          quantity: 1,
          unit: '支',
          usage: '外用',
          dosage: 1,
          dosageUnit: '次',
          frequency: '每日两次',
          days: 7
        },
        {
          drugName: '尿素乳膏',
          kind: 'external',
          quantity: 1,
          unit: '支',
          usage: '外用',
          dosage: 1,
          dosageUnit: '次',
          frequency: '每日两次',
          days: 14
        }
      ]
    },
    {
      id: 'clinic-hypertension',
      scope: 'clinic',
      folderId: 'cf-chronic',
      name: '原发性高血压常规维持方',
      medicineSystem: 'western',
      indication: '轻中度原发性高血压日常控压及心脑血管基础维护',
      applicableDisease: '原发性高血压',
      modification: '晨起规律服药，每周监测并记录血压波动',
      items: [
        {
          drugName: '苯磺酸氨氯地平片',
          kind: 'western',
          quantity: 2,
          unit: '盒',
          usage: '口服',
          dosage: 1,
          dosageUnit: '片',
          frequency: '每日一次',
          days: 14,
          remark: '晨起规律服药'
        },
        {
          drugName: '复方丹参滴丸',
          kind: 'western',
          quantity: 1,
          unit: '瓶',
          usage: '口服',
          dosage: 10,
          dosageUnit: '丸',
          frequency: '每日三次',
          days: 14
        }
      ]
    },
    {
      id: 'clinic-tcm-dampness',
      scope: 'clinic',
      folderId: 'cf-tcm',
      name: '岭南祛湿健脾方',
      medicineSystem: 'tcm',
      indication: '岭南湿热困脾、脘闷纳呆、身重困倦、大便溏黏',
      applicableDisease: '健脾利湿、化浊和中',
      modification: '口苦苔黄腻加黄芩9g；胸闷泛恶加藿香12g',
      herbalRegimen: {
        form: '饮片',
        doses: 5,
        usage: '煎服',
        dailyDoses: 1,
        frequency: '1日2次',
        volume: 200
      },
      items: [
        herb('茯苓(特级)', 15),
        herb('泽泻(优质)', 12),
        herb('猪苓', 10),
        herb('藿香', 10, '后下'),
        herb('陈皮(优质)', 9),
        herb('桂枝(优质)', 6)
      ]
    }
  ]
}

export const CLASSIC_PRESCRIPTION_TEMPLATES: PrescriptionTemplateRecord[] = [
  {
    id: 'classic-guizhi-tang',
    scope: 'classic',
    folderId: 'cl-jiebiao',
    name: '桂枝汤',
    medicineSystem: 'tcm',
    indication: '外感风寒表虚证。头痛发热、汗出恶风、鼻鸣干呕、苔白不渴、脉浮缓。',
    applicableDisease: '解肌发表，调和营卫',
    modification: '项背强几几加葛根15g；兼喘加厚朴9g、苦杏仁9g',
    source: '《伤寒论》',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日3次',
      volume: 200
    },
    items: [
      herb('桂枝(优质)', 9),
      herb('白芍', 9),
      herb('炙甘草(优质)', 6),
      herb('生姜', 9),
      herb('大枣', 12)
    ]
  },
  {
    id: 'classic-xiaoqinglong-tang',
    scope: 'classic',
    folderId: 'cl-jiebiao',
    name: '小青龙汤',
    medicineSystem: 'tcm',
    indication: '外寒里饮证。恶寒发热、无汗、胸痞干呕、咳喘痰多清稀、舌苔白滑。',
    applicableDisease: '解表散寒，温肺化饮',
    modification: '咽喉不利加射干9g；痰多加紫菀10g、款冬花10g',
    source: '《伤寒论》',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('麻黄', 6),
      herb('桂枝(优质)', 9),
      herb('干姜', 6),
      herb('细辛', 3),
      herb('半夏', 9),
      herb('五味子', 6),
      herb('白芍', 9),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'classic-yinqiao-san',
    scope: 'classic',
    folderId: 'cl-jiebiao',
    name: '银翘散',
    medicineSystem: 'tcm',
    indication: '温病初起。发热无汗或有汗不畅、微恶风寒、头痛口渴、咳嗽咽痛、舌尖红。',
    applicableDisease: '辛凉透表，清热解毒',
    modification: '咽痛甚加射干9g、玄参12g；咳嗽痰黄加苦杏仁9g、黄芩9g',
    source: '《温病条辨》',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日3次',
      volume: 200
    },
    items: [
      herb('金银花', 15),
      herb('连翘', 15),
      herb('薄荷', 6, '后下'),
      herb('桔梗', 9),
      herb('牛蒡子', 9),
      herb('淡竹叶', 6),
      herb('荆芥', 6),
      herb('芦根', 15),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'classic-maxingshigan',
    scope: 'classic',
    folderId: 'cl-qingre',
    name: '麻杏石甘汤',
    medicineSystem: 'tcm',
    indication: '外感风邪、邪热壅肺证。身热不解、咳逆气急、鼻煽口渴、有汗或无汗、舌苔薄白或黄。',
    applicableDisease: '辛凉宣泄，清肺平喘',
    modification: '肺热甚加黄芩10g、鱼腥草15g；咽肿加射干9g',
    source: '《伤寒论》',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('麻黄', 6),
      herb('苦杏仁', 9),
      herb('石膏', 24, '先煎'),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'classic-wuling-san',
    scope: 'classic',
    folderId: 'cl-qushi',
    name: '五苓散',
    medicineSystem: 'tcm',
    indication: '膀胱气化不利之蓄水证。小便不利、头痛微热、烦渴欲饮、甚则水入即吐、苔白脉浮。',
    applicableDisease: '利水渗湿，温阳化气',
    modification: '兼暑湿泄泻加藿香10g、陈皮9g',
    source: '《伤寒论》',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('猪苓', 9),
      herb('泽泻(优质)', 15),
      herb('白术', 9),
      herb('茯苓(特级)', 9),
      herb('桂枝(优质)', 6)
    ]
  },
  {
    id: 'classic-huoxiang-zhengqi',
    scope: 'classic',
    folderId: 'cl-qushi',
    name: '藿香正气散',
    medicineSystem: 'tcm',
    indication: '外感风寒、内伤湿滞证。恶寒发热、头痛、胸膈满闷、脘腹疼痛、恶心呕吐、肠鸣泄泻。',
    applicableDisease: '解表化湿，理气和中',
    modification: '湿重苔腻加苍术9g、厚朴9g；腹泻甚加茯苓15g',
    source: '《太平惠民和剂局方》',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('藿香', 12, '后下'),
      herb('紫苏叶', 9),
      herb('白芷', 9),
      herb('大腹皮', 9),
      herb('茯苓(特级)', 12),
      herb('白术', 9),
      herb('陈皮(优质)', 9),
      herb('半夏', 9),
      herb('厚朴', 9),
      herb('桔梗', 6),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'classic-zhisou-san',
    scope: 'classic',
    folderId: 'cl-zhike',
    name: '止嗽散',
    medicineSystem: 'tcm',
    indication: '风邪犯肺证。咳嗽咽痒、咯痰不爽、或微有恶风发热、舌苔薄白、脉浮缓。',
    applicableDisease: '宣利肺气，疏风止咳',
    modification: '咳嗽日久痰多加款冬花10g、苦杏仁9g',
    source: '《医学心悟》',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('桔梗', 9),
      herb('荆芥', 9),
      herb('紫菀(优质)', 10),
      herb('百部', 10),
      herb('白前', 10),
      herb('陈皮(优质)', 6),
      herb('炙甘草(优质)', 5)
    ]
  },
  {
    id: 'classic-xiaochaihu',
    scope: 'classic',
    folderId: 'cl-hejie',
    name: '小柴胡汤',
    medicineSystem: 'tcm',
    indication: '伤寒少阳证。往来寒热、胸胁苦满、默默不欲饮食、心烦喜呕、口苦咽干目眩。',
    applicableDisease: '和解少阳',
    modification: '咳嗽加五味子6g、干姜6g；胁痛加白芍12g',
    source: '《伤寒论》',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('柴胡', 12),
      herb('黄芩', 9),
      herb('党参', 12),
      herb('半夏', 9),
      herb('生姜', 9),
      herb('大枣', 12),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'classic-sijunzi',
    scope: 'classic',
    folderId: 'cl-buyi',
    name: '四君子汤',
    medicineSystem: 'tcm',
    indication: '脾胃气虚证。面色萎白、语声低微、气短乏力、食少便溏、舌淡苔白、脉虚弱。',
    applicableDisease: '益气健脾',
    modification: '兼气滞腹胀加陈皮9g（异功散）；兼痰湿加半夏9g（六君子汤）',
    source: '《太平惠民和剂局方》',
    herbalRegimen: {
      form: '饮片',
      doses: 7,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('党参', 15),
      herb('白术', 12),
      herb('茯苓(特级)', 15),
      herb('炙甘草(优质)', 6)
    ]
  }
]

export const VERIFIED_PRESCRIPTION_TEMPLATES: PrescriptionTemplateRecord[] = [
  {
    id: 'verified-qingfei-paidu',
    scope: 'verified',
    folderId: 'vf-respiratory',
    name: '清肺排毒汤（轻/中型通用）',
    medicineSystem: 'tcm',
    indication: '寒湿郁肺证。发热、乏力、周身酸痛、咳嗽咯痰、胸闷憋气、纳呆恶心、苔腻。',
    applicableDisease: '宣肺透邪，清热化湿',
    modification: '不发热者石膏减量，发热或壮热者石膏加量',
    source: '国家卫生健康委员会',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('麻黄', 9),
      herb('炙甘草(优质)', 6),
      herb('苦杏仁', 9),
      herb('石膏', 15, '先煎'),
      herb('桂枝(优质)', 9),
      herb('泽泻(优质)', 9),
      herb('猪苓', 9),
      herb('白术', 9),
      herb('茯苓(特级)', 15),
      herb('柴胡', 16),
      herb('黄芩', 6),
      herb('生姜', 9),
      herb('紫菀(优质)', 9),
      herb('款冬花(优质)', 9),
      herb('射干(优质)', 9),
      herb('陈皮(优质)', 6),
      herb('藿香', 9, '后下')
    ]
  },
  {
    id: 'verified-hanshi-yufei',
    scope: 'verified',
    folderId: 'vf-respiratory',
    name: '寒湿郁肺轻型方',
    medicineSystem: 'tcm',
    indication: '寒湿郁肺证。发热、乏力、周身酸痛、咳嗽咯痰、胸闷憋气、纳呆、恶心呕吐、大便黏腻不爽。',
    applicableDisease: '散寒除湿，宣肺化浊',
    modification: '呕吐明显加姜半夏9g；表寒重加麻黄6g',
    source: '国家卫生健康委员会',
    herbalRegimen: {
      form: '饮片',
      doses: 1,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日3次',
      volume: 200
    },
    items: [
      herb('苍术', 15),
      herb('槟榔', 9),
      herb('焦神曲', 9),
      herb('草果', 9),
      herb('石膏', 15),
      herb('佩兰', 9),
      herb('贯众', 9),
      herb('焦山楂', 9),
      herb('苦杏仁', 9),
      herb('厚朴', 15),
      herb('地龙', 15),
      herb('藿香', 15, '后下'),
      herb('生姜', 15),
      herb('焦麦芽', 9),
      herb('羌活', 15),
      herb('徐长卿', 15),
      herb('白术', 30),
      herb('葶苈子', 15),
      herb('麻黄', 6),
      herb('茯苓(特级)', 45)
    ]
  },
  {
    id: 'verified-gastro-spleen',
    scope: 'verified',
    folderId: 'vf-digestive',
    name: '香砂理气和胃方',
    medicineSystem: 'tcm',
    indication: '脾胃虚弱、湿阻气滞证。胃脘胀满隐痛、嗳气泛酸、食后加重、大便溏薄。',
    applicableDisease: '健脾益气，化湿和胃',
    modification: '反酸明显加海螵蛸15g；胃痛偏寒加干姜6g',
    source: '基层中医临床验方集',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('党参', 12),
      herb('白术', 12),
      herb('茯苓(特级)', 15),
      herb('陈皮(优质)', 9),
      herb('木香', 6),
      herb('砂仁', 6, '后下'),
      herb('藿香', 9, '后下'),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'verified-pediatric-cough',
    scope: 'verified',
    folderId: 'vf-pediatrics',
    name: '小儿外感止咳轻剂',
    medicineSystem: 'tcm',
    indication: '小儿外感风寒或痰湿咳嗽、咽痒痰鸣、夜咳较甚、纳差。',
    applicableDisease: '轻宣肺气，化痰止咳',
    modification: '按体重酌情调整克数；夹食积加焦山楂6g',
    source: '中医儿科临床诊疗指南',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 100
    },
    items: [
      herb('紫菀(优质)', 6),
      herb('款冬花(优质)', 6),
      herb('苦杏仁', 6),
      herb('陈皮(优质)', 5),
      herb('茯苓(特级)', 9),
      herb('炙甘草(优质)', 3)
    ]
  },
  {
    id: 'verified-skin-damp-heat',
    scope: 'verified',
    folderId: 'vf-dermatology',
    name: '祛湿止痒消风方',
    medicineSystem: 'tcm',
    indication: '湿疹、急性荨麻疹属风湿热蕴肤证，见皮肤红斑丘疹、瘙痒剧烈、渗液。',
    applicableDisease: '疏风清热，利湿止痒',
    modification: '夜痒难眠加夜交藤15g；红斑热盛加黄芩9g',
    source: '中医皮肤科临床验方',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('荆芥', 9),
      herb('防风', 9),
      herb('黄芩', 9),
      herb('茯苓(特级)', 15),
      herb('泽泻(优质)', 10),
      herb('白鲜皮', 12),
      herb('地肤子', 12),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'verified-ent-pharyngitis',
    scope: 'verified',
    folderId: 'vf-ent',
    name: '清咽利喉射干方',
    medicineSystem: 'tcm',
    indication: '急慢性咽炎、扁桃体炎，见咽干灼痛、声音嘶哑、咽喉异物感。',
    applicableDisease: '清热解毒，利咽消肿',
    modification: '痰黏加紫菀9g；声音嘶哑加蝉蜕6g',
    source: '中医耳鼻喉科验方集',
    herbalRegimen: {
      form: '饮片',
      doses: 3,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('射干(优质)', 9),
      herb('黄芩', 9),
      herb('桔梗', 9),
      herb('玄参', 12),
      herb('麦冬', 12),
      herb('陈皮(优质)', 6),
      herb('炙甘草(优质)', 6)
    ]
  },
  {
    id: 'verified-gyn-tiaozhou',
    scope: 'verified',
    folderId: 'vf-gynecology',
    name: '痛经调经温通方',
    medicineSystem: 'tcm',
    indication: '原发性痛经属寒凝血瘀证，经前或经期小腹冷痛、得热痛减、经色暗有血块。',
    applicableDisease: '温经散寒，活血调经',
    modification: '肝郁胁胀加柴胡9g；气虚乏力加党参12g',
    source: '中医妇科临床验方',
    herbalRegimen: {
      form: '饮片',
      doses: 5,
      usage: '煎服',
      dailyDoses: 1,
      frequency: '1日2次',
      volume: 200
    },
    items: [
      herb('桂枝(优质)', 9),
      herb('当归', 12),
      herb('川芎', 9),
      herb('白芍', 12),
      herb('茯苓(特级)', 12),
      herb('生姜', 6),
      herb('炙甘草(优质)', 6)
    ]
  }
]

// 兼容旧引用导出
export const BUILTIN_PRESCRIPTION_TEMPLATES = buildDefaultClinicTemplates()
