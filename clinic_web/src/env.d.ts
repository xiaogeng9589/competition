/// <reference types="vite/client" />

declare module 'nprogress'

declare module 'crypto-js'

declare module 'vue-img-cutter'

declare module 'file-saver'

declare module 'element-china-area-data' {
  export const regionData: any[]
  export const provinceAndCityData: any[]
  export const codeToText: Record<string, string>
  export const pcTextArr: string[]
  export const pcaTextArr: string[]
}

declare module 'qrcode.vue' {
  export type Level = 'L' | 'M' | 'Q' | 'H'
  export type RenderAs = 'canvas' | 'svg'
  export type GradientType = 'linear' | 'radial'
  export interface ImageSettings {
    src: string
    height: number
    width: number
    excavate: boolean
  }
  export interface QRCodeProps {
    value: string
    size?: number
    level?: Level
    background?: string
    foreground?: string
    renderAs?: RenderAs
  }
  const QrcodeVue: any
  export default QrcodeVue
}

declare module 'tesseract.js'

// 全局变量声明
declare const __APP_VERSION__: string // 版本号
