// js/firebase/firebase-firestore.js

// Import Firestore functions from CDN
import { 
    getFirestore,
    collection,
    doc,
    addDoc,
    getDoc,
    getDocs,
    setDoc,
    updateDoc,
    deleteDoc,
    query,
    where,
    orderBy,
    limit,
    onSnapshot
} from 'https://www.gstatic.com/firebasejs/10.7.1/firebase-firestore.js';

// Import the initialized app from your config
import { auth } from './firebase-config.js';

// Initialize Firestore
const db = getFirestore(auth.app);

// Export Firestore functions and db instance
export {
    db,
    collection,
    doc,
    addDoc,
    getDoc,
    getDocs,
    setDoc,
    updateDoc,
    deleteDoc,
    query,
    where,
    orderBy,
    limit,
    onSnapshot
};