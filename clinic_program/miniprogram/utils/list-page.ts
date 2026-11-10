import {
  Item,
  snapshot,
  hasSession,
  requireLogin,
  openItem,
  errorText,
} from "../api/portal";
export function createListPage(kinds: string[], defaultFilter: string = "all") {
  return {
    data: {
      items: [] as Item[],
      visible: [] as Item[],
      loading: false,
      error: "",
      loggedIn: false,
      filter: defaultFilter,
    },
    onShow() {
      this.load();
    },
    async onPullDownRefresh() {
      await this.load();
      wx.stopPullDownRefresh();
    },
    async load() {
      this.setData({
        loggedIn: hasSession(),
        items: [],
        visible: [],
        error: "",
        loading: true,
      });
      try {
        if (hasSession()) {
          const data = await snapshot();
          const items = data.items.filter((item) => kinds.includes(item.kind));
          this.setData({
            items,
            visible:
              this.data.filter === "all"
                ? items
                : items.filter((i) => i.kind === this.data.filter),
          });
        }
      } catch (e) {
        this.setData({ error: errorText(e), loggedIn: hasSession() });
      } finally {
        this.setData({ loading: false });
      }
    },
    filterItems(event: WechatMiniprogram.TouchEvent) {
      const filter = event.currentTarget.dataset.filter as string;
      this.setData({
        filter,
        visible:
          filter === "all"
            ? this.data.items
            : this.data.items.filter((i) => i.kind === filter),
      });
    },
    login() {
      requireLogin();
    },
    openItem,
    create(event: WechatMiniprogram.TouchEvent) {
      if (requireLogin())
        wx.navigateTo({
          url: `/pages/form/form?kind=${event.currentTarget.dataset.kind}`,
        });
    },
  } as WechatMiniprogram.Page.Options<
    {
      items: Item[];
      visible: Item[];
      loading: boolean;
      error: string;
      loggedIn: boolean;
      filter: string;
    },
    {
      load(): Promise<void>;
      filterItems(event: WechatMiniprogram.TouchEvent): void;
      login(): void;
      openItem(event: WechatMiniprogram.TouchEvent): void;
      create(event: WechatMiniprogram.TouchEvent): void;
    }
  >;
}
