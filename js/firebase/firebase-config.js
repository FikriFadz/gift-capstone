// js/firebase/firebase-config.js
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js";
import { getAuth, GoogleAuthProvider } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-auth.js";
import { getFirestore, doc, setDoc, serverTimestamp } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-firestore.js";


// Your Firebase configuration
// Replace these values with your actual Firebase project config
const firebaseConfig = {
  apiKey: "AIzaSyBqCt26fY08cigECInNyDfKo89nrX8HkSM",
  authDomain: "gift-capstone.firebaseapp.com",
  projectId: "gift-capstone",
  storageBucket: "gift-capstone.firebasestorage.app",
  messagingSenderId: "833126888954",
  appId: "1:833126888954:web:a9c3e233400e7c83b6e043"
};

const app = initializeApp(firebaseConfig);
const auth = getAuth(app);
const googleProvider = new GoogleAuthProvider();
const db = getFirestore(app);

export { auth, googleProvider, db, doc, setDoc, serverTimestamp };