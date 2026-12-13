import { initializeApp } from 'firebase/app';
import { getDatabase, ref, onValue, set, onDisconnect, serverTimestamp, runTransaction } from 'firebase/database';

const firebaseConfig = {
    apiKey: "AIzaSyC8SJjwA6B849tGC1C-umjTbE3ZIHcYEgg",
    authDomain: "coffee-50029.firebaseapp.com",
    databaseURL: "https://coffee-50029-default-rtdb.asia-southeast1.firebasedatabase.app",
    projectId: "coffee-50029",
    storageBucket: "coffee-50029.firebasestorage.app",
    messagingSenderId: "203677947622",
    appId: "1:203677947622:web:64075ed47b149674940d27",
    measurementId: "G-2PG5KZ9FBK"
};

const app = initializeApp(firebaseConfig);
const db = getDatabase(app);

const COLORS = ['#22c55e', '#3b82f6', '#a855f7', '#f97316', '#ec4899', '#14b8a6'];
const colorFor = (num) => COLORS[Math.abs(Number(num) || 1) % COLORS.length];

let visitorId = sessionStorage.getItem('km_portfolio_vid');
if (!visitorId) {
    visitorId = (typeof crypto !== 'undefined' && crypto.randomUUID)
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`;
    sessionStorage.setItem('km_portfolio_vid', visitorId);
}

const counterRef = ref(db, 'stats/totalVisitors');
const connectedRef = ref(db, '.info/connected');
const myPresenceRef = ref(db, `presence/${visitorId}`);
const allPresenceRef = ref(db, 'presence');

const getVisitorNumber = async () => {
    const saved = sessionStorage.getItem('km_portfolio_vnum');
    if (saved && !Number.isNaN(Number(saved))) {
        return Number(saved);
    }

    try {
        const result = await runTransaction(counterRef, (current) => (current || 0) + 1);
        const assigned = result.snapshot.val();
        if (assigned) {
            sessionStorage.setItem('km_portfolio_vnum', String(assigned));
            return assigned;
        }
    } catch (e) {
        // Fallback kung hindi pa naka-publish ang stats/totalVisitors rule
    }
    return null;
};

onValue(connectedRef, async (snap) => {
    if (snap.val() === true) {
        const visitorNum = await getVisitorNumber();
        await onDisconnect(myPresenceRef).remove();
        await set(myPresenceRef, {
            num: visitorNum,
            online: true,
            joinedAt: serverTimestamp(),
        });
    }
});

onValue(allPresenceRef, (snap) => {
    const data = snap.val() || {};
    const entries = Object.entries(data)
        .map(([id, info]) => ({
            id,
            num: info?.num ?? null,
            joinedAt: info?.joinedAt ?? 0,
        }))
        .sort((a, b) => a.joinedAt - b.joinedAt);

    const normalized = entries.map((item, idx) => ({
        ...item,
        displayNum: item.num ?? (idx + 1),
    }));

    // Unahin ang sarili mong number para kita agad kahit naka-collapse ang sidebar
    const me = normalized.find((item) => item.id === visitorId);
    const others = normalized.filter((item) => item.id !== visitorId);
    const ordered = me ? [me, ...others] : normalized;

    const count = Math.max(1, ordered.length);
    const countEl = document.getElementById('v-count');
    const nounEl = document.getElementById('v-noun');
    const avatarsEl = document.getElementById('v-avatars');

    if (countEl) countEl.textContent = count;
    if (nounEl) nounEl.textContent = count === 1 ? 'person' : 'people';

    if (avatarsEl) {
        const shown = ordered.length
            ? ordered.slice(0, 4)
            : [{ displayNum: Number(sessionStorage.getItem('km_portfolio_vnum')) || 1 }];

        avatarsEl.replaceChildren(...shown.map((item) => {
            const s = document.createElement('span');
            s.className = 'flex h-6 min-w-6 items-center justify-center rounded-full border-2 border-base-100 px-1 text-[10px] font-semibold tabular-nums text-white';
            s.style.background = colorFor(item.displayNum);
            s.textContent = item.displayNum;
            s.title = `Visitor #${item.displayNum}`;
            return s;
        }));
    }
});