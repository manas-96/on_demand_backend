---
paths:
  - 'app/Services/Firebase/**'
---

# Firebase

## Firebase Auth identity = backend user id; server Firestore access via service account
Clients sign in to Firebase with custom tokens from POST /api/v1/firebase/token (apps) or POST /firebase/token (web session), issued by FirebaseCustomToken: uid = (string) users.id (the value Firestore stores as customer_id/sender_id), claims role + user_id. Firestore rules should check request.auth.uid / request.auth.token.role. Server-side Firestore reads/writes (e.g. customer web support) use FirestoreClient with the service account (ServiceAccount + GoogleAccessToken) and bypass rules, so ownership must be checked in PHP. Keep Firestore ids as strings (the apps store them as text).
