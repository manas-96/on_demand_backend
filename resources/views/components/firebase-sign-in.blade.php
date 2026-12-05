{{--
    Firebase for web panel pages that use Firestore in the browser (admin/provider support, provider
    booking chat and technician map). Loads the Firebase SDK once, initializes the app, and signs in to
    Firebase Authentication as the logged-in user with a custom token from POST /firebase/token, so
    Firestore rules can tell who is reading.

    Pages wait for `await window.firebaseSignedIn` before touching Firestore. It resolves with the
    Firebase user, or null if sign-in failed (pages then carry on unauthenticated, which works only
    while the Firestore rules still allow it).

    The Firebase session lasts for this browser tab only, is replaced when a different panel user is
    signed in, and is signed out when the user submits a logout form.
--}}
@once
    <script src="https://www.gstatic.com/firebasejs/10.14.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.14.0/firebase-auth-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.14.0/firebase-firestore-compat.js"></script>
    <script>
        (function () {
            const firebaseConfig = @js([
                'apiKey' => config('services.firebase.api_key'),
                'authDomain' => config('services.firebase.project_id').'.firebaseapp.com',
                'projectId' => config('services.firebase.project_id'),
                'storageBucket' => config('services.firebase.storage_bucket'),
                'messagingSenderId' => config('services.firebase.messaging_sender_id'),
                'appId' => config('services.firebase.app_id'),
            ]);
            const expectedUid = @js((string) auth()->id());
            const tokenUrl = @js(route('firebase.token'));
            const csrfToken = @js(csrf_token());

            if (!firebase.apps.length) {
                firebase.initializeApp(firebaseConfig);
            }
            const auth = firebase.auth();

            window.firebaseSignedIn = (async function () {
                try {
                    await auth.setPersistence(firebase.auth.Auth.Persistence.SESSION);
                    // Wait for Firebase to restore any existing session for this tab.
                    await new Promise((resolve) => {
                        const unsubscribe = auth.onAuthStateChanged(() => { unsubscribe(); resolve(); });
                    });

                    if (auth.currentUser && auth.currentUser.uid === expectedUid) {
                        return auth.currentUser;
                    }
                    if (auth.currentUser) {
                        await auth.signOut();
                    }

                    const response = await fetch(tokenUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    if (!response.ok) {
                        throw new Error('Firebase token request failed with status ' + response.status);
                    }
                    const { data } = await response.json();
                    const credential = await auth.signInWithCustomToken(data.token);

                    return credential.user;
                } catch (error) {
                    console.warn('Firebase sign-in failed; continuing without it.', error);

                    return null;
                }
            })();

            // Logging out of the panel also signs out of Firebase.
            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || form.dataset.firebaseSignedOut) {
                    return;
                }
                if (!/\/logout$/.test(new URL(form.action, window.location.href).pathname)) {
                    return;
                }
                event.preventDefault();
                form.dataset.firebaseSignedOut = '1';
                auth.signOut().finally(() => form.submit());
            }, true);
        })();
    </script>
@endonce
