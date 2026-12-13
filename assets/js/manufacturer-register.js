/* Manufacturer / Supplier registration and login mockup. Nothing is stored or sent. */
(function () {
  const app = document.getElementById("app");
  const OTP = "123456";
  const data = {};
  const verified = { phone: false, email: false };
  let screen = "policies";

  const field = (label, name, attrs = "", type = "text") => `<label class="op-field"><span>${label}</span><input type="${type}" name="${name}" ${attrs}></label>`;
  const verifyRow = (label, name, attrs, type) => `${field(label, name, `${attrs} data-verify-input="${name}"`, type)}
    <div class="op-row" data-otp-box="${name}"><button type="button" class="btn co-small ghost" data-send="${name}">Verify</button></div>`;
  const tabs = () => `<div class="op-row">${[["create", "Create Account"], ["login", "Log in"]].map(([key, label]) => `<button type="button" class="op-chip ${screen === key ? "active" : ""}" data-screen="${key}">${label}</button>`).join("")}</div>`;

  const views = {
    policies: () => `<h1>Manufacturer / Supplier</h1>
      <form class="op-form" data-form="policies">
        <label class="check-row"><input type="checkbox" required><span>I accept the Privacy Policy.</span></label>
        <label class="check-row"><input type="checkbox" required><span>I accept the Terms and other policies.</span></label>
        <button class="btn co-small">Continue</button>
      </form>`,
    create: () => `${tabs()}<h1>Create Account</h1>
      <form class="op-form" data-form="create">
        ${field("Manufacturing company name", "company", "required")}
        ${verifyRow("Contact number", "phone", 'required pattern="[6-9][0-9]{9}" maxlength="10" inputmode="numeric" title="10 digit mobile number"', "tel")}
        ${verifyRow("Email ID", "email", "required", "email")}
        ${field("GST number", "gst", 'required maxlength="15" pattern="[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z][A-Za-z0-9]{3}" title="15 character GSTIN, e.g. 08ABCDE1234F1Z5"')}
        ${field("Company PAN number", "pan", 'required maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" title="e.g. ABCDE1234F"')}
        ${field("Referral code (optional)", "referral")}
        ${field("Set password", "password", 'required minlength="8" autocomplete="new-password"', "password")}
        ${field("Re-enter password", "confirm", 'required minlength="8" autocomplete="new-password"', "password")}
        <p class="op-error" data-error></p>
        <button class="btn co-small">Continue</button>
      </form>`,
    login: () => `${tabs()}<h1>Log in</h1>
      <form class="op-form" data-form="login">
        ${field("User ID (email or mobile)", "user", "required")}
        ${field("Password", "password", "required", "password")}
        <button class="btn co-small">Log in</button>
        <button type="button" class="btn co-small ghost" data-screen="forgot">Forgot User ID / Password</button>
      </form>`,
    forgot: () => `<h1>Forgot User ID / Password</h1>
      <form class="op-form" data-form="forgot">
        ${field("Email ID", "email", "required", "email")}
        ${field(`OTP sent to your email (sample: ${OTP})`, "otp", `required pattern="${OTP}" maxlength="6" title="Use ${OTP} in the mockup"`)}
        <button class="btn co-small">Verify OTP</button>
        <button type="button" class="btn co-small ghost" data-screen="login">Back to login</button>
      </form>`,
    done: () => `<h1>Done</h1><p>${data.message}</p><a class="btn co-small" href="../app/manufacturer/home.php">Open dashboard</a>`
  };

  function render() {
    app.innerHTML = `<main class="op-dash op-auth"><p class="op-row"><a href="../register/index.php">← Back</a></p><section class="db-card">${views[screen]()}</section><p class="op-mock">Mockup only. No account is created and nothing is saved.</p></main>`;
  }

  document.addEventListener("click", (event) => {
    const to = event.target.closest("[data-screen]");
    if (to) { screen = to.dataset.screen; verified.phone = verified.email = false; render(); return; }
    const send = event.target.closest("[data-send]");
    if (send) {
      const name = send.dataset.send;
      const input = app.querySelector(`[name="${name}"]`);
      if (!input.reportValidity()) return;
      app.querySelector(`[data-otp-box="${name}"]`).innerHTML = `<input class="op-input" data-code="${name}" maxlength="6" inputmode="numeric" placeholder="Enter OTP (${OTP})"><button type="button" class="btn co-small" data-check="${name}">Done</button>`;
      return;
    }
    const check = event.target.closest("[data-check]");
    if (check) {
      const name = check.dataset.check;
      const box = app.querySelector(`[data-otp-box="${name}"]`);
      if (box.querySelector("[data-code]").value !== OTP) { box.querySelector("[data-code]").value = ""; return; }
      verified[name] = true;
      box.innerHTML = '<span class="badge green">Verified</span>';
    }
  });
  // Editing a verified number or email means it has to be verified again.
  document.addEventListener("input", (event) => {
    const name = event.target.dataset.verifyInput;
    if (!name) return;
    verified[name] = false;
    app.querySelector(`[data-otp-box="${name}"]`).innerHTML = `<button type="button" class="btn co-small ghost" data-send="${name}">Verify</button>`;
  });
  document.addEventListener("submit", (event) => {
    event.preventDefault();
    const form = event.target;
    const values = Object.fromEntries(new FormData(form));
    if (form.dataset.form === "policies") screen = "create";
    if (form.dataset.form === "login") { window.location.href = "../app/manufacturer/home.php"; return; }
    if (form.dataset.form === "forgot") { data.message = "OTP verified. You can now reset your password."; screen = "done"; }
    if (form.dataset.form === "create") {
      const error = form.querySelector("[data-error]");
      if (!verified.phone || !verified.email) { error.textContent = "Verify your contact number and email first."; return; }
      if (!/\d/.test(values.password) || values.password !== values.confirm) { error.textContent = "Password must include a number and match the confirmation."; return; }
      data.message = "Your manufacturer account is ready (Manufacturer ID: WT-MFG-1024).";
      screen = "done";
    }
    render();
  });

  render();
})();
