import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js";
import {
  createUserWithEmailAndPassword,
  getAuth,
  GoogleAuthProvider,
  signInWithEmailAndPassword,
  signInWithPopup,
  updateProfile,
} from "https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js";

const container = document.getElementById("firebase-auth");
if (container) {
  const config = {
    apiKey: container.dataset.apiKey,
    authDomain: container.dataset.authDomain,
    projectId: container.dataset.projectId,
    storageBucket: container.dataset.storageBucket,
    messagingSenderId: container.dataset.messagingSenderId,
    appId: container.dataset.appId,
  };
  const auth = getAuth(initializeApp(config));
  const message = document.getElementById("firebase-message");
  const googleButton = document.getElementById("firebase-google");
  const emailButton = document.getElementById("firebase-email");
  const emailInput = document.getElementById("email");
  const passwordInput = document.getElementById("password");
  const loginForm = document.getElementById("firebase-login-form");
  const registerForm = document.getElementById("firebase-register-form");
  const firebaseBackend = container.dataset.backend === "firebase";

  async function finishSignIn(user, profile = undefined) {
    message.textContent = "Checking your account…";
    for (const button of [googleButton, emailButton]) {
      if (button) button.disabled = true;
    }
    try {
      const csrf = document.querySelector('input[name="csrf"]')?.value;
      const response = await fetch("/auth/firebase-login.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrf,
        },
        body: JSON.stringify({ idToken: await user.getIdToken(), profile }),
      });
      let result;
      try {
        result = await response.json();
      } catch {
        throw new Error("The sign-in service returned an invalid response.");
      }
      if (!response.ok) {
        throw new Error(result.error || "Firebase sign-in could not be completed.");
      }
      window.location.assign(result.redirect);
    } finally {
      for (const button of [googleButton, emailButton]) {
        if (button) button.disabled = false;
      }
    }
  }

  async function signInWithEmail() {
    message.textContent = "";
    if (!emailInput.value || !passwordInput.value) {
      message.textContent = "Enter your email and password above.";
      return;
    }
    try {
      const result = await signInWithEmailAndPassword(auth, emailInput.value, passwordInput.value);
      await finishSignIn(result.user);
    } catch (error) {
      message.textContent = error.message || "Firebase sign-in could not be completed.";
    }
  }

  if (googleButton) {
    googleButton.addEventListener("click", async () => {
      message.textContent = "";
      try {
        const result = await signInWithPopup(auth, new GoogleAuthProvider());
        await finishSignIn(result.user);
      } catch (error) {
        message.textContent = error.message || "Google sign-in could not be completed.";
      }
    });
  }

  if (emailButton) {
    emailButton.addEventListener("click", signInWithEmail);
  }

  if (loginForm && firebaseBackend) {
    loginForm.addEventListener("submit", (event) => {
      event.preventDefault();
      signInWithEmail();
    });
  }

  if (registerForm && firebaseBackend) {
    registerForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      message.textContent = "";
      const formData = new FormData(registerForm);
      const password = String(formData.get("password") || "");
      if (password !== String(formData.get("confirm_password") || "")) {
        message.textContent = "The passwords do not match.";
        return;
      }

      try {
        const result = await createUserWithEmailAndPassword(
          auth,
          String(formData.get("email") || ""),
          password,
        );
        const fullName = String(formData.get("full_name") || "").trim();
        await updateProfile(result.user, { displayName: fullName });
        await finishSignIn(result.user, {
          full_name: fullName,
          phone: String(formData.get("phone") || ""),
          location: String(formData.get("location") || ""),
          interests: String(formData.get("interests") || ""),
          experience: String(formData.get("experience") || "Complete Beginner"),
        });
      } catch (error) {
        message.textContent = error.message || "Firebase registration could not be completed.";
      }
    });
  }
}
