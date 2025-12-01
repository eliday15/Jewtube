@extends('platform.layouts.app')

@section('title', 'Sign In - JewTube')

@section('content')
    <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <div class="mx-auto h-12 w-auto flex justify-center">
                    <h1 class="text-3xl font-bold text-red-600">JewTube</h1>
                </div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Sign in to your account
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Use your Google account to continue
                </p>
            </div>

            <div class="mt-8 space-y-6">
                <!-- Firebase Auth UI Container -->
                <div id="firebaseui-auth-container"></div>

                <!-- Loading State -->
                <div id="loading" class="text-center">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-red-600"></div>
                    <p class="mt-2 text-gray-600">Loading authentication...</p>
                </div>

                <!-- Error Message -->
                <div id="error-message" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded relative" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline" id="error-text"></span>
                </div>
            </div>

            <div class="text-center">
                <a href="/" class="text-red-600 hover:text-red-700">
                    ← Back to home
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<!-- Firebase SDK -->
<script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/ui/6.0.1/firebase-ui-auth.js"></script>

<!-- Firebase UI CSS -->
<link type="text/css" rel="stylesheet" href="https://www.gstatic.com/firebasejs/ui/6.0.1/firebase-ui-auth.css" />

<script>
// Firebase configuration (matches your actual project)
const firebaseConfig = {
    apiKey: "{{ env('FIREBASE_API_KEY') }}",
    authDomain: "{{ env('FIREBASE_PROJECT_ID') }}.firebaseapp.com",
    projectId: "{{ env('FIREBASE_PROJECT_ID') }}",
    storageBucket: "{{ env('FIREBASE_PROJECT_ID') }}.appspot.com",
    messagingSenderId: "{{ env('FIREBASE_MESSAGING_SENDER_ID', '') }}",
    appId: "{{ env('FIREBASE_APP_ID', '') }}"
};

// Initialize Firebase
firebase.initializeApp(firebaseConfig);

// Firebase UI configuration
const uiConfig = {
    signInFlow: 'popup',
    signInOptions: [
        {
            provider: firebase.auth.GoogleAuthProvider.PROVIDER_ID,
            customParameters: {
                prompt: 'select_account'
            }
        },
        {
            provider: firebase.auth.EmailAuthProvider.PROVIDER_ID,
            requireDisplayName: true
        }
    ],
    callbacks: {
        signInSuccessWithAuthResult: function(authResult, redirectUrl) {
            console.log('Firebase signInSuccessWithAuthResult called', authResult);
            // Get ID token for server authentication
            authResult.user.getIdToken().then(function(idToken) {
                console.log('Got ID token, sending to server...');
                // Send token to server
                fetch('/auth/login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        idToken: idToken
                    })
                })
                .then(response => {
                    console.log('Server response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Server response data:', data);
                    if (data.success) {
                        window.location.href = data.redirect || '/';
                    } else {
                        showError(data.message || 'Authentication failed');
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showError('Authentication failed. Please try again.');
                });
            }).catch(function(error) {
                console.error('getIdToken error:', error);
                showError('Failed to get authentication token');
            });
            return false; // Prevent automatic redirect
        },
        signInFailure: function(error) {
            console.error('Sign-in error:', error);
            showError('Sign-in failed. Please try again.');
        }
    }
};

// Initialize the FirebaseUI Widget
const ui = new firebaseui.auth.AuthUI(firebase.auth());

// Start the UI
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('loading').style.display = 'none';
    ui.start('#firebaseui-auth-container', uiConfig);
});

function showError(message) {
    const errorDiv = document.getElementById('error-message');
    const errorText = document.getElementById('error-text');
    errorText.textContent = message;
    errorDiv.classList.remove('hidden');
}
</script>
@endpush
