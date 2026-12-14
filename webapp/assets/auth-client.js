class TelegramAuth {
  constructor() {
    this.token = sessionStorage.getItem("jwt_token");
    this.userId = sessionStorage.getItem("tg_user_id");

    this._waitForTelegram(0);
  }

  _waitForTelegram(attempt) {
    if (this.checkTelegramEnvironment()) {
      this.isValidTelegram = true;
      this.init();
      this.validatePageUserId();
      return;
    }

    if (attempt < 15) {
      setTimeout(() => this._waitForTelegram(attempt + 1), 200);
      return;
    }

    this.isValidTelegram = false;
    this.blockNonTelegramAccess();
  }

  checkTelegramEnvironment() {
    if (typeof window.Telegram === "undefined" || !window.Telegram.WebApp) {
      return false;
    }
    const initData = window.Telegram.WebApp.initData;
    return initData && initData.length > 0;
  }

  blockNonTelegramAccess() {
    document.documentElement.innerHTML = `
      <div style="display:flex; align-items:center; justify-content:center; height:100vh; background:#f5f5f5; font-family:Arial">
        <div style="text-align:center; padding:20px; background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1)">
          <h2 style="color:#d32f2f; margin:0 0 10px 0;">Access Denied</h2>
          <p style="color:#666; margin:10px 0;">This application only works inside Telegram.</p>
          <p style="color:#999; font-size:14px;">Open this link in your Telegram bot to access.</p>
        </div>
      </div>
    `;
    document.body.style.margin = "0";
  }

  validatePageUserId() {
    const urlParams = new URLSearchParams(window.location.search);
    const urlUserId = urlParams.get("user_id");

    if (
      urlUserId &&
      this.userId &&
      parseInt(urlUserId) !== parseInt(this.userId)
    ) {
      document.documentElement.innerHTML = `
        <div style="display:flex; align-items:center; justify-content:center; height:100vh; background:#f5f5f5; font-family:Arial">
          <div style="text-align:center; padding:20px; background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1)">
            <h2 style="color:#d32f2f; margin:0 0 10px 0;">Unauthorized</h2>
            <p style="color:#666; margin:10px 0;">You cannot access another user's data.</p>
          </div>
        </div>
      `;
      document.body.style.margin = "0";
    }
  }

  async init() {
    if (!this.token || !this.userId) {
      await this.authenticate();
    }
  }

  async authenticate() {
    if (!window.Telegram || !window.Telegram.WebApp) return false;

    const initData = window.Telegram.WebApp.initData;
    if (!initData) return false;

    try {
      const response = await fetch("auth.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ initData: initData }),
      });

      const data = await response.json();
      if (data.success && data.token && data.user_id) {
        this.token = data.token;
        this.userId = data.user_id;
        sessionStorage.setItem("jwt_token", this.token);
        sessionStorage.setItem("tg_user_id", this.userId);

        this.validatePageUserId();
        return true;
      }
    } catch (error) {}
    return false;
  }

  async apiCall(url, options = {}) {
    if (!this.token) {
      await this.authenticate();
    }

    if (this.token) {
      options.headers = options.headers || {};
      options.headers["Authorization"] = `Bearer ${this.token}`;
    }

    return fetch(url, options);
  }
}

const telegramAuth = new TelegramAuth();
window.telegramAuth = telegramAuth;
window.apiCall = (url, options) => telegramAuth.apiCall(url, options);
window.getTelegramUserId = () => telegramAuth.userId;