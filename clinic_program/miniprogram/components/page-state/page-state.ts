Component({
  options: { styleIsolation: "apply-shared" },
  properties: {
    loading: Boolean,
    error: String,
    loggedIn: Boolean,
    empty: Boolean,
    emptyText: String,
  },
  methods: {
    retry() {
      this.triggerEvent("retry");
    },
    login() {
      this.triggerEvent("login");
    },
  },
});
