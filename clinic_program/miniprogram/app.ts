const HOME = "pages/index/index";

App<IAppOption>({
  globalData: {},
  onLaunch(options) {
    // 开发者工具偶发 appLaunch 超时。仅在启动首页且页面栈仍为空时补一次路由。
    const device = wx as typeof wx & { getDeviceInfo?: () => { platform: string } };
    if (options.path !== HOME || device.getDeviceInfo?.().platform !== "devtools") return;

    setTimeout(() => {
      if (getCurrentPages().length > 0) return;
      console.warn("[启动] 模拟器未创建首页，自动重试一次");
      const query = Object.entries(options.query || {})
        .map(([key, value]) => encodeURIComponent(key) + "=" + encodeURIComponent(String(value)))
        .join("&");
      wx.reLaunch({
        url: "/" + HOME + (query ? "?" + query : ""),
        fail() {
          console.error("[启动] 首页重试失败，请检查微信开发者工具登录及项目权限");
        },
      });
    }, 6000);
  },
});
