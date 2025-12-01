import 'dart:io';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:jewtubefirestore/core/enum/auth_status.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/model/user_auth.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/locator.dart';
import 'package:jewtubefirestore/utils/naviation_services.dart';
import 'package:jewtubefirestore/utils/router/routing_names.dart';
import 'package:sign_in_with_apple/sign_in_with_apple.dart';

class FirebaseAuthViewModel extends BaseModel {
  final _firebaseAuth = FirebaseAuth.instance;
  UserAuth _userAuth = UserAuth(authStatus: null, error: null, user: null);

  UserAuth get userAuth => _userAuth;

  Stream<User?> get authStateChanges => _firebaseAuth.authStateChanges();

  Future<bool> signInWithEmailAndPassword(String email, String password) async {
    try {
      _userAuth = UserAuth(
        authStatus: AuthStatus.LogingInProgress,
      );
      notifyListeners();
      final UserCredential userCredential =
          await _firebaseAuth.signInWithCredential(EmailAuthProvider.credential(
        email: email,
        password: password,
      ));
      _userAuth = UserAuth(
        authStatus: AuthStatus.LoggedInSuccess,
        user: userCredential.user,
      );
      notifyListeners();
      return true;
    } catch (e) {
      print('exception message: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = AuthStatus.RegistrationFail;
      notifyListeners();
      return false;
    }
  }

  Future<User?> createUserWithEmailAndPassword(
    String email,
    String password,
  ) async {
    try {
      _userAuth = UserAuth(
        authStatus: AuthStatus.RegistrationInProgress,
      );
      notifyListeners();
      final UserCredential _userCredential = await _firebaseAuth
          .createUserWithEmailAndPassword(email: email, password: password);
      _userAuth = UserAuth(
        authStatus: AuthStatus.RegistreredSuccess,
        user: _userCredential.user,
      );
      notifyListeners();
      return _userCredential.user;
    } catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = AuthStatus.RegistrationFail;
      notifyListeners();
      return null;
    }
  }

  Future<void> sendPasswordResetEmail(String email) async {
    await _firebaseAuth.sendPasswordResetEmail(email: email);
  }

  Future<User?> signInWithEmailAndLink(
      {required String email, required String link}) async {
    final UserCredential userCredential =
        await _firebaseAuth.signInWithEmailLink(email: email, emailLink: link);
    return userCredential.user;
  }

  Future<bool> isSignInWithEmailLink(String link) async {
    return _firebaseAuth.isSignInWithEmailLink(link);
  }

  Future<void> sendSignInWithEmailLink({
    required String email,
    required String url,
    required bool handleCodeInApp,
    required String iOSBundleID,
    required String androidPackageName,
    required bool androidInstallIfNotAvailable,
    required String androidMinimumVersion,
  }) async {
    return await _firebaseAuth.sendSignInLinkToEmail(
      email: email,
      actionCodeSettings: ActionCodeSettings(
        url: url,
        handleCodeInApp: handleCodeInApp,
        iOSBundleId: iOSBundleID,
        androidPackageName: androidPackageName,
        androidInstallApp: androidInstallIfNotAvailable,
        androidMinimumVersion: androidMinimumVersion,
      ),
    );
  }

  User? currentUser() {
    final User? user = _firebaseAuth.currentUser;
    return user;
  }

  Future<void> signOut() async {
    // final GoogleSignIn googleSignIn = GoogleSignIn();
    await _googleSignIn.signOut();
    // final FacebookLogin facebookLogin = FacebookLogin();
    // await facebookLogin.logOut();
    return await _firebaseAuth.signOut();
  }

  bool isUserLoggedIn() {
    return _firebaseAuth.currentUser != null;
  }

  final GoogleSignIn _googleSignIn = GoogleSignIn();

  Future<void> logInWithGoogle(BuildContext context, bool isFromSignin) async {
    try {

      _userAuth = (isFromSignin)
          ? UserAuth(authStatus: AuthStatus.LogingInProgress)
          : UserAuth(authStatus: AuthStatus.RegistrationInProgress);
      notifyListeners();
      final user = await signInWithGoogle();
      if (user != null) {
        // TODO: Check if user exists via API
        // bool userExists = await _userRepository.checkUserExists(user.uid);

        // For now, assume user exists (they're authenticated via Firebase Auth)
        // User creation should happen via API on first login
        _userAuth = (isFromSignin)
            ? UserAuth(authStatus: AuthStatus.LoggedInSuccess, user: user)
            : UserAuth(authStatus: AuthStatus.RegistreredSuccess, user: user);
        notifyListeners();
        locator<NavigationService>().navigateAndReplaceTo(AuthRoute);
      } else {
        _userAuth = (isFromSignin)
            ? UserAuth(authStatus: AuthStatus.LoggedInFail, user: null)
            : UserAuth(authStatus: AuthStatus.RegistrationFail, user: null);
        notifyListeners();
      }
    } on FirebaseAuthException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } on PlatformException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } on SocketException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    }
  }

  Future<User?> signInWithGoogle() async {
    try {
      print("started ");
      // await _googleSignIn.signOut();
      GoogleSignInAccount? _signInAccnt = await _googleSignIn.signIn();
      print("staaaarted");
      if (_signInAccnt != null) {
        print("wuhuu");
        GoogleSignInAuthentication? _googleAuth =
            await _signInAccnt.authentication;
        print("im here");
        final AuthCredential credentials = GoogleAuthProvider.credential(
            accessToken: _googleAuth.accessToken, idToken: _googleAuth.idToken);
        print("im here2");
        final userData =
            await FirebaseAuth.instance.signInWithCredential(credentials);
        print("im here3");
        return userData.user;
      } else {
        print("im here4");
        return null;
      }
    } on SocketException catch (e) {
      print("$e");
      rethrow;
    } on PlatformException catch (e) {
      print("$e");
      rethrow;
    } on FirebaseAuthException catch (e) {
      print("$e");
      rethrow;
    } catch (error) {
      print("errrrr");
      print(error);
      rethrow;
    }
  }

  Future<void> loginWithApple({bool isFromSignin = true}) async {
    try {

      _userAuth = (isFromSignin)
          ? UserAuth(authStatus: AuthStatus.LogingInProgress)
          : UserAuth(authStatus: AuthStatus.RegistrationInProgress);



      final appleProvider = AppleAuthProvider();
      final userCredential =
          await FirebaseAuth.instance.signInWithProvider(appleProvider);

      debugPrint("userCredential: " + userCredential.toString());
      final user = userCredential.user;
      debugPrint("user: ${user.toString()}");

      if (user != null) {
        // TODO: Check if user exists via API
        // bool userExists = await _userRepository.checkUserExists(user.uid);

        // For now, assume user exists (they're authenticated via Firebase Auth)
        // User creation should happen via API on first login
        _userAuth = (isFromSignin)
            ? UserAuth(authStatus: AuthStatus.LoggedInSuccess, user: user)
            : UserAuth(authStatus: AuthStatus.RegistreredSuccess, user: user);
        notifyListeners();
        locator<NavigationService>().navigateAndReplaceTo(AuthRoute);
      } else {
        _userAuth = (isFromSignin)
            ? UserAuth(authStatus: AuthStatus.LoggedInFail, user: null)
            : UserAuth(authStatus: AuthStatus.RegistrationFail, user: null);
        notifyListeners();
      }
    } on FirebaseAuthException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } on PlatformException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } on SocketException catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    } catch (e) {
      print('Signup Fail Exception: ' + e.toString());
      _userAuth.error = e.toString();
      _userAuth.authStatus = (isFromSignin)
          ? AuthStatus.LoggedInFail
          : AuthStatus.RegistrationFail;
      notifyListeners();
    }
  }
}
