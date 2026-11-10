Component({
  options: { styleIsolation: "apply-shared" },
  properties: {
    loading: Boolean,
    error: String,
    loggedIn: Boolean,
    empty: Boolean,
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
